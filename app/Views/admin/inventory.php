<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:18px;">
    <form action="/admin/inventory" method="get" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
        <input type="text" name="q" value="<?= e($q ?? '') ?>" class="form-control" placeholder="Tìm SKU hoặc tên sản phẩm..." style="width:250px;">
        <label style="display:flex;align-items:center;gap:6px;font-size:0.86rem;">
            <input type="checkbox" name="low_stock" value="1" <?= !empty($lowOnly) ? 'checked' : '' ?>> Chỉ tồn thấp
        </label>
        <button type="submit" class="btn btn-outline btn-sm">Lọc</button>
    </form>
    <a href="/admin/purchase-receipts" class="btn btn-primary btn-sm">Phiếu nhập kho</a>
</div>

<div class="split-layout">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>SKU</th>
                    <th>Sản phẩm</th>
                    <th>On-hand</th>
                    <th>Reserved</th>
                    <th>Available</th>
                    <th>Min</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($inventory as $inv): ?>
                    <tr>
                        <td><strong><?= e($inv['sku']) ?></strong></td>
                        <td>
                            <?= e($inv['product_name']) ?>
                            <div style="font-size:0.76rem;color:var(--text-muted);"><?= e($inv['size_name']) ?> / <?= e($inv['color_name']) ?></div>
                        </td>
                        <td><?= (int) $inv['on_hand'] ?></td>
                        <td><?= (int) $inv['reserved'] ?></td>
                        <td>
                            <span class="status-badge badge-<?= ((int) $inv['available'] <= (int) $inv['min_stock']) ? 'red' : 'green' ?>">
                                <?= (int) $inv['available'] ?>
                            </span>
                        </td>
                        <td><?= (int) $inv['min_stock'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div style="display:flex;flex-direction:column;gap:20px;">
        <form action="/admin/inventory/adjust" method="post" class="card">
            <?= csrf_field() ?>
            <h2 style="margin:0 0 12px;font-size:1.05rem;">Điều chỉnh tồn kho thủ công (FR-INV-003)</h2>
            <div class="form-group">
                <label class="form-label">Chọn SKU biến thể</label>
                <select name="variant_id" class="form-control" required>
                    <?php foreach ($inventory as $inv): ?>
                        <option value="<?= (int) $inv['variant_id'] ?>"><?= e($inv['sku']) ?> — <?= e($inv['product_name']) ?> (On-hand: <?= (int) $inv['on_hand'] ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Số lượng điều chỉnh (+ tăng / - giảm)</label>
                <input type="number" name="delta" class="form-control" required placeholder="-2 hoặc +5">
            </div>
            <div class="form-group">
                <label class="form-label">Lý do điều chỉnh (bắt buộc)</label>
                <input type="text" name="reason" class="form-control" required placeholder="Kiểm kê định kỳ / hàng mẫu...">
            </div>
            <button type="submit" class="btn btn-dark btn-sm">Ghi nhận điều chỉnh</button>
        </form>

        <div class="card">
            <h3 style="margin:0 0 12px;font-size:1rem;">Biến động kho gần nhất</h3>
            <div style="display:flex;flex-direction:column;gap:8px;max-height:360px;overflow-y:auto;font-size:0.82rem;">
                <?php foreach ($movements as $m): ?>
                    <div style="padding-bottom:8px;border-bottom:1px solid var(--border);">
                        <strong><?= e($m['sku']) ?></strong> &bull;
                        <span class="status-badge badge-slate"><?= e($m['movement_type']) ?></span>
                        <strong><?= (int) $m['quantity'] >= 0 ? '+' . (int) $m['quantity'] : (int) $m['quantity'] ?></strong>
                        (<?= (int) $m['before_quantity'] ?> &rarr; <?= (int) $m['after_quantity'] ?>)
                        <div style="color:var(--text-muted);"><?= e($m['note']) ?> &bull; bởi <?= e($m['actor_name']) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
