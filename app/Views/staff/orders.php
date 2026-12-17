<form action="/staff/orders" method="get" class="card" style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:18px;">
    <input type="text" name="q" value="<?= e($filters['q'] ?? '') ?>" class="form-control" placeholder="Tìm mã đơn, SĐT khách..." style="max-width:260px;">
    <select name="order_status" class="form-control" style="max-width:200px;">
        <option value="">Tất cả trạng thái</option>
        <?php foreach (['pending_payment','pending_confirmation','confirmed','processing','packed','shipping','delivered','completed','cancelled'] as $st): ?>
            <option value="<?= $st ?>" <?= ($filters['order_status'] ?? '') === $st ? 'selected' : '' ?>><?= $st ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-dark btn-sm">Lọc đơn</button>
</form>

<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Mã đơn</th>
                <th>Người nhận</th>
                <th>Ngày đặt</th>
                <th>Thanh toán</th>
                <th>Trạng thái</th>
                <th>Tổng tiền</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($orders as $o):
                [$osLabel, $osCls] = order_status_label($o['order_status']);
                [$psLabel, $psCls] = payment_status_label($o['payment_status']); ?>
                <tr>
                    <td><strong><?= e($o['order_code']) ?></strong></td>
                    <td><?= e($o['recipient_name']) ?> (<?= e($o['recipient_phone']) ?>)</td>
                    <td><?= dt_vn($o['created_at']) ?></td>
                    <td><span class="status-badge badge-<?= $psCls ?>"><?= e($psLabel) ?></span></td>
                    <td><span class="status-badge badge-<?= $osCls ?>"><?= e($osLabel) ?></span></td>
                    <td style="font-weight:700;"><?= vnd($o['total_amount']) ?></td>
                    <td><a href="/staff/orders/<?= e($o['order_code']) ?>" class="btn btn-outline btn-sm">Xem &amp; Hỗ trợ</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
