<h1 style="margin:0 0 6px;font-family:var(--font-display);font-size:1.5rem;">Đăng nhập</h1>
<p style="margin:0 0 20px;color:var(--text-secondary);font-size:0.9rem;">Truy cập tài khoản mua sắm, nhân viên hoặc quản trị viên.</p>

<form action="/login" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="redirect" value="<?= e($redirect ?? '') ?>">
    <div class="form-group">
        <label for="login-id" class="form-label">Email hoặc Số điện thoại</label>
        <input id="login-id" type="text" name="identifier" class="form-control" required autofocus placeholder="name@example.com">
    </div>
    <div class="form-group">
        <label for="login-pw" class="form-label">Mật khẩu</label>
        <input id="login-pw" type="password" name="password" class="form-control" required placeholder="••••••••">
    </div>
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;font-size:0.84rem;">
        <a href="/forgot-password" style="color:var(--cobalt);font-weight:500;">Quên mật khẩu?</a>
        <a href="/register" style="color:var(--accent);font-weight:600;">Tạo tài khoản mới</a>
    </div>
    <button type="submit" class="btn btn-dark" style="width:100%;padding:11px;">Đăng nhập</button>
</form>

<div style="margin-top:20px;padding-top:16px;border-top:1px solid var(--border);font-size:0.78rem;color:var(--text-muted);">
    <strong>Tài khoản mẫu (Demo):</strong><br>
    Khách hàng: <code>minh.nguyen@example.com</code> / <code>Customer@123</code><br>
    Nhân viên: <code>staff@fashionstore.vn</code> / <code>Staff@123456</code><br>
    Quản trị: <code>admin@fashionstore.vn</code> / <code>Admin@123456</code>
</div>
