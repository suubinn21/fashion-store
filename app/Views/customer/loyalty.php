<div class="container">
    <div class="account-layout">
        <?= \App\Core\View::partial('partials/account_nav') ?>
        <div style="display:flex;flex-direction:column;gap:20px;">
            <div class="card" style="background:var(--bg-ink);color:#fff;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;">
                <div>
                    <div style="font-size:0.78rem;text-transform:uppercase;letter-spacing:0.08em;color:#A1A1AA;">Chương trình thành viên</div>
                    <h1 style="margin:6px 0 4px;font-family:var(--font-display);font-size:2rem;color:#fff;"><?= (int) $account['points_balance'] ?> điểm</h1>
                    <span style="font-size:0.88rem;color:#D4D4D8;">1 điểm = 1.000₫ khi quy đổi thanh toán đơn hàng</span>
                </div>
                <div style="text-align:right;">
                    <div style="font-size:0.8rem;color:#A1A1AA;">Hạng hiện tại</div>
                    <div style="font-family:var(--font-display);font-size:1.4rem;font-weight:700;text-transform:uppercase;color:var(--accent);"><?= e($account['tier']) ?></div>
                </div>
            </div>

            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Thời gian</th>
                            <th>Loại giao dịch</th>
                            <th>Đơn hàng</th>
                            <th>Biến động điểm</th>
                            <th>Diễn giải</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $tx): ?>
                            <tr>
                                <td><?= dt_vn($tx['created_at']) ?></td>
                                <td><span class="status-badge badge-slate"><?= e($tx['transaction_type']) ?></span></td>
                                <td><?= e($tx['order_code'] ?? '—') ?></td>
                                <td style="font-family:var(--font-display);font-weight:700;color:<?= (int) $tx['points'] >= 0 ? 'var(--success)' : 'var(--danger)' ?>;">
                                    <?= (int) $tx['points'] >= 0 ? '+' . (int) $tx['points'] : (int) $tx['points'] ?>
                                </td>
                                <td><?= e($tx['description']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
