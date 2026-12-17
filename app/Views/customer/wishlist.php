<div class="container">
    <div class="account-layout">
        <?= \App\Core\View::partial('partials/account_nav') ?>
        <div>
            <h1 class="section-title" style="margin-bottom:16px;">Sản Phẩm Yêu Thích</h1>
            <?php if (empty($items)): ?>
                <div class="card">
                    <p style="margin:0 0 14px;color:var(--text-secondary);">Danh sách yêu thích đang trống.</p>
                    <a href="/products" class="btn btn-dark btn-sm">Khám phá sản phẩm</a>
                </div>
            <?php else: ?>
                <div class="product-grid-3">
                    <?php foreach ($items as $item): ?>
                        <div class="product-card">
                            <a href="/products/<?= e($item['slug']) ?>" class="product-thumb">
                                <img src="<?= e($item['primary_image']) ?>" alt="<?= e($item['name']) ?>">
                            </a>
                            <div class="product-body">
                                <a href="/products/<?= e($item['slug']) ?>" class="product-name"><?= e($item['name']) ?></a>
                                <div class="product-meta-row">
                                    <span class="product-price"><?= vnd($item['min_price']) ?></span>
                                    <form action="/wishlist/toggle" method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                                        <button type="submit" class="btn btn-outline btn-sm">Bỏ lưu</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
