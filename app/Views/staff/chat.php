<div class="chat-split">
    <div class="card">
        <h2 style="margin:0 0 12px;font-size:1rem;">Danh sách hội thoại</h2>
        <div style="display:flex;flex-direction:column;gap:8px;">
            <?php foreach ($conversations as $c): ?>
                <a href="/staff/chat?c=<?= (int) $c['id'] ?>" style="padding:10px;border:1px solid var(--border);border-radius:var(--radius-sm);background:<?= ($activeConv && (int) $activeConv['id'] === (int) $c['id']) ? 'var(--bg-stone)' : '#fff' ?>;">
                    <div style="display:flex;justify-content:space-between;align-items:center;">
                        <strong style="font-size:0.88rem;"><?= e($c['customer_name']) ?></strong>
                        <?php if ((int) $c['unread_count'] > 0): ?><span class="badge-count"><?= (int) $c['unread_count'] ?></span><?php endif; ?>
                    </div>
                    <div style="font-size:0.8rem;font-weight:500;"><?= e($c['subject']) ?></div>
                    <div style="font-size:0.76rem;color:var(--text-muted);"><?= e(mb_strimwidth((string) ($c['last_message'] ?? ''), 0, 44, '...')) ?></div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card">
        <?php if ($activeConv): ?>
            <div style="border-bottom:1px solid var(--border);padding-bottom:10px;margin-bottom:14px;">
                <h2 style="margin:0;font-size:1.1rem;"><?= e($activeConv['customer_name']) ?> — <?= e($activeConv['subject']) ?></h2>
                <span style="font-size:0.78rem;color:var(--text-muted);">Nhân viên phụ trách: <?= e($activeConv['staff_name'] ?: 'Chưa phân công') ?></span>
            </div>
            <div style="display:flex;flex-direction:column;gap:10px;max-height:420px;overflow-y:auto;padding-bottom:12px;">
                <?php foreach ($messages as $m):
                    $isStaff = in_array($m['sender_role'], ['admin', 'cashier'], true); ?>
                    <div style="align-self:<?= $isStaff ? 'flex-end' : 'flex-start' ?>;max-width:78%;padding:10px 14px;border-radius:10px;background:<?= $isStaff ? '#1E3A8A' : 'var(--bg-stone)' ?>;color:<?= $isStaff ? '#fff' : 'var(--text-primary)' ?>;">
                        <div style="font-size:0.72rem;opacity:0.78;margin-bottom:3px;"><?= e($m['sender_name']) ?> &bull; <?= dt_vn($m['created_at']) ?></div>
                        <div style="font-size:0.9rem;"><?= nl2br(e($m['content'])) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
            <form action="/staff/chat/reply" method="post" style="display:flex;gap:8px;margin-top:14px;padding-top:14px;border-top:1px solid var(--border);">
                <?= csrf_field() ?>
                <input type="hidden" name="conversation_id" value="<?= (int) $activeConv['id'] ?>">
                <input type="text" name="content" class="form-control" placeholder="Trả lời khách hàng..." required>
                <button type="submit" class="btn btn-primary">Gửi phản hồi</button>
            </form>
        <?php else: ?>
            <p style="margin:0;color:var(--text-secondary);">Chọn một hội thoại bên trái để bắt đầu hỗ trợ.</p>
        <?php endif; ?>
    </div>
</div>
