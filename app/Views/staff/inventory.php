<form action="/staff/inventory" method="get" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:16px;">
    <input type="text" name="q" value="<?= e($q ?? '') ?>" class="form-control" placeholder="Tìm SKU hoặc tên sản phẩm..." style="max-width:280px;">
    <label style="display:flex;align-items:center;gap:6px;font-size:0.86rem;">
        <input type="checkbox" name="low_stock" value="1" <?= !empty($lowOnly) ? 'checked' : '' ?>> Chỉ tồn thấp
    </label>
    <button type="submit" class="btn btn-dark btn-sm">Kiểm tra kho</button>
</form>

<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>SKU</th>
                <th>Sản phẩm</th>
                <th>Phân loại</th>
                <th>Tồn vật lý (On-hand)</th>
                <th>Đang giữ (Reserved)</th>
                <th>Khả dụng (Available)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($inventory as $inv): ?>
                <tr>
                    <td><code><?= e($inv['sku']) ?></code></td>
                    <td><strong><?= e($inv['product_name']) ?></strong></td>
                    <td><?= e($inv['size_name']) ?> / <?= e($inv['color_name']) ?></td>
                    <td><?= (int) $inv['on_hand'] ?></td>
                    <td><?= (int) $inv['reserved'] ?></td>
                    <td>
                        <span class="status-badge badge-<?= ((int) $inv['available'] <= (int) $inv['min_stock']) ? 'red' : 'green' ?>">
                            <?= (int) $inv['available'] ?>
                        </span>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
