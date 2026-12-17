<div class="card" style="max-width:740px;">
    <h2 style="margin:0 0 8px;font-size:1.15rem;">Cấu hình vận hành cửa hàng</h2>
    <p style="margin:0 0 18px;font-size:0.86rem;color:var(--text-secondary);">
        Chỉ lưu các tham số nghiệp vụ công khai. Khóa bí mật cổng thanh toán và webhook được quản lý tách biệt trong biến môi trường (.env).
    </p>

    <form action="/admin/settings" method="post">
        <?= csrf_field() ?>
        <?php foreach ($settings as $s): ?>
            <div class="form-group">
                <label class="form-label"><?= e($s['description'] ?: $s['setting_key']) ?> (<code><?= e($s['setting_key']) ?></code>)</label>
                <input type="text" name="<?= e($s['setting_key']) ?>" value="<?= e($s['setting_value']) ?>" class="form-control">
            </div>
        <?php endforeach; ?>
        <button type="submit" class="btn btn-primary">Lưu cấu hình</button>
    </form>
</div>
