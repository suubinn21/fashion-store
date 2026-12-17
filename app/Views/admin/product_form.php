<?php $isEdit = $product !== null; ?>
<div style="margin-bottom:16px;">
    <a href="/admin/products" class="btn btn-outline btn-sm">&larr; Danh sách sản phẩm</a>
</div>

<div class="grid-2" style="gap:20px;align-items:start;">
    <form action="<?= $isEdit ? '/admin/products/' . (int) $product['id'] : '/admin/products' ?>" method="post" class="card">
        <?= csrf_field() ?>
        <h2 style="margin:0 0 16px;font-size:1.1rem;"><?= $isEdit ? 'Thông tin sản phẩm' : 'Tạo sản phẩm mới' ?></h2>
        <div class="form-group">
            <label class="form-label">Tên sản phẩm</label>
            <input type="text" name="name" class="form-control" required value="<?= e($product['name'] ?? '') ?>">
        </div>
        <div class="grid-2">
            <div class="form-group">
                <label class="form-label">Danh mục</label>
                <select name="category_id" class="form-control" required>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= ($product['category_id'] ?? '') == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Thương hiệu</label>
                <select name="brand_id" class="form-control">
                    <option value="">— Không chọn —</option>
                    <?php foreach ($brands as $b): ?>
                        <option value="<?= (int) $b['id'] ?>" <?= ($product['brand_id'] ?? '') == $b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="grid-2">
            <div class="form-group">
                <label class="form-label">Giới tính</label>
                <select name="gender" class="form-control">
                    <?php foreach (['unisex' => 'Unisex', 'male' => 'Nam', 'female' => 'Nữ'] as $gVal => $gLabel): ?>
                        <option value="<?= $gVal ?>" <?= ($product['gender'] ?? 'unisex') === $gVal ? 'selected' : '' ?>><?= $gLabel ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Trạng thái</label>
                <select name="status" class="form-control">
                    <?php foreach (['active', 'draft', 'inactive'] as $st): ?>
                        <option value="<?= $st ?>" <?= ($product['status'] ?? 'active') === $st ? 'selected' : '' ?>><?= $st ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label class="form-label">Đường dẫn ảnh sản phẩm</label>
            <input type="text" name="image_path" class="form-control" value="<?= e($product['images'][0]['image_path'] ?? '/assets/images/prod_boxy_tee.jpg') ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Mô tả sản phẩm</label>
            <textarea name="description" rows="4" class="form-control"><?= e($product['description'] ?? '') ?></textarea>
        </div>

        <?php if (!$isEdit): ?>
            <div style="border-top:1px solid var(--border);padding-top:14px;margin-top:10px;">
                <h3 style="margin:0 0 10px;font-size:0.95rem;">Biến thể SKU khởi tạo (tùy chọn)</h3>
                <div class="grid-2">
                    <div class="form-group"><label class="form-label">Mã SKU</label><input type="text" name="sku" class="form-control" placeholder="FS-NEW-M"></div>
                    <div class="form-group"><label class="form-label">Giá bán (VND)</label><input type="number" name="price" class="form-control" value="499000"></div>
                    <div class="form-group"><label class="form-label">Size</label><select name="size_id" class="form-control"><?php foreach ($sizes as $s): ?><option value="<?= (int) $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
                    <div class="form-group"><label class="form-label">Màu</label><select name="color_id" class="form-control"><?php foreach ($colors as $cl): ?><option value="<?= (int) $cl['id'] ?>"><?= e($cl['name']) ?></option><?php endforeach; ?></select></div>
                </div>
            </div>
        <?php endif; ?>

        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Lưu thay đổi' : 'Tạo sản phẩm' ?></button>
    </form>

    <?php if ($isEdit): ?>
        <div class="card">
            <h2 style="margin:0 0 14px;font-size:1.1rem;">Biến thể SKU (Size &times; Màu)</h2>
            <div class="table-wrap" style="margin-bottom:18px;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>SKU</th>
                            <th>Size / Màu</th>
                            <th>Giá bán</th>
                            <th>Giá vốn</th>
                            <th>Khả dụng</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($product['variants'] as $v): ?>
                            <tr>
                                <td><strong><?= e($v['sku']) ?></strong></td>
                                <td><?= e($v['size_name']) ?> / <?= e($v['color_name']) ?></td>
                                <td><?= vnd($v['price']) ?></td>
                                <td><?= vnd($v['cost_price']) ?></td>
                                <td><?= (int) $v['available'] ?> (On-hand: <?= (int) $v['on_hand'] ?>)</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <form action="/admin/products/<?= (int) $product['id'] ?>/variants" method="post">
                <?= csrf_field() ?>
                <h3 style="margin:0 0 10px;font-size:0.95rem;">Thêm biến thể mới</h3>
                <div class="grid-2">
                    <div class="form-group"><label class="form-label">SKU (Duy nhất)</label><input type="text" name="sku" class="form-control" required placeholder="FS-SKU-01"></div>
                    <div class="form-group"><label class="form-label">Giá bán (VND)</label><input type="number" name="price" class="form-control" required min="0"></div>
                    <div class="form-group"><label class="form-label">Size</label><select name="size_id" class="form-control"><?php foreach ($sizes as $s): ?><option value="<?= (int) $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
                    <div class="form-group"><label class="form-label">Màu sắc</label><select name="color_id" class="form-control"><?php foreach ($colors as $cl): ?><option value="<?= (int) $cl['id'] ?>"><?= e($cl['name']) ?></option><?php endforeach; ?></select></div>
                    <div class="form-group"><label class="form-label">Giá vốn (VND)</label><input type="number" name="cost_price" class="form-control" value="0" min="0"></div>
                    <div class="form-group"><label class="form-label">Tồn kho ban đầu</label><input type="number" name="initial_stock" class="form-control" value="10" min="0"></div>
                </div>
                <button type="submit" class="btn btn-dark btn-sm">Thêm biến thể</button>
            </form>
        </div>
    <?php endif; ?>
</div>
