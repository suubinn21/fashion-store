<?php
[$osLabel, $osCls] = order_status_label($order['order_status']);
[$psLabel, $psCls] = payment_status_label($order['payment_status']);
?>
<div style="margin-bottom:14px;">
    <a href="/staff/orders" class="btn btn-outline btn-sm">&larr; Danh sách đơn</a>
</div>

<div class="grid-2" style="gap:20px;align-items:start;">
    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <h2 style="margin:0;font-family:var(--font-display);"><?= e($order['order_code']) ?></h2>
            <div style="display:flex;gap:8px;">
                <span class="status-badge badge-<?= $psCls ?>"><?= e($psLabel) ?></span>
                <span class="status-badge badge-<?= $osCls ?>"><?= e($osLabel) ?></span>
            </div>
        </div>
        <p style="font-size:0.88rem;color:var(--text-secondary);">
            Người nhận: <strong><?= e($order['recipient_name']) ?></strong> &bull; <?= e($order['recipient_phone']) ?><br>
            Địa chỉ: <?= e($order['shipping_address']) ?>
        </p>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Sản phẩm</th>
                        <th>SKU</th>
                        <th>SL</th>
                        <th>Thành tiền</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($order['items'] as $oi): ?>
                        <tr>
                            <td><?= e($oi['product_name']) ?> (<?= e($oi['size_name']) ?>/<?= e($oi['color_name']) ?>)</td>
                            <td><code><?= e($oi['sku']) ?></code></td>
                            <td><?= (int) $oi['quantity'] ?></td>
                            <td><?= vnd($oi['total_price']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div style="display:flex;flex-direction:column;gap:20px;">
        <?php if (auth_can('order.update')): ?>
            <form action="/staff/orders/<?= e($order['order_code']) ?>/status" method="post" class="card">
                <?= csrf_field() ?>
                <h3 style="margin:0 0 12px;font-size:1rem;">Cập nhật trạng thái xử lý</h3>
                <div class="form-group">
                    <label class="form-label">Trạng thái tiếp theo</label>
                    <select name="status" class="form-control">
                        <?php foreach (['confirmed','processing','packed','shipping','delivered','completed'] as $st): ?>
                            <option value="<?= $st ?>" <?= $order['order_status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Ghi chú nhân viên</label>
                    <input type="text" name="note" class="form-control" placeholder="Đã gọi xác nhận với khách">
                </div>
                <button type="submit" class="btn btn-dark btn-sm">Lưu trạng thái</button>
            </form>
        <?php endif; ?>

        <div class="card">
            <h3 style="margin:0 0 10px;font-size:1rem;">Lịch sử trạng thái</h3>
            <ul style="margin:0;padding-left:18px;font-size:0.86rem;">
                <?php foreach ($order['history'] as $h): ?>
                    <li><?= dt_vn($h['created_at']) ?>: <strong><?= e($h['new_status']) ?></strong> <?= $h['note'] ? '— ' . e($h['note']) : '' ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>
