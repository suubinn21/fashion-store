<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($pageTitle ?? 'Tài khoản — Fashion Store') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/tokens.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body style="background:var(--bg-stone);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;">
<div style="width:100%;max-width:960px;background:var(--bg-surface);border:1px solid var(--border);border-radius:var(--radius-lg);overflow:hidden;display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));box-shadow:var(--shadow-md);">
    <div style="position:relative;min-height:320px;background:var(--bg-ink);">
        <img src="<?= asset('images/hero_streetwear.jpg') ?>" alt="Fashion Store Lookbook" style="width:100%;height:100%;object-fit:cover;opacity:0.86;">
        <div style="position:absolute;inset:0;background:linear-gradient(to top,rgba(17,17,17,0.82),transparent);display:flex;flex-direction:column;justify-content:flex-end;padding:28px;color:#fff;">
            <a href="/" style="font-family:var(--font-display);font-weight:700;font-size:1.25rem;letter-spacing:-0.02em;margin-bottom:6px;">FASHION STORE</a>
            <p style="margin:0;font-size:0.9rem;color:#E4E4E7;">Khám phá tủ đồ Youth Streetwear &amp; tích điểm thành viên cho mỗi đơn hàng.</p>
        </div>
    </div>
    <div style="padding:36px 32px;display:flex;flex-direction:column;justify-content:center;">
        <?= \App\Core\View::partial('partials/flash') ?>
        <?= $content ?>
    </div>
</div>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
