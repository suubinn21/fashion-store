<div class="container">
    <div class="account-layout">
        <?= \App\Core\View::partial('partials/account_nav') ?>
        <div>
            <h1 class="section-title" style="margin-bottom:16px;">Yêu Cầu Đổi Trả &amp; Hoàn Tiền</h1>
            <?php if (empty($returns)): ?>
                <div class="card">
                    <p style="margin:0;color:var(--text-secondary);">Bạn chưa có yêu cầu đổi trả nào. Bạn có thể gửi yêu cầu trong trang chi tiết đơn hàng đã giao.</p>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Mã yêu cầu</th>
                                <th>Đơn hàng</th>
                                <th>Lý do</th>
                                <th>Trạng thái</th>
                                <th>Hoàn tiền</th>
                                <th>Ngày tạo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($returns as $r): ?>
                                <tr>
                                    <td><strong><?= e($r['request_code']) ?></strong></td>
                                    <td><a href="/account/orders/<?= e($r['order_code']) ?>" style="color:var(--cobalt);font-weight:600;"><?= e($r['order_code']) ?></a></td>
                                    <td><?= e($r['reason']) ?></td>
                                    <td><span class="status-badge badge-indigo"><?= e($r['status']) ?></span></td>
                                    <td><?= $r['refund_amount'] ? vnd($r['refund_amount']) . ' (' . e($r['refund_status']) . ')' : '—' ?></td>
                                    <td><?= dt_vn($r['created_at']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
