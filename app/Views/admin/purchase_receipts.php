<div class="split-layout">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Mã phiếu</th>
                    <th>Nhà cung cấp</th>
                    <th>Tổng tiền</th>
                    <th>Trạng thái</th>
                    <th>Người tạo</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($receipts as $r): ?>
                    <tr>
                        <td><strong><?= e($r['receipt_code']) ?></strong></td>
                        <td><?= e($r['supplier_name']) ?></td>
                        <td style="font-family:var(--font-display);font-weight:700;"><?= vnd($r['total_amount']) ?></td>
                        <td>
                            <span class="status-badge badge-<?= $r['status'] === 'confirmed' ? 'green' : ($r['status'] === 'draft' ? 'amber' : 'red') ?>">
                                <?= e($r['status']) ?>
                            </span>
                        </td>
                        <td><?= e($r['creator_name']) ?></td>
                        <td>
                            <?php if ($r['status'] === 'draft'): ?>
                                <form action="/admin/purchase-receipts/<?= (int) $r['id'] ?>/confirm" method="post">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-primary btn-sm">Xác nhận nhập kho</button>
                                </form>
                            <?php else: ?>
                                <span style="font-size:0.78rem;color:var(--text-muted);"><?= e($r['confirmer_name'] ?? '—') ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <form action="/admin/purchase-receipts" method="post" class="card">
        <?= csrf_field() ?>
        <h2 style="margin:0 0 12px;font-size:1.05rem;">Tạo phiếu nhập kho mới</h2>
        <p style="font-size:0.82rem;color:var(--text-secondary);margin-top:0;">Phiếu tạo mới ở trạng thái <strong>draft</strong>; tồn kho chỉ tăng sau khi bấm Xác nhận.</p>
        <div class="form-group">
            <label class="form-label">Nhà cung cấp</label>
            <input type="text" name="supplier_name" class="form-control" required placeholder="Xưởng May SGN Textile">
        </div>
        <div class="form-group">
            <label class="form-label">Biến thể SKU</label>
            <select name="variant_id" class="form-control" required>
                <?php foreach ($variants as $v): ?>
                    <option value="<?= (int) $v['variant_id'] ?>"><?= e($v['sku']) ?> — <?= e($v['product_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="grid-2">
            <div class="form-group">
                <label class="form-label">Số lượng nhập</label>
                <input type="number" name="quantity" class="form-control" required min="1" value="10">
            </div>
            <div class="form-group">
                <label class="form-label">Đơn giá vốn (VND)</label>
                <input type="number" name="unit_cost" class="form-control" required min="0" value="180000">
            </div>
        </div>
        <div class="form-group">
            <label class="form-label">Ghi chú</label>
            <input type="text" name="note" class="form-control" placeholder="Lô hàng bổ sung cuối tuần">
        </div>
        <button type="submit" class="btn btn-dark btn-sm">Tạo phiếu nháp</button>
    </form>
</div>
