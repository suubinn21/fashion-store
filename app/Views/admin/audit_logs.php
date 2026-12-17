<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Thời gian</th>
                <th>Người thực hiện</th>
                <th>Hành động</th>
                <th>Đối tượng</th>
                <th>Chi tiết thay đổi</th>
                <th>IP</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($logs as $log): ?>
                <tr>
                    <td style="white-space:nowrap;"><?= dt_vn($log['created_at']) ?></td>
                    <td><?= e($log['actor_name'] ?: 'Hệ thống / Khách') ?></td>
                    <td><span class="status-badge badge-<?= str_starts_with($log['action'], 'security.') ? 'red' : 'slate' ?>"><?= e($log['action']) ?></span></td>
                    <td><?= e($log['entity_type']) ?> <?= $log['entity_id'] ? '#' . (int) $log['entity_id'] : '' ?></td>
                    <td style="font-size:0.78rem;max-width:340px;word-break:break-word;">
                        <?php if ($log['before_data']): ?><div><strong>Trước:</strong> <code><?= e($log['before_data']) ?></code></div><?php endif; ?>
                        <?php if ($log['after_data']): ?><div><strong>Sau:</strong> <code><?= e($log['after_data']) ?></code></div><?php endif; ?>
                    </td>
                    <td><code><?= e($log['ip_address'] ?? '') ?></code></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
