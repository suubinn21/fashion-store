<?php
$p = parse_url($_SERVER['REQUEST_URI'] ?? '/account', PHP_URL_PATH) ?: '/account';
$items = [
    ['/account', 'Tổng quan tài khoản'],
    ['/account/orders', 'Đơn hàng của tôi'],
    ['/account/returns', 'Đổi trả & Hoàn tiền'],
    ['/account/wishlist', 'Sản phẩm yêu thích'],
    ['/account/addresses', 'Sổ địa chỉ giao hàng'],
    ['/account/loyalty', 'Điểm thành viên'],
    ['/account/chat', 'Chat hỗ trợ trực tuyến'],
];
?>
<aside class="card" style="height:fit-content;">
    <nav class="account-nav" aria-label="Menu tài khoản">
        <?php foreach ($items as [$href, $label]): ?>
            <a href="<?= $href ?>" class="<?= ($p === $href || ($href !== '/account' && str_starts_with($p, $href))) ? 'active' : '' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
        <form action="/logout" method="post" style="margin-top:10px;">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline btn-sm" style="width:100%;color:var(--danger);border-color:#FECACA;">Đăng xuất</button>
        </form>
    </nav>
</aside>
