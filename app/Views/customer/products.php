<div class="container">
    <div class="catalog-layout">
        <aside class="filter-panel">
            <h2 style="margin:0 0 16px;font-size:1.05rem;">Bộ lọc sản phẩm</h2>
            <form action="/products" method="get">
                <div class="filter-group">
                    <label for="f-q">Từ khóa / SKU</label>
                    <input id="f-q" type="text" name="q" class="form-control" value="<?= e($filters['q'] ?? '') ?>" placeholder="Boxy, Denim, FS-...">
                </div>
                <div class="filter-group">
                    <label for="f-cat">Danh mục</label>
                    <select id="f-cat" name="category" class="form-control">
                        <option value="">Tất cả danh mục</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= e($cat['slug']) ?>" <?= ($filters['category'] ?? '') === $cat['slug'] ? 'selected' : '' ?>>
                                <?= $cat['parent_id'] ? '— ' : '' ?><?= e($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="f-gender">Giới tính</label>
                    <select id="f-gender" name="gender" class="form-control">
                        <option value="">Tất cả</option>
                        <option value="male" <?= ($filters['gender'] ?? '') === 'male' ? 'selected' : '' ?>>Nam</option>
                        <option value="female" <?= ($filters['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Nữ</option>
                        <option value="unisex" <?= ($filters['gender'] ?? '') === 'unisex' ? 'selected' : '' ?>>Unisex</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="f-size">Size</label>
                    <select id="f-size" name="size" class="form-control">
                        <option value="">Mọi kích cỡ</option>
                        <?php foreach ($sizes as $s): ?>
                            <option value="<?= e($s['name']) ?>" <?= ($filters['size'] ?? '') === $s['name'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="f-color">Màu sắc</label>
                    <select id="f-color" name="color" class="form-control">
                        <option value="">Mọi màu sắc</option>
                        <?php foreach ($colors as $cl): ?>
                            <option value="<?= e($cl['name']) ?>" <?= ($filters['color'] ?? '') === $cl['name'] ? 'selected' : '' ?>><?= e($cl['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Khoảng giá (VND)</label>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                        <input type="number" name="min_price" class="form-control" placeholder="Từ" value="<?= e($filters['min_price'] ?? '') ?>">
                        <input type="number" name="max_price" class="form-control" placeholder="Đến" value="<?= e($filters['max_price'] ?? '') ?>">
                    </div>
                </div>
                <div class="filter-group">
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                        <input type="checkbox" name="in_stock" value="1" <?= !empty($filters['in_stock']) ? 'checked' : '' ?>>
                        Chỉ hiển thị còn hàng
                    </label>
                </div>
                <div class="filter-group">
                    <label for="f-sort">Sắp xếp</label>
                    <select id="f-sort" name="sort" class="form-control">
                        <option value="newest" <?= ($filters['sort'] ?? 'newest') === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
                        <option value="price_asc" <?= ($filters['sort'] ?? '') === 'price_asc' ? 'selected' : '' ?>>Giá thấp đến cao</option>
                        <option value="price_desc" <?= ($filters['sort'] ?? '') === 'price_desc' ? 'selected' : '' ?>>Giá cao đến thấp</option>
                    </select>
                </div>
                <div style="display:flex;gap:8px;">
                    <button type="submit" class="btn btn-dark" style="flex:1;">Lọc</button>
                    <a href="/products" class="btn btn-outline">Đặt lại</a>
                </div>
            </form>
        </aside>

        <div>
            <div class="section-header" style="margin-bottom:18px;">
                <div>
                    <h1 class="section-title" style="font-size:1.5rem;">Bộ Sưu Tập Thời Trang</h1>
                    <p class="section-sub">Tìm thấy <?= (int) $result['total'] ?> sản phẩm phù hợp</p>
                </div>
            </div>

            <?php if (empty($result['items'])): ?>
                <div class="card" style="text-align:center;padding:48px 24px;">
                    <p style="margin:0 0 16px;color:var(--text-secondary);">Không có sản phẩm nào khớp tiêu chí lọc của bạn.</p>
                    <a href="/products" class="btn btn-dark">Xem tất cả sản phẩm</a>
                </div>
            <?php else: ?>
                <div class="product-grid-3">
                    <?php foreach ($result['items'] as $product): ?>
                        <?= \App\Core\View::partial('partials/product_card', ['product' => $product]) ?>
                    <?php endforeach; ?>
                </div>

                <?php if ($result['last_page'] > 1): ?>
                    <div style="display:flex;gap:8px;justify-content:center;margin-top:28px;">
                        <?php for ($p = 1; $p <= $result['last_page']; $p++):
                            $qParams = array_merge($filters, ['page' => $p]); ?>
                            <a href="/products?<?= e(http_build_query($qParams)) ?>" class="btn btn-sm <?= $p === $result['page'] ? 'btn-dark' : 'btn-outline' ?>"><?= $p ?></a>
                        <?php endfor; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
