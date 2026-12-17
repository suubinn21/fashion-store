<div style="margin-bottom:14px;">
    <a href="/admin/returns" class="btn btn-outline btn-sm">&larr; Danh sách đổi trả</a>
</div>

<div class="grid-2" style="gap:20px;align-items:start;">
    <div class="card">
        <h2 style="margin:0 0 8px;font-size:1.2rem;"><?= e($ret['request_code']) ?></h2>
        <div style="font-size:0.86rem;color:var(--text-secondary);margin-bottom:14px;">
            Đơn hàng: <strong><?= e($ret['order_code']) ?></strong> &bull; Khách: <?= e($ret['customer_name']) ?> &bull; Trạng thái: <span class="status-badge badge-indigo"><?= e($ret['status']) ?></span>
        </div>
        <p style="background:var(--bg-stone);padding:12px;border-radius:6px;font-size:0.9rem;"><strong>Lý do:</strong> <?= e($ret['reason']) ?></p>

        <div class="table-wrap" style="margin-top:16px;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Sản phẩm / SKU</th>
                        <th>SL trả</th>
                        <th>Tình trạng kiểm tra</th>
                        <th>Hướng xử lý</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ret['items'] as $it): ?>
                        <tr>
                            <td><?= e($it['product_name']) ?> (<?= e($it['sku']) ?>)</td>
                            <td><?= (int) $it['quantity'] ?></td>
                            <td><?= e($it['condition'] ?? 'Chờ kiểm tra') ?></td>
                            <td><span class="status-badge badge-slate"><?= e($it['resolution']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div style="display:flex;flex-direction:column;gap:20px;">
        <?php if (in_array($ret['status'], ['pending', 'received', 'inspecting'], true) && auth_can('return.approve')): ?>
            <form action="/admin/returns/<?= (int) $ret['id'] ?>/decide" method="post" class="card">
                <?= csrf_field() ?>
                <h3 style="margin:0 0 12px;font-size:1rem;">Phê duyệt đổi trả &amp; Nhập lại kho</h3>
                <?php foreach ($ret['items'] as $it): ?>
                    <div class="form-group">
                        <label class="form-label"><?= e($it['sku']) ?> — Hướng xử lý kho</label>
                        <select name="resolutions[<?= (int) $it['id'] ?>]" class="form-control">
                            <option value="restock" <?= $it['resolution'] === 'restock' ? 'selected' : '' ?>>Nhập lại kho (Restock)</option>
                            <option value="damaged" <?= $it['resolution'] === 'damaged' ? 'selected' : '' ?>>Hàng lỗi (Không nhập lại kho)</option>
                        </select>
                    </div>
                <?php endforeach; ?>
                <div class="form-group">
                    <label class="form-label">Ghi chú phê duyệt</label>
                    <input type="text" name="note" class="form-control" placeholder="Đã kiểm tra tem mác đạt chuẩn">
                </div>
                <div style="display:flex;gap:10px;">
                    <button type="submit" name="decision" value="approved" class="btn btn-primary btn-sm">Duyệt yêu cầu</button>
                    <button type="submit" name="decision" value="rejected" class="btn btn-outline btn-sm" style="color:var(--danger);">Từ chối</button>
                </div>
            </form>
        <?php endif; ?>

        <?php if ($ret['status'] === 'approved' && auth_can('refund.approve')):
            $suggestAmount = 0;
            foreach ($ret['items'] as $it) {
                $suggestAmount += (float) $it['unit_price'] * (int) $it['quantity'];
            } ?>
            <form action="/admin/returns/<?= (int) $ret['id'] ?>/refund" method="post" class="card">
                <?= csrf_field() ?>
                <input type="hidden" name="idempotency_key" value="refund-<?= (int) $ret['id'] ?>-<?= time() ?>">
                <h3 style="margin:0 0 12px;font-size:1rem;">Phê duyệt hoàn tiền (Admin)</h3>
                <div class="form-group">
                    <label class="form-label">Số tiền hoàn (VND)</label>
                    <input type="number" name="amount" class="form-control" value="<?= (float) min($suggestAmount, (float) $ret['order_total']) ?>" required min="1000">
                </div>
                <div class="form-group">
                    <label class="form-label">Ghi chú giao dịch hoàn</label>
                    <input type="text" name="note" class="form-control" value="Hoàn tiền theo yêu cầu <?= e($ret['request_code']) ?>">
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Thực hiện hoàn tiền</button>
            </form>
        <?php endif; ?>

        <?php if (!empty($ret['refunds'])): ?>
            <div class="card">
                <h3 style="margin:0 0 10px;font-size:1rem;">Lịch sử hoàn tiền</h3>
                <?php foreach ($ret['refunds'] as $rf): ?>
                    <div style="font-size:0.86rem;padding:6px 0;border-bottom:1px solid var(--border);">
                        <strong><?= e($rf['refund_code']) ?></strong> &bull; <?= vnd($rf['amount']) ?> &bull;
                        <span class="status-badge badge-green"><?= e($rf['status']) ?></span> &bull; Duyệt bởi: <?= e($rf['approver_name']) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
