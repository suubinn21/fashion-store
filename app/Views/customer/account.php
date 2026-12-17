<div class="container">
    <div class="account-layout">
        <?= \App\Core\View::partial('partials/account_nav') ?>
        <div style="display:flex;flex-direction:column;gap:20px;">
            <div class="card">
                <h1 style="margin:0 0 6px;font-family:var(--font-display);font-size:1.4rem;">Xin chào, <?= e($user['full_name']) ?></h1>
                <p style="margin:0;color:var(--text-secondary);font-size:0.9rem;">
                    Email: <?= e($user['email']) ?> &bull; SĐT: <?= e($user['phone'] ?? 'Chưa cập nhật') ?>
                </p>
            </div>

            <div class="grid-3">
                <div class="kpi-card">
                    <div class="kpi-label">Tổng đơn hàng</div>
                    <div class="kpi-value"><?= (int) $ordersCount ?></div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">Điểm thành viên</div>
                    <div class="kpi-value" style="color:var(--accent);"><?= (int) $loyaltyAccount['points_balance'] ?></div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">Hạng thành viên</div>
                    <div class="kpi-value" style="text-transform:uppercase;"><?= e($loyaltyAccount['tier']) ?></div>
                </div>
            </div>

            <div class="card">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
                    <h2 style="margin:0;font-size:1.08rem;">Đơn hàng gần đây</h2>
                    <a href="/account/orders" class="btn btn-outline btn-sm">Xem tất cả</a>
                </div>
                <?php if (empty($recentOrders)): ?>
                    <p style="margin:0;color:var(--text-secondary);">Bạn chưa có đơn hàng nào.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Mã đơn</th>
                                    <th>Ngày đặt</th>
                                    <th>Thanh toán</th>
                                    <th>Trạng thái</th>
                                    <th>Tổng tiền</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentOrders as $o):
                                    [$osLabel, $osCls] = order_status_label($o['order_status']);
                                    [$psLabel, $psCls] = payment_status_label($o['payment_status']); ?>
                                    <tr>
                                        <td><a href="/account/orders/<?= e($o['order_code']) ?>" style="font-weight:700;color:var(--cobalt);"><?= e($o['order_code']) ?></a></td>
                                        <td><?= dt_vn($o['created_at']) ?></td>
                                        <td><span class="status-badge badge-<?= $psCls ?>"><?= e($psLabel) ?></span></td>
                                        <td><span class="status-badge badge-<?= $osCls ?>"><?= e($osLabel) ?></span></td>
                                        <td style="font-family:var(--font-display);font-weight:700;"><?= vnd($o['total_amount']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
