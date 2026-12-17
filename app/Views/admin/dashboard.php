<?php
$kpis = $report['kpis'] ?? [];
$lowStock = $report['low_stock'] ?? [];
?>
<div class="grid-4" style="margin-bottom:24px;">
    <div class="kpi-card">
        <div class="kpi-label">Doanh thu đã thanh toán (30d)</div>
        <div class="kpi-value" style="color:var(--success);"><?= vnd($kpis['paid_revenue'] ?? 0) ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Tổng đơn hàng (30d)</div>
        <div class="kpi-value"><?= (int) ($kpis['total_orders'] ?? 0) ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Cần đối soát thanh toán</div>
        <div class="kpi-value" style="color:<?= count($reconciliations) > 0 ? 'var(--danger)' : 'var(--text-primary)' ?>;"><?= count($reconciliations) ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">SKU tồn kho thấp</div>
        <div class="kpi-value" style="color:<?= count($lowStock) > 0 ? 'var(--warning)' : 'var(--text-primary)' ?>;"><?= count($lowStock) ?></div>
    </div>
</div>

<?php if (!empty($reconciliations)): ?>
    <div class="alert alert-error" style="margin-bottom:20px;">
        <span>Có <strong><?= count($reconciliations) ?></strong> giao dịch chuyển khoản đang chờ đối soát thủ công.</span>
        <a href="/admin/payments?status=reconciliation_required" class="btn btn-danger btn-sm">Xử lý ngay</a>
    </div>
<?php endif; ?>

<div class="split-layout" style="gap:20px;">
    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
            <h2 style="margin:0;font-size:1.05rem;">Đơn hàng gần nhất</h2>
            <a href="/admin/orders" class="btn btn-outline btn-sm">Tất cả đơn</a>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Mã đơn</th>
                        <th>Khách hàng</th>
                        <th>Thanh toán</th>
                        <th>Trạng thái</th>
                        <th>Tổng</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentOrders as $o):
                        [$osLabel, $osCls] = order_status_label($o['order_status']);
                        [$psLabel, $psCls] = payment_status_label($o['payment_status']); ?>
                        <tr>
                            <td><a href="/admin/orders/<?= e($o['order_code']) ?>" style="font-weight:700;color:var(--cobalt);"><?= e($o['order_code']) ?></a></td>
                            <td><?= e($o['recipient_name']) ?></td>
                            <td><span class="status-badge badge-<?= $psCls ?>"><?= e($psLabel) ?></span></td>
                            <td><span class="status-badge badge-<?= $osCls ?>"><?= e($osLabel) ?></span></td>
                            <td style="font-family:var(--font-display);font-weight:700;"><?= vnd($o['total_amount']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
            <h2 style="margin:0;font-size:1.05rem;">Cảnh báo tồn kho thấp</h2>
            <a href="/admin/inventory?low_stock=1" class="btn btn-outline btn-sm">Xem kho</a>
        </div>
        <?php if (empty($lowStock)): ?>
            <p style="margin:0;color:var(--text-secondary);">Tất cả SKU đều có mức tồn kho an toàn.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>SKU</th>
                            <th>Sản phẩm</th>
                            <th>On-hand</th>
                            <th>Reserved</th>
                            <th>Available</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lowStock as $ls): ?>
                            <tr>
                                <td><strong><?= e($ls['sku']) ?></strong></td>
                                <td><?= e($ls['product_name']) ?> (<?= e($ls['size_name']) ?>/<?= e($ls['color_name']) ?>)</td>
                                <td><?= (int) $ls['on_hand'] ?></td>
                                <td><?= (int) $ls['reserved'] ?></td>
                                <td><span class="status-badge badge-red"><?= (int) $ls['available'] ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
