<?php
[$osLabel, $osCls] = order_status_label($order['order_status']);
[$psLabel, $psCls] = payment_status_label($order['payment_status']);
$hasActiveRes = false;
foreach ($order['reservations'] as $r) {
    if ($r['status'] === 'active') { $hasActiveRes = true; break; }
}
?>
<div style="margin-bottom:14px;">
    <a href="/admin/orders" class="btn btn-outline btn-sm">&larr; Danh sách đơn hàng</a>
</div>

<div class="grid-2" style="gap:20px;align-items:start;">
    <div style="display:flex;flex-direction:column;gap:20px;">
        <div class="card">
            <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:12px;">
                <div>
                    <h1 style="margin:0;font-family:var(--font-display);font-size:1.4rem;"><?= e($order['order_code']) ?></h1>
                    <div style="font-size:0.84rem;color:var(--text-muted);">Khách: <?= e($order['customer_name']) ?> (<?= e($order['customer_email']) ?>)</div>
                </div>
                <div style="display:flex;gap:8px;align-items:center;">
                    <span class="status-badge badge-<?= $psCls ?>"><?= e($psLabel) ?></span>
                    <span class="status-badge badge-<?= $osCls ?>"><?= e($osLabel) ?></span>
                </div>
            </div>

            <div style="margin-top:16px;display:flex;flex-wrap:wrap;gap:10px;">
                <?php if ($hasActiveRes && auth_can('order.export_stock')): ?>
                    <form action="/admin/orders/<?= e($order['order_code']) ?>/export-stock" method="post">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-primary btn-sm">Xuất kho thực tế (Consume Reservation)</button>
                    </form>
                <?php endif; ?>
                <?php if (empty($order['shipment']) && !in_array($order['order_status'], ['cancelled', 'returned'], true)): ?>
                    <form action="/admin/orders/<?= e($order['order_code']) ?>/shipment" method="post">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-dark btn-sm">Tạo vận đơn giao hàng</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Sản phẩm</th>
                        <th>SKU</th>
                        <th>SL</th>
                        <th>Đơn giá</th>
                        <th>VAT Snapshot</th>
                        <th>Thành tiền</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($order['items'] as $oi): ?>
                        <tr>
                            <td><?= e($oi['product_name']) ?> (<?= e($oi['size_name']) ?>/<?= e($oi['color_name']) ?>)</td>
                            <td><code><?= e($oi['sku']) ?></code></td>
                            <td><?= (int) $oi['quantity'] ?></td>
                            <td><?= vnd($oi['unit_price']) ?></td>
                            <td><?= vnd($oi['tax_amount']) ?></td>
                            <td style="font-weight:700;"><?= vnd($oi['total_price']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="card">
            <h3 style="margin:0 0 10px;font-size:1rem;">Giữ chỗ tồn kho (Stock Reservations)</h3>
            <?php foreach ($order['reservations'] as $res): ?>
                <div style="font-size:0.86rem;padding:6px 0;border-bottom:1px solid var(--border);">
                    Biến thể #<?= (int) $res['variant_id'] ?> &bull; SL: <strong><?= (int) $res['quantity'] ?></strong> &bull;
                    Trạng thái: <span class="status-badge badge-slate"><?= e($res['status']) ?></span> &bull;
                    Hết hạn: <?= dt_vn($res['expires_at']) ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div style="display:flex;flex-direction:column;gap:20px;">
        <form action="/admin/orders/<?= e($order['order_code']) ?>/status" method="post" class="card">
            <?= csrf_field() ?>
            <h3 style="margin:0 0 12px;font-size:1rem;">Cập nhật trạng thái đơn</h3>
            <div class="form-group">
                <label class="form-label">Trạng thái mới</label>
                <select name="status" class="form-control">
                    <?php foreach (['confirmed','processing','packed','shipping','delivered','completed','cancelled'] as $st): ?>
                        <option value="<?= $st ?>" <?= $order['order_status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Ghi chú xử lý</label>
                <input type="text" name="note" class="form-control" placeholder="Ví dụ: Đã đóng gói bàn giao ĐVVC">
            </div>
            <button type="submit" class="btn btn-dark btn-sm">Cập nhật trạng thái</button>
        </form>

        <div class="card">
            <h3 style="margin:0 0 10px;font-size:1rem;">Thông tin thanh toán &amp; Vận chuyển</h3>
            <div style="font-size:0.86rem;display:flex;flex-direction:column;gap:6px;">
                <div>Người nhận: <strong><?= e($order['recipient_name']) ?></strong> (<?= e($order['recipient_phone']) ?>)</div>
                <div>Địa chỉ: <?= e($order['shipping_address']) ?></div>
                <div>Tổng tiền: <strong style="color:var(--accent);"><?= vnd($order['total_amount']) ?></strong> (VAT: <?= vnd($order['tax_amount']) ?>)</div>
                <?php if (!empty($order['shipment'])): ?>
                    <div style="margin-top:8px;padding-top:8px;border-top:1px solid var(--border);">
                        Mã vận đơn: <strong><?= e($order['shipment']['tracking_code']) ?></strong> (<?= e($order['shipment']['status']) ?>)
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
