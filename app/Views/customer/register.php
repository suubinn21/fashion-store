<h1 style="margin:0 0 6px;font-family:var(--font-display);font-size:1.5rem;">Đăng ký tài khoản</h1>
<p style="margin:0 0 20px;color:var(--text-secondary);font-size:0.9rem;">Tạo tài khoản thành viên miễn phí và nhận ưu đãi tích điểm.</p>

<form action="/register" method="post">
    <?= csrf_field() ?>
    <div class="form-group">
        <label for="reg-name" class="form-label">Họ và tên</label>
        <input id="reg-name" type="text" name="full_name" class="form-control" required placeholder="Nguyễn Văn A">
    </div>
    <div class="form-group">
        <label for="reg-email" class="form-label">Email</label>
        <input id="reg-email" type="email" name="email" class="form-control" required placeholder="email@example.com">
    </div>
    <div class="form-group">
        <label for="reg-phone" class="form-label">Số điện thoại</label>
        <input id="reg-phone" type="text" name="phone" class="form-control" placeholder="0901234567">
    </div>
    <div class="form-group">
        <label for="reg-pw" class="form-label">Mật khẩu (tối thiểu 6 ký tự)</label>
        <input id="reg-pw" type="password" name="password" class="form-control" required minlength="6">
    </div>
    <button type="submit" class="btn btn-primary" style="width:100%;padding:11px;">Đăng ký tài khoản</button>
</form>

<p style="margin:18px 0 0;font-size:0.86rem;text-align:center;color:var(--text-secondary);">
    Đã có tài khoản? <a href="/login" style="color:var(--accent);font-weight:600;">Đăng nhập ngay</a>
</p>
