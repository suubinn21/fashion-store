<?php
$genderMap = ['male' => 'Nam', 'female' => 'Nữ', 'unisex' => 'Unisex'];
$avail = (int) ($product['total_available'] ?? 0);
?>
<a href="/products/<?= e($product['slug']) ?>" class="product-card">
    <div class="product-thumb">
        <img src="<?= e($product['primary_image']) ?>" alt="<?= e($product['name']) ?>" loading="lazy">
        <span class="product-gender-tag"><?= e($genderMap[$product['gender']] ?? 'Unisex') ?></span>
    </div>
    <div class="product-body">
        <div class="product-cat"><?= e($product['category_name'] ?? 'Thời trang') ?></div>
        <h3 class="product-name"><?= e($product['name']) ?></h3>
        <?php if (!empty($product['colors'])): ?>
            <div class="swatch-row">
                <?php foreach ($product['colors'] as $c): ?>
                    <span class="swatch-dot" style="background:<?= e($c['hex_code'] ?: '#222') ?>;" title="<?= e($c['name']) ?>"></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div class="product-meta-row">
            <span class="product-price"><?= vnd($product['min_price'] ?? 0) ?></span>
            <?php if ($avail <= 0): ?>
                <span class="status-badge badge-red">Hết hàng</span>
            <?php elseif ($avail <= 5): ?>
                <span class="status-badge badge-amber">Sắp hết</span>
            <?php else: ?>
                <span style="font-size:0.75rem;color:var(--text-muted);">Còn <?= $avail ?></span>
            <?php endif; ?>
        </div>
    </div>
</a>
