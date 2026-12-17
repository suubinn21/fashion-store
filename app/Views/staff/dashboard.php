<?php $kpis = $report['kpis'] ?? []; ?>
<div class="grid-4" style="margin-bottom:24px;">
    <div class="kpi-card">
        <div class="kpi-label">Đơn chờ xử lý</div>
        <div class="kpi-value" style="color:var(--accent);"><?= count($pendingOrders) ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Yêu cầu đổi trả chờ kiểm tra</div>
        <div class="kpi-value"><?= (int) $returnsCount ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Hội thoại hỗ trợ</div>
        <div class="kpi-value"><?= count($conversations) ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Tổng đơn 7 ngày (Giới hạn)</div>
        <div class="kpi-value"><?= (int) ($kpis['total_orders'] ?? 0) ?></div>
    </div>
</div>

<div class="grid-2" style="gap:20px;align-items:start;">
    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
            <h2 style="margin:0;font-size:1.05rem;">Đơn hàng cần hỗ trợ</h2>
            <a href="/staff/orders" class="btn btn-outline btn-sm">Tất cả đơn</a>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Mã đơn</th>
                        <th>Khách hàng</th>
                        <th>Trạng thái</th>
                        <th>Tổng</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pendingOrders as $o):
                        [$osLabel, $osCls] = order_status_label($o['order_status']); ?>
                        <tr>
                            <td><a href="/staff/orders/<?= e($o['order_code']) ?>" style="color:var(--cobalt);font-weight:700;"><?= e($o['order_code']) ?></a></td>
                            <td><?= e($o['recipient_name']) ?></td>
                            <td><span class="status-badge badge-<?= $osCls ?>"><?= e($osLabel) ?></span></td>
                            <td><?= vnd($o['total_amount']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
            <h2 style="margin:0;font-size:1.05rem;">Tin nhắn khách hàng gần nhất</h2>
            <a href="/staff/chat" class="btn btn-outline btn-sm">Mở Chat</a>
        </div>
        <div style="display:flex;flex-direction:column;gap:10px;">
            <?php foreach ($conversations as $c): ?>
                <a href="/staff/chat?c=<?= (int) $c['id'] ?>" style="padding:10px 12px;border:1px solid var(--border);border-radius:var(--radius-sm);display:flex;justify-content:space-between;align-items:center;">
                    <div>
                        <strong style="display:block;font-size:0.9rem;"><?= e($c['customer_name']) ?> — <?= e($c['subject']) ?></strong>
                        <span style="font-size:0.8rem;color:var(--text-muted);"><?= e(mb_strimwidth((string) ($c['last_message'] ?? ''), 0, 52, '...')) ?></span>
                    </div>
                    <?php if ((int) $c['unread_count'] > 0): ?>
                        <span class="status-badge badge-red"><?= (int) $c['unread_count'] ?> mới</span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>
