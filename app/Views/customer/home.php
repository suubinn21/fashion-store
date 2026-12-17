<section class="hero-section">
    <div class="container">
        <div class="hero-grid">
            <div class="hero-copy">
                <span class="hero-kicker">BST THU ĐÔNG / YOUTH STREETWEAR</span>
                <h1 class="hero-title">Phom Dáng Boxy.<br>Chất Liệu Bền Bỉ.</h1>
                <p class="hero-desc">
                    Thiết kế trẻ trung, tối giản dành cho nhịp sống đô thị. Cotton 280GSM, Denim wash bụi và Cargo parachute sẵn sàng giao nhanh toàn quốc.
                </p>
                <div class="hero-actions">
                    <a href="/products" class="btn btn-primary">Khám phá BST mới</a>
                    <a href="/products?gender=unisex" class="btn btn-outline">Đồ Unisex nổi bật</a>
                </div>
                <div style="display:flex;gap:24px;flex-wrap:wrap;padding-top:12px;border-top:1px solid var(--border-strong);font-size:0.84rem;color:var(--text-secondary);">
                    <span><strong>Giữ kho 15 phút</strong> khi thanh toán online</span>
                    <span><strong>Đổi trả 7 ngày</strong> minh bạch</span>
                </div>
            </div>
            <div class="hero-media">
                <img src="<?= asset('images/hero_streetwear.jpg') ?>" alt="Fashion Store Youth Streetwear Campaign">
            </div>
        </div>
    </div>
</section>

<section class="section" style="padding-top:8px;">
    <div class="container">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:14px;">
            <a href="/products?gender=male" class="card" style="display:flex;justify-content:space-between;align-items:center;font-weight:600;">
                <span>Thời trang Nam</span>
                <span aria-hidden="true">&rarr;</span>
            </a>
            <a href="/products?gender=female" class="card" style="display:flex;justify-content:space-between;align-items:center;font-weight:600;">
                <span>Thời trang Nữ</span>
                <span aria-hidden="true">&rarr;</span>
            </a>
            <a href="/products?category=ao" class="card" style="display:flex;justify-content:space-between;align-items:center;font-weight:600;">
                <span>Áo Thun &amp; Khoác</span>
                <span aria-hidden="true">&rarr;</span>
            </a>
            <a href="/products?category=quan-vay" class="card" style="display:flex;justify-content:space-between;align-items:center;font-weight:600;">
                <span>Quần &amp; Chân Váy</span>
                <span aria-hidden="true">&rarr;</span>
            </a>
            <a href="/products?category=phu-kien" class="card" style="display:flex;justify-content:space-between;align-items:center;font-weight:600;">
                <span>Phụ Kiện</span>
                <span aria-hidden="true">&rarr;</span>
            </a>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h2 class="section-title">Sản Phẩm Mới Nhất</h2>
                <p class="section-sub">Cập nhật tồn kho thời gian thực theo từng size &amp; màu sắc</p>
            </div>
            <a href="/products" class="btn btn-outline btn-sm">Xem tất cả &rarr;</a>
        </div>
        <div class="product-grid">
            <?php foreach ($featured as $product): ?>
                <?= \App\Core\View::partial('partials/product_card', ['product' => $product]) ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="card" style="background:var(--bg-stone);padding:32px;display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:24px;">
            <div>
                <strong style="display:block;font-size:1rem;margin-bottom:6px;">Thanh toán linh hoạt</strong>
                <p style="margin:0;font-size:0.88rem;color:var(--text-secondary);">Hỗ trợ COD kiểm hàng, VNPay, Ví MoMo và chuyển khoản VietQR tự động đối soát.</p>
            </div>
            <div>
                <strong style="display:block;font-size:1rem;margin-bottom:6px;">Tồn kho chính xác</strong>
                <p style="margin:0;font-size:0.88rem;color:var(--text-secondary);">Giữ chỗ tự động ngay khi tạo đơn, tránh hết hàng đột ngột trong lúc thanh toán.</p>
            </div>
            <div>
                <strong style="display:block;font-size:1rem;margin-bottom:6px;">Tích điểm thành viên</strong>
                <p style="margin:0;font-size:0.88rem;color:var(--text-secondary);">Tích lũy điểm cho mọi đơn hàng hoàn tất và quy đổi trực tiếp ở bước checkout.</p>
            </div>
        </div>
    </div>
</section>
