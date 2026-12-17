<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Core\Database;
use App\Core\Logger;
use App\Integrations\BankTransferAdapter;
use App\Integrations\CodAdapter;
use App\Integrations\MomoAdapter;
use App\Integrations\PaymentAdapterInterface;
use App\Integrations\VnpayAdapter;
use App\Repositories\OrderRepository;
use App\Repositories\PaymentRepository;

class PaymentService
{
    private PaymentRepository $payments;
    private OrderRepository $orders;
    private AuditService $audit;
    private NotificationService $notifications;

    public function __construct()
    {
        $this->payments = new PaymentRepository();
        $this->orders = new OrderRepository();
        $this->audit = new AuditService();
        $this->notifications = new NotificationService();
    }

    public function adapter(string $provider): PaymentAdapterInterface
    {
        return match ($provider) {
            'cod' => new CodAdapter(),
            'vnpay' => new VnpayAdapter(),
            'momo' => new MomoAdapter(),
            'bank_transfer' => new BankTransferAdapter(),
            default => throw new AppException("Nhà cung cấp thanh toán {$provider} không được hỗ trợ.", 422),
        };
    }

    public function initiatePayment(string $orderCode, string $provider, int $userId): array
    {
        $order = $this->orders->findByCode($orderCode);
        if (!$order || (int) $order['user_id'] !== $userId) {
            throw new AppException('Không tìm thấy đơn hàng.', 404);
        }
        if ($order['payment_status'] === 'paid') {
            throw new AppException('Đơn hàng này đã được thanh toán.', 409);
        }
        if ($order['order_status'] === 'cancelled') {
            throw new AppException('Đơn hàng đã bị hủy.', 409);
        }
        $payment = $order['payment'];
        if (!$payment) {
            throw new AppException('Không tìm thấy thông tin thanh toán của đơn hàng.', 404);
        }

        $adapter = $this->adapter($provider);
        $result = $adapter->createPayment($order, $payment);

        return array_merge([
            'order_code' => $order['order_code'],
            'transaction_reference' => $payment['transaction_reference'],
            'amount' => (float) $payment['amount'],
            'provider' => $provider,
        ], $result);
    }

