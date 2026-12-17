<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Core\Database;
use App\Core\Logger;
use App\Integrations\StandardShippingAdapter;
use App\Repositories\OrderRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\ShippingRepository;

class ShippingService
{
    private ShippingRepository $shipping;
    private OrderRepository $orders;
    private PaymentRepository $payments;
    private StandardShippingAdapter $adapter;
    private AuditService $audit;
    private NotificationService $notifications;

    public function __construct()
    {
        $this->shipping = new ShippingRepository();
        $this->orders = new OrderRepository();
        $this->payments = new PaymentRepository();
        $this->adapter = new StandardShippingAdapter();
        $this->audit = new AuditService();
        $this->notifications = new NotificationService();
    }

    public function createShipmentForOrder(string $orderCode, int $actorId): array
    {
        return Database::transaction(function () use ($orderCode, $actorId): array {
            $order = $this->orders->findByCode($orderCode, true);
            if (!$order) {
                throw new AppException('Không tìm thấy đơn hàng.', 404);
            }
            if (in_array($order['order_status'], ['cancelled', 'returned'], true)) {
                throw new AppException('Không thể tạo vận đơn cho đơn hàng đã hủy.', 409);
            }
            if ($this->shipping->findByOrderId((int) $order['id']) !== null) {
                throw new AppException('Đơn hàng này đã có vận đơn.', 409);
            }

            $providerCode = $order['shipping_provider_code'] ?: 'ghn_sandbox';
            $provider = $this->shipping->findProviderByCode($providerCode);
            if (!$provider) {
                throw new AppException('Không tìm thấy đối tác vận chuyển.', 404);
            }

            $waybill = $this->adapter->createWaybill($order, $provider);
            $codAmount = ($order['payment_method'] === 'cod' && $order['payment_status'] !== 'paid') ? (float) $order['total_amount'] : 0.0;

            $shipmentId = $this->shipping->createShipment([
                'order_id' => (int) $order['id'],
                'provider_id' => (int) $provider['id'],
                'tracking_code' => $waybill['tracking_code'],
                'shipping_fee' => (float) $order['shipping_fee'],
                'recipient_name_snapshot' => $order['recipient_name'],
                'recipient_phone_snapshot' => $order['recipient_phone'],
                'shipping_address_snapshot' => $order['shipping_address'],
                'provider_name_snapshot' => $provider['name'],
                'status' => $waybill['status'],
                'cod_amount' => $codAmount,
            ]);

            $this->shipping->addEvent($shipmentId, $waybill['status'], $waybill['description']);

            if (in_array($order['order_status'], ['confirmed', 'processing', 'packed'], true)) {
                $this->orders->updateStatuses((int) $order['id'], 'shipping');
                $this->orders->addStatusHistory((int) $order['id'], $order['order_status'], 'shipping', $actorId, "Tạo vận đơn {$waybill['tracking_code']}");
            }

            $this->audit->log($actorId, 'shipment.create', 'shipment', $shipmentId, null, [
                'order_code' => $order['order_code'],
                'tracking_code' => $waybill['tracking_code'],
            ]);

            return ['shipment_id' => $shipmentId, 'tracking_code' => $waybill['tracking_code']];
        });
    }

    public function handleWebhook(array $payload, array $headers, string $rawBody): array
    {
        $verified = $this->adapter->verifyWebhook($payload, $headers, $rawBody);
        if (!$verified['valid']) {
            Logger::security('shipping_webhook_invalid_signature', ['reason' => $verified['reason'] ?? 'invalid']);
            throw new AppException($verified['reason'] ?? 'Chữ ký webhook vận chuyển không hợp lệ.', 401);
        }

        return Database::transaction(function () use ($payload, $verified): array {
            if (!$this->payments->recordWebhookEventOnce('shipping', $verified['event_id'], Logger::sanitize($payload))) {
                return ['success' => true, 'idempotent' => true];
            }

            $shipment = $this->shipping->findByTrackingCode($verified['tracking_code'], true);
            if (!$shipment) {
                throw new AppException('Không tìm thấy mã vận đơn.', 404);
            }

            $status = $verified['status'];
            $codCollected = !empty($verified['cod_collected']);
            $this->shipping->updateStatus((int) $shipment['id'], $status, $codCollected);
            $this->shipping->addEvent((int) $shipment['id'], $status, $verified['description'], $verified['event_time']);

            $order = $this->orders->findById((int) $shipment['order_id'], true);
            if ($order) {
                if ($status === 'in_transit' && $order['order_status'] !== 'shipping') {
                    $this->orders->updateStatuses((int) $order['id'], 'shipping');
                    $this->orders->addStatusHistory((int) $order['id'], $order['order_status'], 'shipping', null, $verified['description']);
                } elseif ($status === 'delivered') {
                    if ($order['order_status'] !== 'delivered' && $order['order_status'] !== 'completed') {
                        $this->orders->updateStatuses((int) $order['id'], 'delivered');
                        $this->orders->addStatusHistory((int) $order['id'], $order['order_status'], 'delivered', null, 'Đối tác vận chuyển xác nhận giao thành công');
                    }
                    // COD payment confirmation ONLY upon verified partner delivery & COD collection (FR-PAY-001 / BR-010)
                    if ($order['payment_method'] === 'cod' && $codCollected && $order['payment_status'] !== 'paid') {
                        $payment = $this->payments->findByOrderIdForUpdate((int) $order['id']);
                        if ($payment) {
                            $this->payments->updatePaymentStatus((int) $payment['id'], 'paid', gmdate('Y-m-d H:i:s'));
                            $this->orders->updateStatuses((int) $order['id'], null, 'paid');
                            $this->payments->createTransaction([
                                'payment_id' => (int) $payment['id'],
                                'provider' => 'shipping_cod',
                                'provider_transaction_id' => 'COD-' . $shipment['tracking_code'],
                                'transaction_code' => 'TX-COD-' . $shipment['tracking_code'],
                                'amount' => (float) $payment['amount'],
                                'transaction_type' => 'cod_settlement',
                                'status' => 'success',
                                'response_code' => 'COD_OK',
                            ]);
                        }
                    }
                    $this->notifications->notifyUser((int) $order['user_id'], 'order_delivered', "Đơn hàng {$order['order_code']} đã giao", 'Cảm ơn bạn đã mua sắm tại Fashion Store!');
                }
            }

            return ['success' => true, 'tracking_code' => $verified['tracking_code'], 'status' => $status];
        });
    }
}
