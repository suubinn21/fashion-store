<div class="container">
    <div class="account-layout">
        <?= \App\Core\View::partial('partials/account_nav') ?>
        <div class="chat-split">
            <div class="card">
                <h2 style="margin:0 0 12px;font-size:1rem;">Hội thoại hỗ trợ</h2>
                <div style="display:flex;flex-direction:column;gap:8px;margin-bottom:16px;">
                    <?php foreach ($conversations as $c): ?>
                        <a href="/account/chat?c=<?= (int) $c['id'] ?>" style="padding:10px;border:1px solid var(--border);border-radius:var(--radius-sm);background:<?= ($activeConv && (int) $activeConv['id'] === (int) $c['id']) ? 'var(--bg-stone)' : '#fff' ?>;">
                            <strong style="display:block;font-size:0.86rem;"><?= e($c['subject'] ?: 'Tư vấn') ?></strong>
                            <span style="font-size:0.78rem;color:var(--text-muted);"><?= e(mb_strimwidth((string) ($c['last_message'] ?? ''), 0, 42, '...')) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
                <form action="/account/chat" method="post" style="border-top:1px solid var(--border);padding-top:12px;">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label class="form-label">Tạo hội thoại mới</label>
                        <input type="text" name="subject" class="form-control" placeholder="Chủ đề cần hỗ trợ" required>
                    </div>
                    <div class="form-group">
                        <textarea name="content" rows="2" class="form-control" placeholder="Nội dung câu hỏi..." required></textarea>
                    </div>
                    <button type="submit" class="btn btn-dark btn-sm" style="width:100%;">Gửi yêu cầu mới</button>
                </form>
            </div>

            <div class="card">
                <?php if ($activeConv): ?>
                    <h2 style="margin:0 0 14px;font-size:1.1rem;"><?= e($activeConv['subject']) ?></h2>
                    <div style="display:flex;flex-direction:column;gap:10px;max-height:420px;overflow-y:auto;padding-bottom:12px;">
                        <?php foreach ($messages as $m):
                            $isMine = (int) $m['sender_id'] === auth_user()['id']; ?>
                            <div style="align-self:<?= $isMine ? 'flex-end' : 'flex-start' ?>;max-width:78%;padding:10px 14px;border-radius:10px;background:<?= $isMine ? 'var(--bg-ink)' : 'var(--bg-stone)' ?>;color:<?= $isMine ? '#fff' : 'var(--text-primary)' ?>;">
                                <div style="font-size:0.72rem;opacity:0.75;margin-bottom:3px;"><?= e($m['sender_name']) ?> &bull; <?= dt_vn($m['created_at']) ?></div>
                                <div style="font-size:0.9rem;"><?= nl2br(e($m['content'])) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <form action="/account/chat" method="post" style="display:flex;gap:8px;margin-top:14px;padding-top:14px;border-top:1px solid var(--border);">
                        <?= csrf_field() ?>
                        <input type="hidden" name="conversation_id" value="<?= (int) $activeConv['id'] ?>">
                        <input type="text" name="content" class="form-control" placeholder="Nhập tin nhắn..." required>
                        <button type="submit" class="btn btn-primary">Gửi</button>
                    </form>
                <?php else: ?>
                    <p style="margin:0;color:var(--text-secondary);">Chọn một hội thoại bên trái hoặc tạo yêu cầu hỗ trợ mới.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
