<div class="split-layout">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Mã</th>
                    <th>Loại / Giá trị</th>
                    <th>Đơn tối thiểu</th>
                    <th>Hiệu lực</th>
                    <th>Đã dùng</th>
                    <th>Trạng thái</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($coupons as $c): ?>
                    <tr>
                        <td><strong><?= e($c['code']) ?></strong><div style="font-size:0.76rem;color:var(--text-muted);"><?= e($c['name']) ?></div></td>
                        <td>
                            <?= e($c['discount_type']) ?>:
                            <strong><?= $c['discount_type'] === 'percentage' ? (float) $c['discount_value'] . '%' : vnd($c['discount_value']) ?></strong>
                        </td>
                        <td><?= vnd($c['min_order_value']) ?></td>
                        <td style="font-size:0.78rem;"><?= dt_vn($c['start_at'], 'd/m/Y') ?> &rarr; <?= dt_vn($c['end_at'], 'd/m/Y') ?></td>
                        <td><?= (int) $c['used_count'] ?><?= $c['usage_limit'] ? ' / ' . (int) $c['usage_limit'] : '' ?></td>
                        <td><span class="status-badge badge-<?= $c['status'] ? 'green' : 'slate' ?>"><?= $c['status'] ? 'Hoạt động' : 'Tắt' ?></span></td>
                        <td>
                            <form action="/admin/coupons/<?= (int) $c['id'] ?>/toggle" method="post">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-outline btn-sm">Bật/Tắt</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <form action="/admin/coupons" method="post" class="card">
        <?= csrf_field() ?>
        <h2 style="margin:0 0 12px;font-size:1.05rem;">Tạo mã giảm giá mới</h2>
        <div class="grid-2">
            <div class="form-group"><label class="form-label">Mã code</label><input type="text" name="code" class="form-control" required placeholder="SALE20"></div>
            <div class="form-group"><label class="form-label">Loại giảm</label>
                <select name="discount_type" class="form-control">
                    <option value="percentage">Phần trăm (%)</option>
                    <option value="fixed">Số tiền cố định</option>
                    <option value="free_shipping">Miễn phí vận chuyển</option>
                </select>
            </div>
        </div>
        <div class="form-group"><label class="form-label">Tên chương trình</label><input type="text" name="name" class="form-control" required></div>
        <div class="grid-3">
            <div class="form-group"><label class="form-label">Giá trị</label><input type="number" name="discount_value" class="form-control" value="10" required></div>
            <div class="form-group"><label class="form-label">Giảm tối đa</label><input type="number" name="max_discount" class="form-control" value="50000"></div>
            <div class="form-group"><label class="form-label">Đơn tối thiểu</label><input type="number" name="min_order_value" class="form-control" value="200000"></div>
        </div>
        <div class="grid-2">
            <div class="form-group"><label class="form-label">Bắt đầu (UTC)</label><input type="text" name="start_at" class="form-control" value="<?= gmdate('Y-m-d 00:00:00') ?>"></div>
            <div class="form-group"><label class="form-label">Kết thúc (UTC)</label><input type="text" name="end_at" class="form-control" value="<?= gmdate('Y-m-d 23:59:59', strtotime('+90 days')) ?>"></div>
        </div>
        <button type="submit" class="btn btn-dark btn-sm">Tạo mã giảm giá</button>
    </form>
</div>
