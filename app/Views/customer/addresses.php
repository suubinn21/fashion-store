<div class="container">
    <div class="account-layout">
        <?= \App\Core\View::partial('partials/account_nav') ?>
        <div style="display:flex;flex-direction:column;gap:20px;">
            <h1 class="section-title" style="margin:0;">Sổ Địa Chỉ Giao Hàng</h1>

            <div class="grid-2">
                <?php foreach ($addresses as $addr): ?>
                    <div class="card" style="display:flex;flex-direction:column;justify-content:space-between;gap:10px;">
                        <div>
                            <div style="display:flex;justify-content:space-between;align-items:center;">
                                <strong><?= e($addr['recipient_name']) ?></strong>
                                <?php if ($addr['is_default']): ?><span class="status-badge badge-green">Mặc định</span><?php endif; ?>
                            </div>
                            <div style="font-size:0.88rem;color:var(--text-secondary);margin-top:4px;"><?= e($addr['phone']) ?></div>
                            <div style="font-size:0.88rem;margin-top:6px;">
                                <?= e($addr['address_detail']) ?>, <?= e($addr['ward_name']) ?>, <?= e($addr['district_name']) ?>, <?= e($addr['province_name']) ?>
                            </div>
                        </div>
                        <form action="/account/addresses/<?= (int) $addr['id'] ?>/delete" method="post">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline btn-sm" style="color:var(--danger);">Xóa địa chỉ</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>

            <form action="/account/addresses" method="post" class="card">
                <?= csrf_field() ?>
                <h2 style="margin:0 0 14px;font-size:1.08rem;">Thêm địa chỉ mới</h2>
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Người nhận</label>
                        <input type="text" name="recipient_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Số điện thoại</label>
                        <input type="text" name="phone" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tỉnh / Thành phố</label>
                        <input type="text" name="province_name" class="form-control" required placeholder="TP. Hồ Chí Minh">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Quận / Huyện</label>
                        <input type="text" name="district_name" class="form-control" placeholder="Quận 1">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Phường / Xã</label>
                        <input type="text" name="ward_name" class="form-control" required placeholder="Phường Bến Nghé">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Địa chỉ cụ thể</label>
                        <input type="text" name="address_detail" class="form-control" required placeholder="Số nhà, tên đường">
                    </div>
                </div>
                <label style="display:flex;align-items:center;gap:8px;margin-bottom:14px;font-size:0.88rem;">
                    <input type="checkbox" name="is_default" value="1" checked> Đặt làm địa chỉ mặc định
                </label>
                <button type="submit" class="btn btn-dark">Lưu địa chỉ</button>
            </form>
        </div>
    </div>
</div>
