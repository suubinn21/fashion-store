<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:18px;">
    <form action="/admin/products" method="get" style="display:flex;gap:8px;">
        <input type="text" name="q" value="<?= e($q ?? '') ?>" class="form-control" placeholder="Tìm sản phẩm..." style="width:260px;">
        <button type="submit" class="btn btn-outline btn-sm">Tìm</button>
    </form>
    <a href="/admin/products/create" class="btn btn-primary btn-sm">+ Thêm sản phẩm mới</a>
</div>

<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Sản phẩm</th>
                <th>Danh mục</th>
                <th>Giới tính</th>
                <th>Số biến thể</th>
                <th>Tồn khả dụng</th>
                <th>Trạng thái</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $p): ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <img src="<?= e($p['primary_image'] ?: '/assets/images/prod_boxy_tee.jpg') ?>" alt="" style="width:42px;height:52px;object-fit:cover;border-radius:4px;">
                            <div>
                                <strong><?= e($p['name']) ?></strong>
                                <div style="font-size:0.76rem;color:var(--text-muted);"><?= e($p['slug']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td><?= e($p['category_name']) ?></td>
                    <td><?= e($p['gender']) ?></td>
                    <td><?= (int) $p['variant_count'] ?></td>
                    <td><strong><?= (int) $p['total_available'] ?></strong></td>
                    <td><span class="status-badge badge-<?= $p['status'] === 'active' ? 'green' : 'slate' ?>"><?= e($p['status']) ?></span></td>
                    <td><a href="/admin/products/<?= (int) $p['id'] ?>/edit" class="btn btn-outline btn-sm">Sửa &amp; SKU</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
