<div class="container" style="padding:64px 20px;max-width:620px;text-align:center;">
    <div class="card" style="padding:40px 28px;">
        <div style="font-family:var(--font-display);font-size:3rem;font-weight:700;color:var(--accent);line-height:1;">
            <?= e($status ?? 404) ?>
        </div>
        <h1 style="margin:12px 0 8px;font-size:1.4rem;">Không thể hoàn tất yêu cầu</h1>
        <p style="color:var(--text-secondary);margin:0 0 24px;"><?= e($message ?? 'Đã xảy ra lỗi.') ?></p>
        <a href="/" class="btn btn-dark">Quay về trang chủ</a>
    </div>
</div>
