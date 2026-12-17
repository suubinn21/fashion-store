<?php

use App\Core\Auth;

$user = Auth::user();
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/staff', PHP_URL_PATH) ?: '/staff';
$nav = [
    ['/staff', 'Bàn làm việc'],
    ['/staff/orders', 'Đơn hàng'],
    ['/staff/customers', 'Khách hàng'],
    ['/staff/inventory', 'Tồn kho'],
    ['/staff/returns', 'Tiếp nhận đổi trả'],
    ['/staff/chat', 'Chat hỗ trợ'],
];
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($pageTitle ?? 'Staff Portal — Fashion Store') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/tokens.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>
<div class="ops-shell">
    <aside id="ops-sidebar" class="ops-sidebar" style="background:#172554;">
        <div class="ops-brand">
            <strong>FASHION STORE</strong>
            <span>Cổng Nhân viên / Cashier</span>
        </div>
        <?php foreach ($nav as [$href, $label]): ?>
            <a href="<?= $href ?>" class="ops-nav-link <?= $path === $href ? 'active' : '' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
        <div style="margin-top:auto;padding-top:16px;border-top:1px solid rgba(255,255,255,0.12);display:flex;flex-direction:column;gap:6px;">
            <?php if (Auth::isAdmin()): ?>
                <a href="/admin" class="ops-nav-link">Về trang Admin</a>
            <?php endif; ?>
            <a href="/" class="ops-nav-link">Xem cửa hàng</a>
            <form action="/logout" method="post" style="margin:0;">
                <?= csrf_field() ?>
                <button type="submit" class="ops-nav-link" style="width:100%;border:0;background:transparent;text-align:left;color:#FCA5A5;">Đăng xuất</button>
            </form>
        </div>
    </aside>

    <div class="ops-main">
        <header class="ops-topbar">
            <div style="display:flex;align-items:center;gap:12px;">
                <button type="button" id="ops-sidebar-toggle" class="mobile-menu-btn" aria-label="Menu nhân viên">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                </button>
                <strong style="font-size:1rem;"><?= e($pageTitle ?? 'Staff Portal') ?></strong>
            </div>
            <div style="display:flex;align-items:center;gap:10px;font-size:0.86rem;">
                <span><?= e($user['full_name'] ?? '') ?></span>
                <span class="status-badge badge-blue"><?= e($user['role_display_name'] ?? 'Staff') ?></span>
            </div>
        </header>
        <div class="ops-content">
            <?= \App\Core\View::partial('partials/flash') ?>
            <?= $content ?>
        </div>
    </div>
</div>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
