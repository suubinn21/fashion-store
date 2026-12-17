<div class="grid-2" style="gap:20px;align-items:start;">
    <div class="card">
        <h2 style="margin:0 0 14px;font-size:1.1rem;">Danh mục sản phẩm</h2>
        <div class="table-wrap" style="margin-bottom:18px;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tên danh mục</th>
                        <th>Danh mục cha</th>
                        <th>Slug</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $c): ?>
                        <tr>
                            <td><strong><?= e($c['name']) ?></strong></td>
                            <td><?= e($c['parent_name'] ?? '—') ?></td>
                            <td><code><?= e($c['slug']) ?></code></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <form action="/admin/categories" method="post">
            <?= csrf_field() ?>
            <h3 style="margin:0 0 10px;font-size:0.95rem;">Thêm danh mục mới</h3>
            <div class="form-group">
                <label class="form-label">Tên danh mục</label>
                <input type="text" name="name" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Danh mục cha (tùy chọn)</label>
                <select name="parent_id" class="form-control">
                    <option value="">— Danh mục gốc —</option>
                    <?php foreach ($categories as $c): if (!$c['parent_id']): ?>
                        <option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option>
                    <?php endif; endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-dark btn-sm">Tạo danh mục</button>
        </form>
    </div>

    <div class="card">
        <h2 style="margin:0 0 14px;font-size:1.1rem;">Thương hiệu</h2>
        <div class="table-wrap" style="margin-bottom:18px;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Thương hiệu</th>
                        <th>Slug</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($brands as $b): ?>
                        <tr>
                            <td><strong><?= e($b['name']) ?></strong></td>
                            <td><code><?= e($b['slug']) ?></code></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <form action="/admin/brands" method="post">
            <?= csrf_field() ?>
            <h3 style="margin:0 0 10px;font-size:0.95rem;">Thêm thương hiệu mới</h3>
            <div class="form-group">
                <label class="form-label">Tên thương hiệu</label>
                <input type="text" name="name" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-dark btn-sm">Tạo thương hiệu</button>
        </form>
    </div>
</div>
