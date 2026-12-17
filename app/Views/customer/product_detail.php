<?php
$colorsUnique = [];
$sizesUnique = [];
foreach ($product['variants'] as $v) {
    $colorsUnique[$v['color_name']] = $v['hex_code'];
    $sizesUnique[$v['size_name']] = true;
}
$avgRating = 0.0;
if (!empty($reviews)) {
    $avgRating = round(array_sum(array_column($reviews, 'rating')) / count($reviews), 1);
}
$primaryImg = $product['images'][0]['image_path'] ?? '/assets/images/prod_boxy_tee.jpg';
?>
<div class="container">
    <div style="padding-top:18px;font-size:0.84rem;color:var(--text-muted);">
        <a href="/">Trang chủ</a> / <a href="/products">Sản phẩm</a> / <span><?= e($product['name']) ?></span>
    </div>

    <div class="pd-grid">
        <div class="pd-gallery">
            <img src="<?= e($primaryImg) ?>" alt="<?= e($product['name']) ?>">
        </div>

        <div style="display:flex;flex-direction:column;gap:16px;">
            <div>
                <div style="font-size:0.8rem;text-transform:uppercase;letter-spacing:0.06em;color:var(--text-muted);margin-bottom:4px;">
                    <?= e($product['category_name']) ?><?= $product['brand_name'] ? ' • ' . e($product['brand_name']) : '' ?>
                </div>
                <h1 style="margin:0;font-family:var(--font-display);font-size:1.8rem;line-height:1.2;"><?= e($product['name']) ?></h1>
                <div style="display:flex;align-items:center;gap:12px;margin-top:8px;font-size:0.86rem;color:var(--text-secondary);">
                    <span>Mã SKU: <strong id="pd-sku">—</strong></span>
                    <span>•</span>
                    <span><?= count($reviews) ?> đánh giá<?= $avgRating > 0 ? " ({$avgRating}/5 ★)" : '' ?></span>
                </div>
            </div>

            <div style="display:flex;align-items:center;gap:14px;">
                <span id="pd-price" style="font-family:var(--font-display);font-size:1.7rem;font-weight:700;">—</span>
                <span id="pd-stock" class="status-badge badge-slate">Đang kiểm tra</span>
            </div>

            <p style="margin:0;color:var(--text-secondary);font-size:0.94rem;line-height:1.65;">
                <?= nl2br(e($product['description'] ?? '')) ?>
            </p>

            <div>
                <div class="form-label">Chọn màu sắc</div>
                <div class="variant-chip-group">
                    <?php foreach ($colorsUnique as $cName => $hex): ?>
                        <button type="button" class="variant-chip" data-color-btn="<?= e($cName) ?>">
                            <span class="swatch-dot" style="background:<?= e($hex ?: '#222') ?>;"></span>
                            <?= e($cName) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div>
                <div class="form-label">Chọn kích cỡ (Size)</div>
                <div class="variant-chip-group">
                    <?php foreach (array_keys($sizesUnique) as $sName): ?>
                        <button type="button" class="variant-chip" data-size-btn="<?= e($sName) ?>"><?= e($sName) ?></button>
                    <?php endforeach; ?>
                </div>
            </div>

            <form action="/cart/add" method="post" style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;margin-top:6px;">
                <?= csrf_field() ?>
                <input type="hidden" name="variant_id" id="pd-variant-id" value="">
                <div style="width:100px;">
                    <label for="pd-qty" class="form-label">Số lượng</label>
                    <input id="pd-qty" type="number" name="quantity" value="1" min="1" class="form-control">
                </div>
                <button type="submit" id="pd-add-btn" class="btn btn-primary" style="flex:1;min-width:190px;padding:12px 20px;">
                    Thêm vào giỏ hàng
                </button>
            </form>

            <form action="/wishlist/toggle" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                <button type="submit" class="btn btn-outline btn-sm">
                    <?= $inWishlist ? 'Đã lưu trong Yêu thích (Bỏ lưu)' : 'Lưu vào Yêu thích' ?>
                </button>
            </form>

            <div class="card" style="background:var(--bg-stone);font-size:0.84rem;color:var(--text-secondary);">
                Giá đã bao gồm VAT theo chính sách hiện hành. Tồn kho được giữ chỗ an toàn ngay khi bạn nhấn Đặt hàng.
            </div>
        </div>
    </div>

    <script type="application/json" id="product-variants-json"><?= json_encode($product['variants'], JSON_UNESCAPED_UNICODE) ?></script>

    <!-- Verified Reviews -->
    <section class="section" style="border-top:1px solid var(--border);">
        <div class="grid-2" style="gap:28px;">
            <div>
                <h2 class="section-title" style="font-size:1.3rem;margin-bottom:16px;">Đánh giá từ khách hàng đã mua (<?= count($reviews) ?>)</h2>
                <?php if (empty($reviews)): ?>
                    <p style="color:var(--text-secondary);">Chưa có đánh giá nào cho sản phẩm này.</p>
                <?php else: ?>
                    <div style="display:flex;flex-direction:column;gap:12px;">
                        <?php foreach ($reviews as $rev): ?>
                            <div class="card">
                                <div style="display:flex;justify-content:space-between;margin-bottom:6px;">
                                    <strong><?= e($rev['author_name']) ?></strong>
                                    <span style="color:#D97706;font-weight:700;"><?= (int) $rev['rating'] ?>/5 ★</span>
                                </div>
                                <div style="font-size:0.78rem;color:var(--text-muted);margin-bottom:8px;">
                                    Phân loại: Size <?= e($rev['size_name']) ?> / Màu <?= e($rev['color_name']) ?> &bull; <?= dt_vn($rev['created_at']) ?>
                                </div>
                                <p style="margin:0;font-size:0.92rem;"><?= nl2br(e($rev['content'])) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div>
                <h3 style="margin:0 0 12px;font-size:1.1rem;">Viết đánh giá của bạn</h3>
                <?php if ($eligibleReviewItem): ?>
                    <form action="/account/reviews" method="post" class="card">
                        <?= csrf_field() ?>
                        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                        <input type="hidden" name="product_slug" value="<?= e($product['slug']) ?>">
                        <input type="hidden" name="order_item_id" value="<?= (int) $eligibleReviewItem['id'] ?>">
                        <p style="font-size:0.84rem;color:var(--success);margin-top:0;">
                            Xác nhận đã mua trong đơn <strong><?= e($eligibleReviewItem['order_code']) ?></strong>
                        </p>
                        <div class="form-group">
                            <label for="rev-rating" class="form-label">Số sao</label>
                            <select id="rev-rating" name="rating" class="form-control">
                                <option value="5">5 sao — Rất hài lòng</option>
                                <option value="4">4 sao — Hài lòng</option>
                                <option value="3">3 sao — Bình thường</option>
                                <option value="2">2 sao — Chưa tốt</option>
                                <option value="1">1 sao — Không hài lòng</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="rev-content" class="form-label">Nhận xét chi tiết</label>
                            <textarea id="rev-content" name="content" rows="3" class="form-control" required placeholder="Chia sẻ cảm nhận về chất liệu, form dáng..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-dark">Gửi đánh giá</button>
                    </form>
                <?php else: ?>
                    <div class="card" style="background:var(--bg-stone);font-size:0.88rem;color:var(--text-secondary);">
                        Chỉ khách hàng có đơn hàng đã giao thành công cho sản phẩm này mới có thể gửi đánh giá xác thực.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>