    /**
     * Handles verified provider IPN/webhook callbacks idempotently (BR-008, BR-009, BR-011).
     */
    public function handleWebhook(string $provider, array $payload, array $headers, string $rawBody): array
    {
        $adapter = $this->adapter($provider);
        $verified = $adapter->verifyWebhook($payload, $headers, $rawBody);

        if (!$verified['valid']) {
            Logger::security('payment_webhook_invalid_signature', [
                'provider' => $provider,
                'reason' => $verified['reason'] ?? 'Invalid signature',
            ]);
            $this->audit->log(null, 'security.webhook_rejected', 'payment', null, null, [
                'provider' => $provider,
                'reason' => $verified['reason'] ?? 'Invalid signature',
            ]);
            throw new AppException($verified['reason'] ?? 'Chữ ký webhook không hợp lệ.', 401);
        }

        return Database::transaction(function () use ($provider, $payload, $verified): array {
            $eventId = $verified['event_id'];
            if (!$this->payments->recordWebhookEventOnce($provider, $eventId, Logger::sanitize($payload))) {
                return [
                    'success' => true,
                    'idempotent' => true,
                    'message' => 'Sự kiện webhook đã được xử lý trước đó.',
                ];
            }

            // Locate order from transaction_reference, order_code, or transfer_content
            $order = null;
            $txRef = trim((string) ($verified['transaction_reference'] ?? ''));
            if ($txRef !== '' && str_starts_with($txRef, 'PAY-')) {
                $order = $this->orders->findByCode(substr($txRef, 4), true);
            }
            if (!$order && !empty($verified['order_code'])) {
                $order = $this->orders->findByCode((string) $verified['order_code'], true);
            }
            if (!$order && !empty($verified['transfer_content'])) {
                if (preg_match('/FS-[0-9]{8}-[A-Z0-9]+/i', (string) $verified['transfer_content'], $m)) {
                    $order = $this->orders->findByCode(strtoupper($m[0]), true);
                }
            }

            if (!$order) {
                $this->notifications->notifyAdmins('reconciliation', 'Chuyển khoản không xác định đơn hàng', 'Nội dung: ' . ($verified['transfer_content'] ?? $txRef) . ' | Số tiền: ' . vnd($verified['amount']));
                $this->audit->log(null, 'payment.unmatched_webhook', 'webhook_event', null, null, [
                    'provider' => $provider,
                    'event_id' => $eventId,
                    'amount' => $verified['amount'],
                ]);
                return [
                    'success' => true,
                    'reconciliation_required' => true,
                    'message' => 'Không khớp mã đơn hàng, đã chuyển vào hàng đợi đối soát.',
                ];
            }

            $payment = $this->payments->findByOrderIdForUpdate((int) $order['id']);
            if (!$payment) {
                throw new AppException('Không tìm thấy bản ghi thanh toán của đơn hàng.', 404);
            }

            if ($payment['status'] === 'paid') {
                return ['success' => true, 'idempotent' => true, 'order_code' => $order['order_code']];
            }

            $expectedAmount = (float) $payment['amount'];
            $receivedAmount = (float) $verified['amount'];
            $providerTxId = $verified['provider_transaction_id'];
            $txCode = strtoupper($provider) . '-' . $providerTxId . '-' . bin2hex(random_bytes(2));

            // Amount mismatch check (BR-009, BR-011, TC-010, TC-012)
            if (abs($expectedAmount - $receivedAmount) > 0.01) {
                if ($provider === 'bank_transfer') {
                    $this->payments->updatePaymentStatus((int) $payment['id'], 'reconciliation_required');
                    $this->orders->updateStatuses((int) $order['id'], null, 'reconciliation_required');
                    $this->payments->createTransaction([
                        'payment_id' => (int) $payment['id'],
                        'provider' => $provider,
                        'provider_transaction_id' => $providerTxId,
                        'transaction_code' => $txCode,
                        'amount' => $receivedAmount,
                        'transaction_type' => 'reconciliation',
                        'status' => 'amount_mismatch',
                        'response_code' => 'AMOUNT_MISMATCH',
                        'response_data' => ['expected' => $expectedAmount, 'received' => $receivedAmount],
                    ]);
                    $this->notifications->notifyAdmins(
                        'reconciliation',
                        "Chuyển khoản sai số tiền đơn {$order['order_code']}",
                        "Cần thu: " . vnd($expectedAmount) . " — Thực nhận: " . vnd($receivedAmount)
                    );
                    $this->audit->log(null, 'payment.reconciliation_required', 'payment', (int) $payment['id'], null, [
                        'order_code' => $order['order_code'],
                        'expected' => $expectedAmount,
                        'received' => $receivedAmount,
                    ]);
                    return [
                        'success' => true,
                        'reconciliation_required' => true,
                        'order_code' => $order['order_code'],
                        'message' => 'Số tiền chuyển khoản không khớp; đơn hàng đã chuyển vào hàng đợi đối soát.',
                    ];
                }

                $this->payments->createTransaction([
                    'payment_id' => (int) $payment['id'],
                    'provider' => $provider,
                    'provider_transaction_id' => $providerTxId,
                    'transaction_code' => $txCode,
                    'amount' => $receivedAmount,
                    'transaction_type' => 'payment',
                    'status' => 'failed',
                    'response_code' => 'AMOUNT_MISMATCH',
                    'response_data' => ['expected' => $expectedAmount, 'received' => $receivedAmount],
                ]);
                throw new AppException('Số tiền callback không khớp với giá trị thanh toán đơn hàng.', 422);
            }

            if ($verified['status'] !== 'paid') {
                $this->payments->updatePaymentStatus((int) $payment['id'], 'failed');
                $this->orders->updateStatuses((int) $order['id'], null, 'failed');
                $this->payments->createTransaction([
                    'payment_id' => (int) $payment['id'],
                    'provider' => $provider,
                    'provider_transaction_id' => $providerTxId,
                    'transaction_code' => $txCode,
                    'amount' => $receivedAmount,
                    'transaction_type' => 'payment',
                    'status' => 'failed',
                    'response_code' => $verified['response_code'],
                    'response_data' => Logger::sanitize($payload),
                ]);
                return ['success' => false, 'order_code' => $order['order_code'], 'status' => 'failed'];
            }

            // Verified full payment!
            $nowUtc = gmdate('Y-m-d H:i:s');
            $this->payments->updatePaymentStatus((int) $payment['id'], 'paid', $nowUtc);
            $newOrderStatus = $order['order_status'] === 'pending_payment' ? 'confirmed' : $order['order_status'];
            $this->orders->updateStatuses((int) $order['id'], $newOrderStatus, 'paid');

            if ($newOrderStatus !== $order['order_status']) {
                $this->orders->addStatusHistory(
                    (int) $order['id'],
                    $order['order_status'],
                    $newOrderStatus,
                    null,
                    "Xác nhận thanh toán thành công qua {$provider}"
                );
            }

            $this->payments->createTransaction([
                'payment_id' => (int) $payment['id'],
                'provider' => $provider,
                'provider_transaction_id' => $providerTxId,
                'transaction_code' => $txCode,
                'amount' => $receivedAmount,
                'transaction_type' => 'payment',
                'status' => 'success',
                'response_code' => $verified['response_code'],
                'response_data' => Logger::sanitize($payload),
            ]);

            $this->notifications->notifyUser((int) $order['user_id'], 'payment_paid', "Thanh toán thành công đơn {$order['order_code']}", 'Số tiền: ' . vnd($receivedAmount));
            $this->audit->log(null, 'payment.confirmed', 'payment', (int) $payment['id'], ['status' => $payment['status']], ['status' => 'paid', 'provider' => $provider, 'amount' => $receivedAmount]);

            return [
                'success' => true,
                'idempotent' => false,
                'order_code' => $order['order_code'],
                'payment_status' => 'paid',
            ];
        });
    }

