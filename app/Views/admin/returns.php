<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Mã yêu cầu</th>
                <th>Đơn hàng</th>
                <th>Khách hàng</th>
                <th>Số lượng SP</th>
                <th>Lý do</th>
                <th>Trạng thái</th>
                <th>Hoàn tiền</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($returns as $r): ?>
                <tr>
                    <td><strong><?= e($r['request_code']) ?></strong></td>
                    <td><a href="/admin/orders/<?= e($r['order_code']) ?>" style="color:var(--cobalt);font-weight:600;"><?= e($r['order_code']) ?></a></td>
                    <td><?= e($r['customer_name']) ?></td>
                    <td><?= (int) $r['total_items'] ?></td>
                    <td><?= e($r['reason']) ?></td>
                    <td><span class="status-badge badge-indigo"><?= e($r['status']) ?></span></td>
                    <td><?= $r['refund_amount'] ? vnd($r['refund_amount']) : '—' ?></td>
                    <td><a href="/admin/returns/<?= (int) $r['id'] ?>" class="btn btn-outline btn-sm">Xử lý</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
