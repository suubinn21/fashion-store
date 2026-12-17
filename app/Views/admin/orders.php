<form action="/admin/orders" method="get" class="card" style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:18px;align-items:center;">
    <input type="text" name="q" value="<?= e($filters['q'] ?? '') ?>" class="form-control" placeholder="Tìm mã đơn, tên, SĐT..." style="max-width:260px;">
    <select name="order_status" class="form-control" style="max-width:200px;">
        <option value="">Mọi trạng thái đơn</option>
        <?php foreach (['pending_payment','pending_confirmation','confirmed','processing','packed','shipping','delivered','completed','cancelled','returned'] as $st): ?>
            <option value="<?= $st ?>" <?= ($filters['order_status'] ?? '') === $st ? 'selected' : '' ?>><?= $st ?></option>
        <?php endforeach; ?>
    </select>
    <select name="payment_status" class="form-control" style="max-width:200px;">
        <option value="">Mọi thanh toán</option>
        <?php foreach (['unpaid','pending','paid','failed','reconciliation_required','refunded'] as $ps): ?>
            <option value="<?= $ps ?>" <?= ($filters['payment_status'] ?? '') === $ps ? 'selected' : '' ?>><?= $ps ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-dark btn-sm">Lọc đơn hàng</button>
</form>

<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Mã đơn</th>
                <th>Khách hàng</th>
                <th>Ngày tạo</th>
                <th>PT Thanh toán</th>
                <th>TT Thanh toán</th>
                <th>Trạng thái đơn</th>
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
                    <td>
                        <?= e($o['recipient_name']) ?>
                        <div style="font-size:0.76rem;color:var(--text-muted);"><?= e($o['recipient_phone']) ?></div>
                    </td>
                    <td><?= dt_vn($o['created_at']) ?></td>
                    <td><?= e(strtoupper($o['payment_method'])) ?></td>
                    <td><span class="status-badge badge-<?= $psCls ?>"><?= e($psLabel) ?></span></td>
                    <td><span class="status-badge badge-<?= $osCls ?>"><?= e($osLabel) ?></span></td>
                    <td style="font-family:var(--font-display);font-weight:700;"><?= vnd($o['total_amount']) ?></td>
                    <td><a href="/admin/orders/<?= e($o['order_code']) ?>" class="btn btn-outline btn-sm">Xử lý</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
