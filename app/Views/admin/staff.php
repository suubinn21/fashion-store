<div class="grid-2" style="gap:20px;align-items:start;margin-bottom:24px;">
    <div class="card">
        <h2 style="margin:0 0 14px;font-size:1.1rem;">Danh sách Nhân viên &amp; Quản trị viên</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Họ tên / Email</th>
                        <th>Vai trò</th>
                        <th>Trạng thái</th>
                        <th>Cập nhật</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($staffUsers as $su): ?>
                        <tr>
                            <td>
                                <strong><?= e($su['full_name']) ?></strong>
                                <div style="font-size:0.78rem;color:var(--text-muted);"><?= e($su['email']) ?></div>
                            </td>
                            <td colspan="3">
                                <form action="/admin/staff/users/<?= (int) $su['id'] ?>/role" method="post" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                                    <?= csrf_field() ?>
                                    <select name="role_id" class="form-control" style="width:160px;padding:6px 8px;">
                                        <?php foreach ($roles as $r): if (in_array($r['name'], ['admin', 'cashier'], true)): ?>
                                            <option value="<?= (int) $r['id'] ?>" <?= (int) $su['role_id'] === (int) $r['id'] ? 'selected' : '' ?>><?= e($r['display_name']) ?></option>
                                        <?php endif; endforeach; ?>
                                    </select>
                                    <select name="status" class="form-control" style="width:110px;padding:6px 8px;">
                                        <?php foreach (['active', 'inactive', 'locked'] as $st): ?>
                                            <option value="<?= $st ?>" <?= $su['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-outline btn-sm">Lưu</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <form action="/admin/staff" method="post" class="card">
        <?= csrf_field() ?>
        <h2 style="margin:0 0 12px;font-size:1.05rem;">Thêm tài khoản nhân viên</h2>
        <div class="form-group"><label class="form-label">Họ và tên</label><input type="text" name="full_name" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Số điện thoại</label><input type="text" name="phone" class="form-control"></div>
        <div class="grid-2">
            <div class="form-group"><label class="form-label">Vai trò</label>
                <select name="role_id" class="form-control">
                    <?php foreach ($roles as $r): if (in_array($r['name'], ['cashier', 'admin'], true)): ?>
                        <option value="<?= (int) $r['id'] ?>"><?= e($r['display_name']) ?></option>
                    <?php endif; endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label class="form-label">Mật khẩu tạm</label><input type="password" name="password" class="form-control" required minlength="6"></div>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Tạo tài khoản nhân viên</button>
    </form>
</div>

<!-- RBAC Permission Matrix -->
<div class="card">
    <h2 style="margin:0 0 6px;font-size:1.15rem;">Ma trận phân quyền RBAC theo vai trò (Deny by Default)</h2>
    <p style="margin:0 0 16px;font-size:0.86rem;color:var(--text-secondary);">Mọi thay đổi quyền của Cashier/Staff hoặc Admin được kiểm tra tại backend và ghi vào nhật ký hoạt động.</p>

    <div class="grid-2" style="gap:20px;">
        <?php foreach ($roles as $role): if ($role['name'] === 'customer') continue;
            $assigned = $rolePerms[(int) $role['id']] ?? []; ?>
            <form action="/admin/staff/roles/<?= (int) $role['id'] ?>/permissions" method="post" class="card" style="background:var(--bg-stone);">
                <?= csrf_field() ?>
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                    <strong><?= e($role['display_name']) ?> (<?= e($role['name']) ?>)</strong>
                    <button type="submit" class="btn btn-dark btn-sm">Cập nhật quyền</button>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;font-size:0.82rem;">
                    <?php foreach ($permissions as $perm): ?>
                        <label style="display:flex;align-items:flex-start;gap:6px;cursor:pointer;">
                            <input type="checkbox" name="permissions[]" value="<?= e($perm['code']) ?>" <?= in_array($perm['code'], $assigned, true) ? 'checked' : '' ?>>
                            <span><code><?= e($perm['code']) ?></code><br><span style="color:var(--text-muted);"><?= e($perm['name']) ?></span></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </form>
        <?php endforeach; ?>
    </div>
</div>