    public function resolveReconciliation(int $paymentId, string $decision, string $note, int $actorId): void
    {
        Database::transaction(function () use ($paymentId, $decision, $note, $actorId): void {
            $payment = $this->payments->findByIdForUpdate($paymentId);
            if (!$payment) {
                throw new AppException('Không tìm thấy giao dịch thanh toán.', 404);
            }
            if ($payment['status'] !== 'reconciliation_required') {
                throw new AppException('Giao dịch không ở trạng thái chờ đối soát.', 409);
            }
            $order = $this->orders->findById((int) $payment['order_id'], true);

            if ($decision === 'confirm_paid') {
                $this->payments->updatePaymentStatus($paymentId, 'paid', gmdate('Y-m-d H:i:s'));
                $newOrderStatus = $order['order_status'] === 'pending_payment' ? 'confirmed' : $order['order_status'];
                $this->orders->updateStatuses((int) $order['id'], $newOrderStatus, 'paid');
                if ($newOrderStatus !== $order['order_status']) {
                    $this->orders->addStatusHistory((int) $order['id'], $order['order_status'], $newOrderStatus, $actorId, "Admin đối soát xác nhận thanh toán: {$note}");
                }
                $this->payments->createTransaction([
                    'payment_id' => $paymentId,
                    'provider' => $payment['provider'] ?? 'bank_transfer',
                    'provider_transaction_id' => 'RECON-' . $paymentId . '-' . time(),
                    'transaction_code' => 'TX-RECON-' . $paymentId . '-' . bin2hex(random_bytes(2)),
                    'amount' => (float) $payment['amount'],
                    'transaction_type' => 'reconciliation_confirm',
                    'status' => 'success',
                    'response_code' => 'MANUAL_OK',
                    'response_data' => ['note' => $note, 'actor_id' => $actorId],
                ]);
            } elseif ($decision === 'mark_failed') {
                $this->payments->updatePaymentStatus($paymentId, 'failed');
                $this->orders->updateStatuses((int) $order['id'], null, 'failed');
            } else {
                throw new AppException('Quyết định đối soát không hợp lệ.', 422);
            }

            $this->audit->log($actorId, 'payment.resolve_reconciliation', 'payment', $paymentId, ['status' => 'reconciliation_required'], ['decision' => $decision, 'note' => $note]);
        });
    }
}
