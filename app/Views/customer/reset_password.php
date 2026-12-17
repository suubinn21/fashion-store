<h1 style="margin:0 0 6px;font-family:var(--font-display);font-size:1.5rem;">Đặt lại mật khẩu mới</h1>
<p style="margin:0 0 20px;color:var(--text-secondary);font-size:0.9rem;">Nhập mật khẩu mới cho tài khoản của bạn.</p>

<form action="/reset-password" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= e($token ?? '') ?>">
    <div class="form-group">
        <label for="rp-pw" class="form-label">Mật khẩu mới (tối thiểu 6 ký tự)</label>
        <input id="rp-pw" type="password" name="password" class="form-control" required minlength="6">
    </div>
    <button type="submit" class="btn btn-primary" style="width:100%;padding:11px;">Cập nhật mật khẩu</button>
</form>
