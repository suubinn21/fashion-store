<?php
$kpis = $report['kpis'] ?? [];
$refunds = $report['refunds'] ?? [];
$daily = $report['daily_series'] ?? [];
$maxRev = 1.0;
foreach ($daily as $d) {
    if ((float) $d['revenue'] > $maxRev) { $maxRev = (float) $d['revenue']; }
}
?>
<form action="/admin/reports" method="get" class="card" style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;margin-bottom:20px;">
    <div>
        <label class="form-label">Từ ngày</label>
        <input type="date" name="from" value="<?= e($report['from']) ?>" class="form-control">
    </div>
    <div>
        <label class="form-label">Đến ngày</label>
        <input type="date" name="to" value="<?= e($report['to']) ?>" class="form-control">
    </div>
    <button type="submit" class="btn btn-dark btn-sm">Xem báo cáo</button>
</form>

<div class="grid-4" style="margin-bottom:24px;">
    <div class="kpi-card">
        <div class="kpi-label">Doanh thu đã thu (Paid)</div>
        <div class="kpi-value" style="color:var(--success);"><?= vnd($kpis['paid_revenue'] ?? 0) ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Tổng giá trị đơn hợp lệ</div>
        <div class="kpi-value"><?= vnd($kpis['gross_order_value'] ?? 0) ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Thuế VAT đã ghi nhận</div>
        <div class="kpi-value"><?= vnd($kpis['total_vat'] ?? 0) ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Tổng hoàn tiền (<?= (int) ($refunds['refund_count'] ?? 0) ?> lượt)</div>
        <div class="kpi-value" style="color:var(--danger);"><?= vnd($refunds['refund_total'] ?? 0) ?></div>
    </div>
</div>

<div class="grid-2" style="gap:20px;align-items:start;">
    <div class="card">
        <h2 style="margin:0 0 14px;font-size:1.08rem;">Biểu đồ doanh thu theo ngày</h2>
        <?php if (empty($daily)): ?>
            <p style="color:var(--text-secondary);">Chưa có dữ liệu đơn hàng trong khoảng thời gian này.</p>
        <?php else: ?>
            <div style="display:flex;align-items:flex-end;gap:12px;height:180px;padding:16px 8px 0;border-bottom:1px solid var(--border);">
                <?php foreach ($daily as $d):
                    $pct = max(6, (int) round(((float) $d['revenue'] / $maxRev) * 140)); ?>
                    <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:6px;" title="<?= e($d['day']) ?>: <?= vnd($d['revenue']) ?>">
                        <span style="font-size:0.7rem;color:var(--text-muted);"><?= number_format((float) $d['revenue'] / 1000, 0) ?>k</span>
                        <div style="width:100%;max-width:42px;height:<?= $pct ?>px;background:var(--accent);border-radius:4px 4px 0 0;"></div>
                        <span style="font-size:0.72rem;"><?= e(substr($d['day'], 5)) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2 style="margin:0 0 14px;font-size:1.08rem;">Top sản phẩm bán chạy</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>SKU</th>
                        <th>Sản phẩm</th>
                        <th>SL bán</th>
                        <th>Doanh số</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($report['top_products'] as $tp): ?>
                        <tr>
                            <td><code><?= e($tp['sku']) ?></code></td>
                            <td><?= e($tp['product_name']) ?></td>
                            <td><strong><?= (int) $tp['units_sold'] ?></strong></td>
                            <td><?= vnd($tp['revenue']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
