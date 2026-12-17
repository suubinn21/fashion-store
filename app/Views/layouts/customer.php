<?php

use App\Core\Auth;
use App\Repositories\CartRepository;

$user = Auth::user();
$cartCount = $user ? (new CartRepository())->countItems((int) $user['id']) : 0;
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($pageTitle ?? 'Fashion Store — Thời Trang Trẻ Hiện Đại') ?></title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="alternate icon" href="/favicon.ico">
    <meta name="description" content="Fashion Store — Cửa hàng thời trang nam, nữ và unisex phong cách trẻ trung, năng động.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/tokens.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>
<div class="top-strip">
    Miễn phí vận chuyển cho đơn từ 400.000₫ với mã <strong>FREESHIP</strong> &bull; Giảm 15% BST mới: <strong>YOUTH15</strong>
</div>

<header class="site-header">
    <div class="container header-inner">
        <div style="display:flex;align-items:center;gap:10px;">
            <button type="button" id="mobile-menu-toggle" class="mobile-menu-btn" aria-label="Mở menu">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            </button>
            <a href="/" class="brand-mark">
                <span class="brand-badge">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M20.38 3.46 16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23z"/></svg>
                </span>
                FASHION STORE
            </a>
        </div>

        <nav class="nav-links" aria-label="Điều hướng chính">
            <a href="/products">Tất cả</a>
            <a href="/products?gender=male">Nam</a>
            <a href="/products?gender=female">Nữ</a>
            <a href="/products?gender=unisex">Unisex</a>
            <a href="/products?category=phu-kien">Phụ kiện</a>
        </nav>

        <form action="/products" method="get" class="header-search">
            <input type="search" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Tìm áo boxy, cargo, denim...">
            <button type="submit" aria-label="Tìm kiếm">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            </button>
        </form>

        <div class="header-actions">
            <?php if ($user): ?>
                <?php if ($user['role_name'] === 'admin'): ?>
                    <a href="/admin" class="icon-btn">Quản trị</a>
                <?php elseif ($user['role_name'] === 'cashier'): ?>
                    <a href="/staff" class="icon-btn">Staff</a>
                <?php endif; ?>
                <a href="/account" class="icon-btn">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <span><?= e($user['full_name']) ?></span>
                </a>
                <a href="/cart" class="icon-btn cart-pill">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                    <span>Giỏ</span>
                    <span class="badge-count"><?= $cartCount ?></span>
                </a>
            <?php else: ?>
                <a href="/login" class="icon-btn">Đăng nhập</a>
                <a href="/register" class="btn btn-dark btn-sm">Đăng ký</a>
            <?php endif; ?>
        </div>
    </div>

    <div id="mobile-drawer" class="mobile-drawer">
        <form action="/products" method="get" style="margin-bottom:12px;">
            <input type="search" name="q" class="form-control" placeholder="Tìm sản phẩm...">
        </form>
        <div style="display:flex;flex-wrap:wrap;gap:12px;font-weight:500;">
            <a href="/products">Tất cả</a>
            <a href="/products?gender=male">Nam</a>
            <a href="/products?gender=female">Nữ</a>
            <a href="/products?gender=unisex">Unisex</a>
            <a href="/products?category=phu-kien">Phụ kiện</a>
            <?php if ($user): ?>
                <a href="/account/orders">Đơn hàng</a>
                <a href="/account/chat">Chat hỗ trợ</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<main>
    <div class="container flash-wrap">
        <?= \App\Core\View::partial('partials/flash') ?>
    </div>
    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <div class="brand-mark" style="color:#fff;margin-bottom:12px;">FASHION STORE</div>
                <p style="margin:0;font-size:0.88rem;color:#A1A1AA;max-width:34ch;">
                    Thời trang trẻ trung, năng động cho giới trẻ Việt. Đặt hàng trực tuyến, giao nhanh toàn quốc và hỗ trợ đổi trả trong 7 ngày.
                </p>
            </div>
            <div>
                <h4 class="footer-heading">Mua sắm</h4>
                <ul class="footer-links">
                    <li><a href="/products?gender=male">Thời trang Nam</a></li>
                    <li><a href="/products?gender=female">Thời trang Nữ</a></li>
                    <li><a href="/products?gender=unisex">Bộ sưu tập Unisex</a></li>
                    <li><a href="/products?category=phu-kien">Phụ kiện</a></li>
                </ul>
            </div>
            <div>
                <h4 class="footer-heading">Tài khoản &amp; Hỗ trợ</h4>
                <ul class="footer-links">
                    <li><a href="/account/orders">Theo dõi đơn hàng</a></li>
                    <li><a href="/account/returns">Chính sách đổi trả 7 ngày</a></li>
                    <li><a href="/account/loyalty">Chương trình điểm thành viên</a></li>
                    <li><a href="/account/chat">Chat tư vấn trực tuyến</a></li>
                </ul>
            </div>
            <div>
                <h4 class="footer-heading">Liên hệ cửa hàng</h4>
                <ul class="footer-links">
                    <li>128 Nguyễn Huệ, Quận 1, TP. Hồ Chí Minh</li>
                    <li>Hotline: 1900 6868 (8:30 – 21:30)</li>
                    <li>Email: hello@fashionstore.vn</li>
                </ul>
            </div>
        </div>
        <div style="padding-top:20px;display:flex;justify-content:space-between;flex-wrap:wrap;gap:12px;font-size:0.8rem;color:#71717A;">
            <span>&copy; <?= date('Y') ?> Fashion Store. Bảo lưu mọi quyền.</span>
            <span>Hỗ trợ COD, VNPay, MoMo &amp; Chuyển khoản VietQR</span>
        </div>
    </div>
</footer>

<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
