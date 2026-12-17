<form action="/staff/customers" method="get" style="display:flex;gap:8px;margin-bottom:16px;">
    <input type="text" name="q" value="<?= e($q ?? '') ?>" class="form-control" placeholder="Tìm tên, email hoặc số điện thoại khách..." style="max-width:320px;">
    <button type="submit" class="btn btn-dark btn-sm">Tra cứu</button>
</form>

<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Họ tên</th>
                <th>Email</th>
                <th>Số điện thoại</th>
                <th>Trạng thái</th>
                <th>Ngày tham gia</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($customers as $c): ?>
                <tr>
                    <td>#<?= (int) $c['id'] ?></td>
                    <td><strong><?= e($c['full_name']) ?></strong></td>
                    <td><?= e($c['email'] ?? '—') ?></td>
                    <td><?= e($c['phone'] ?? '—') ?></td>
                    <td><span class="status-badge badge-<?= $c['status'] === 'active' ? 'green' : 'red' ?>"><?= e($c['status']) ?></span></td>
                    <td><?= dt_vn($c['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
