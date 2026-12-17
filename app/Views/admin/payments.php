<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;">
    <a href="/admin/payments" class="btn btn-sm <?= !$statusFilter ? 'btn-dark' : 'btn-outline' ?>">Tất cả</a>
    <a href="/admin/payments?status=reconciliation_required" class="btn btn-sm <?= $statusFilter === 'reconciliation_required' ? 'btn-danger' : 'btn-outline' ?>">Cần đối soát</a>
    <a href="/admin/payments?status=paid" class="btn btn-sm <?= $statusFilter === 'paid' ? 'btn-dark' : 'btn-outline' ?>">Đã thanh toán</a>
    <a href="/admin/payments?status=pending" class="btn btn-sm <?= $statusFilter === 'pending' ? 'btn-dark' : 'btn-outline' ?>">Chờ thanh toán</a>
</div>

<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Mã tham chiếu</th>
                <th>Đơn hàng</th>
                <th>Phương thức</th>
                <th>Số tiền</th>
                <th>Trạng thái</th>
                <th>Thời gian</th>
                <th>Xử lý đối soát</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($payments as $p):
                [$psLabel, $psCls] = payment_status_label($p['status']); ?>
                <tr>
                    <td><code><?= e($p['transaction_reference']) ?></code></td>
                    <td><a href="/admin/orders/<?= e($p['order_code']) ?>" style="color:var(--cobalt);font-weight:700;"><?= e($p['order_code']) ?></a></td>
                    <td><?= e($p['method_name']) ?></td>
                    <td style="font-family:var(--font-display);font-weight:700;"><?= vnd($p['amount']) ?></td>
                    <td><span class="status-badge badge-<?= $psCls ?>"><?= e($psLabel) ?></span></td>
                    <td><?= dt_vn($p['paid_at'] ?? $p['created_at']) ?></td>
                    <td>
                        <?php if ($p['status'] === 'reconciliation_required'): ?>
                            <div style="display:flex;gap:6px;">
                                <form action="/admin/payments/<?= (int) $p['id'] ?>/reconcile" method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="decision" value="confirm_paid">
                                    <input type="hidden" name="note" value="Admin đã kiểm tra sao kê và xác nhận đủ">
                                    <button type="submit" class="btn btn-primary btn-sm">Xác nhận đã thu</button>
                                </form>
                                <form action="/admin/payments/<?= (int) $p['id'] ?>/reconcile" method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="decision" value="mark_failed">
                                    <button type="submit" class="btn btn-outline btn-sm" style="color:var(--danger);">Từ chối</button>
                                </form>
                            </div>
                        <?php else: ?>
                            <span style="color:var(--text-muted);font-size:0.8rem;">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
