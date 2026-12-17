<h1 style="margin:0 0 6px;font-family:var(--font-display);font-size:1.5rem;">Quên mật khẩu</h1>
<p style="margin:0 0 20px;color:var(--text-secondary);font-size:0.9rem;">Nhập email đăng ký của bạn để nhận liên kết đặt lại mật khẩu.</p>

<form action="/forgot-password" method="post">
    <?= csrf_field() ?>
    <div class="form-group">
        <label for="fp-email" class="form-label">Email tài khoản</label>
        <input id="fp-email" type="email" name="email" class="form-control" required placeholder="email@example.com">
    </div>
    <button type="submit" class="btn btn-dark" style="width:100%;padding:11px;">Gửi yêu cầu đặt lại</button>
</form>

<p style="margin:18px 0 0;font-size:0.86rem;text-align:center;">
    <a href="/login" style="color:var(--text-secondary);">&larr; Quay lại đăng nhập</a>
</p>
