<div style="display:flex;flex-direction:column;gap:16px;">
    <?php if (empty($returns)): ?>
        <div class="card"><p style="margin:0;color:var(--text-secondary);">Chưa có yêu cầu đổi trả nào.</p></div>
    <?php else: ?>
        <?php foreach ($returns as $r):
            $detail = (new \App\Repositories\ReturnRepository())->findById((int) $r['id']); ?>
            <div class="card">
                <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:10px;">
                    <div>
                        <strong><?= e($r['request_code']) ?></strong> &bull; Đơn <strong><?= e($r['order_code']) ?></strong> &bull; Khách <?= e($r['customer_name']) ?>
                    </div>
                    <span class="status-badge badge-indigo"><?= e($r['status']) ?></span>
                </div>
                <p style="margin:0 0 12px;font-size:0.88rem;color:var(--text-secondary);">Lý do: <?= e($r['reason']) ?></p>

                <?php if ($detail && in_array($r['status'], ['pending', 'received', 'inspecting'], true)): ?>
                    <form action="/staff/returns/<?= (int) $r['id'] ?>/inspect" method="post" style="background:var(--bg-stone);padding:14px;border-radius:8px;">
                        <?= csrf_field() ?>
                        <strong style="display:block;font-size:0.86rem;margin-bottom:8px;">Kiểm tra tình trạng hàng hoàn (Tiếp nhận)</strong>
                        <?php foreach ($detail['items'] as $it): ?>
                            <div class="grid-3" style="margin-bottom:8px;align-items:center;">
                                <span style="font-size:0.84rem;"><?= e($it['product_name']) ?> (SL: <?= (int) $it['quantity'] ?>)</span>
                                <input type="text" name="condition[<?= (int) $it['id'] ?>]" class="form-control" value="<?= e($it['condition'] ?? 'còn nguyên tem mác') ?>" placeholder="Tình trạng thực tế">
                                <select name="resolution[<?= (int) $it['id'] ?>]" class="form-control">
                                    <option value="restock" <?= $it['resolution'] === 'restock' ? 'selected' : '' ?>>Đề xuất nhập lại kho</option>
                                    <option value="damaged" <?= $it['resolution'] === 'damaged' ? 'selected' : '' ?>>Hàng lỗi / hư hỏng</option>
                                </select>
                            </div>
                        <?php endforeach; ?>
                        <div style="display:flex;gap:10px;margin-top:10px;">
                            <input type="text" name="staff_note" class="form-control" placeholder="Ghi chú kiểm tra chuyển Admin duyệt..." value="<?= e($detail['staff_note'] ?? '') ?>">
                            <button type="submit" class="btn btn-dark btn-sm" style="white-space:nowrap;">Lưu kiểm tra</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
