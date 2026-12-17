<div class="split-layout">
    <div class="card">
        <h2 style="margin:0 0 12px;font-size:1.1rem;">Danh sách chính sách thuế VAT</h2>
        <p style="font-size:0.84rem;color:var(--text-secondary);margin-top:0;">
            Thay đổi thuế suất chỉ áp dụng cho đơn hàng mới; mọi đơn hàng cũ giữ nguyên bản chụp thuế tại thời điểm đặt hàng (BR-013).
        </p>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tên chính sách</th>
                        <th>Thuế suất (%)</th>
                        <th>Hình thức</th>
                        <th>Hiệu lực từ</th>
                        <th>Trạng thái</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($taxes as $t): ?>
                        <tr>
                            <td><strong><?= e($t['name']) ?></strong></td>
                            <td><?= (float) $t['rate'] ?>%</td>
                            <td><?= $t['is_inclusive'] ? 'Giá đã gồm VAT' : 'Giá chưa gồm VAT' ?></td>
                            <td><?= dt_vn($t['effective_from']) ?></td>
                            <td><span class="status-badge badge-<?= $t['is_active'] ? 'green' : 'slate' ?>"><?= $t['is_active'] ? 'Đang áp dụng' : 'Lưu trữ' ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <form action="/admin/taxes" method="post" class="card">
        <?= csrf_field() ?>
        <h2 style="margin:0 0 12px;font-size:1.05rem;">Cập nhật thuế suất VAT mới</h2>
        <div class="form-group">
            <label class="form-label">Tên chính sách thuế</label>
            <input type="text" name="name" class="form-control" required placeholder="VAT 8% (Ưu đãi)">
        </div>
        <div class="form-group">
            <label class="form-label">Thuế suất (%)</label>
            <input type="number" step="0.01" name="rate" class="form-control" required value="8.00" min="0" max="100">
        </div>
        <label style="display:flex;align-items:center;gap:8px;margin-bottom:14px;font-size:0.88rem;">
            <input type="checkbox" name="is_inclusive" value="1" checked> Giá niêm yết đã bao gồm VAT
        </label>
        <button type="submit" class="btn btn-dark btn-sm">Kích hoạt thuế suất mới</button>
    </form>
</div>
