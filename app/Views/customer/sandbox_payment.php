<div class="container" style="padding:40px 20px;max-width:680px;">
    <div class="card" style="padding:28px;">
        <div class="status-badge badge-amber" style="margin-bottom:10px;">Cổng thanh toán thử nghiệm (Sandbox Webhook)</div>
        <h1 style="margin:0 0 8px;font-family:var(--font-display);font-size:1.5rem;">
            Thanh toán đơn <?= e($order['order_code']) ?>
        </h1>
        <p style="color:var(--text-secondary);margin:0 0 20px;">
            Phương thức: <strong><?= e(strtoupper($order['payment_method'])) ?></strong> &bull; Số tiền cần thanh toán:
            <strong style="font-family:var(--font-display);color:var(--accent);font-size:1.2rem;"><?= vnd($order['total_amount']) ?></strong>
        </p>

        <?php if (!empty($paymentInfo['qr_payload'])): $qr = $paymentInfo['qr_payload']; ?>
            <div class="card" style="background:var(--bg-stone);margin-bottom:20px;">
                <h3 style="margin:0 0 10px;font-size:1rem;">Thông tin chuyển khoản VietQR</h3>
                <div style="font-size:0.9rem;display:flex;flex-direction:column;gap:6px;">
                    <div>Ngân hàng: <strong><?= e($qr['bank_code']) ?></strong></div>
                    <div>Số tài khoản: <strong><?= e($qr['account_number']) ?></strong></div>
                    <div>Chủ tài khoản: <strong><?= e($qr['account_name']) ?></strong></div>
                    <div>Số tiền: <strong><?= vnd($qr['amount']) ?></strong></div>
                    <div>Nội dung CK bắt buộc: <strong style="color:var(--accent);"><?= e($qr['transfer_content']) ?></strong></div>
                </div>
            </div>
        <?php endif; ?>

        <p style="font-size:0.86rem;color:var(--text-secondary);margin-bottom:16px;">
            Trong môi trường Sandbox, nhấn một trong các nút dưới đây để gửi callback/webhook có chữ ký mật mã hợp lệ tới máy chủ xác nhận (tồn kho chỉ xác nhận thanh toán khi webhook kiểm tra đủ chữ ký và số tiền).
        </p>

        <div style="display:flex;flex-wrap:wrap;gap:12px;">
            <form action="/payment/sandbox/<?= e($order['payment']['transaction_reference']) ?>/simulate" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="outcome" value="success">
                <button type="submit" class="btn btn-primary">Xác nhận thanh toán thành công</button>
            </form>

            <?php if ($order['payment_method'] === 'bank_transfer'): ?>
                <form action="/payment/sandbox/<?= e($order['payment']['transaction_reference']) ?>/simulate" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="outcome" value="underpaid">
                    <button type="submit" class="btn btn-outline">Mô phỏng CK thiếu 50.000₫ (Đối soát)</button>
                </form>
            <?php endif; ?>

            <form action="/payment/sandbox/<?= e($order['payment']['transaction_reference']) ?>/simulate" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="outcome" value="failed">
                <button type="submit" class="btn btn-outline" style="color:var(--danger);">Mô phỏng hủy / Thất bại</button>
            </form>
        </div>
    </div>
</div>
