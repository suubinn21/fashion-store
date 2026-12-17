<div class="container">
    <div class="account-layout">
        <?= \App\Core\View::partial('partials/account_nav') ?>
        <div>
            <h1 class="section-title" style="margin-bottom:16px;">Đơn Hàng Của Tôi</h1>
            <?php if (empty($orders)): ?>
                <div class="card" style="text-align:center;padding:42px;">
                    <p style="margin:0 0 16px;color:var(--text-secondary);">Bạn chưa có đơn hàng nào.</p>
                    <a href="/products" class="btn btn-primary">Mua sắm ngay</a>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Mã đơn</th>
                                <th>Ngày đặt</th>
                                <th>Số SP</th>
                                <th>Phương thức</th>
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
                                    <td style="font-family:var(--font-display);font-weight:700;"><?= e($o['order_code']) ?></td>
                                    <td><?= dt_vn($o['created_at']) ?></td>
                                    <td><?= (int) $o['total_items'] ?></td>
                                    <td><?= e(strtoupper($o['payment_method'])) ?></td>
                                    <td><span class="status-badge badge-<?= $psCls ?>"><?= e($psLabel) ?></span></td>
                                    <td><span class="status-badge badge-<?= $osCls ?>"><?= e($osLabel) ?></span></td>
                                    <td style="font-family:var(--font-display);font-weight:700;"><?= vnd($o['total_amount']) ?></td>
                                    <td><a href="/account/orders/<?= e($o['order_code']) ?>" class="btn btn-outline btn-sm">Chi tiết</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
