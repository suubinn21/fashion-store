<?php
[$osLabel, $osCls] = order_status_label($order['order_status']);
[$psLabel, $psCls] = payment_status_label($order['payment_status']);
$canCancel = in_array($order['order_status'], ['pending_payment', 'pending_confirmation', 'confirmed'], true);
$canReturn = in_array($order['order_status'], ['delivered', 'completed'], true);
$needPayOnline = ($order['payment_method'] !== 'cod' && $order['payment_status'] === 'pending' && $order['order_status'] === 'pending_payment');
?>
<div class="container">
    <div class="account-layout">
        <?= \App\Core\View::partial('partials/account_nav') ?>
        <div style="display:flex;flex-direction:column;gap:20px;">
            <div class="card">
                <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:12px;align-items:center;">
                    <div>
                        <h1 style="margin:0;font-family:var(--font-display);font-size:1.45rem;">Đơn hàng <?= e($order['order_code']) ?></h1>
                        <div style="font-size:0.84rem;color:var(--text-muted);margin-top:4px;">Ngày đặt: <?= dt_vn($order['created_at']) ?></div>
                    </div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <span class="status-badge badge-<?= $psCls ?>"><?= e($psLabel) ?></span>
                        <span class="status-badge badge-<?= $osCls ?>"><?= e($osLabel) ?></span>
                    </div>
                </div>

                <?php if ($needPayOnline && !empty($order['payment']['transaction_reference'])): ?>
                    <div style="margin-top:16px;padding:14px;background:var(--warning-bg);border-radius:var(--radius-sm);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
                        <span style="font-size:0.9rem;color:#92400E;">Đơn hàng đang chờ thanh toán qua <strong><?= e(strtoupper($order['payment_method'])) ?></strong>.</span>
                        <a href="/payment/sandbox/<?= e($order['payment']['transaction_reference']) ?>" class="btn btn-primary btn-sm">Thanh toán ngay</a>
                    </div>
                <?php endif; ?>

                <div style="margin-top:16px;display:flex;gap:10px;flex-wrap:wrap;">
                    <?php if ($canCancel): ?>
                        <form action="/account/orders/<?= e($order['order_code']) ?>/cancel" method="post" onsubmit="return confirm('Bạn chắc chắn muốn hủy đơn hàng này?');">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline btn-sm" style="color:var(--danger);border-color:#FECACA;">Hủy đơn hàng</button>
                        </form>
                    <?php endif; ?>
                    <button type="button" class="btn btn-outline btn-sm" onclick="window.print()">In hóa đơn</button>
                </div>
            </div>

            <div class="grid-2">
                <div class="card">
                    <h3 style="margin:0 0 10px;font-size:1rem;">Thông tin giao hàng</h3>
                    <div style="font-size:0.9rem;display:flex;flex-direction:column;gap:4px;">
                        <strong><?= e($order['recipient_name']) ?></strong>
                        <span>SĐT: <?= e($order['recipient_phone']) ?></span>
                        <span><?= e($order['shipping_address']) ?></span>
                        <?php if (!empty($order['shipment'])): ?>
                            <div style="margin-top:8px;padding-top:8px;border-top:1px solid var(--border);">
                                Vận đơn: <strong><?= e($order['shipment']['tracking_code']) ?></strong>
                                (<?= e($order['shipment']['provider_name_snapshot']) ?> — <?= e($order['shipment']['status']) ?>)
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card">
                    <h3 style="margin:0 0 10px;font-size:1rem;">Tổng hợp thanh toán &amp; VAT</h3>
                    <div style="font-size:0.88rem;display:flex;flex-direction:column;gap:6px;">
                        <div style="display:flex;justify-content:space-between;"><span>Tạm tính:</span><span><?= vnd($order['subtotal']) ?></span></div>
                        <div style="display:flex;justify-content:space-between;"><span>Giảm giá mã ưu đãi:</span><span>-<?= vnd($order['discount_amount']) ?></span></div>
                        <div style="display:flex;justify-content:space-between;"><span>Quy đổi điểm:</span><span>-<?= vnd($order['loyalty_discount_amount']) ?></span></div>
                        <div style="display:flex;justify-content:space-between;"><span>Phí vận chuyển:</span><span><?= vnd($order['shipping_fee']) ?></span></div>
                        <div style="display:flex;justify-content:space-between;color:var(--text-muted);"><span>Thuế VAT (snapshot):</span><span><?= vnd($order['tax_amount']) ?></span></div>
                        <div style="display:flex;justify-content:space-between;font-size:1.05rem;font-weight:700;padding-top:8px;border-top:1px solid var(--border);">
                            <span>Tổng cộng:</span><span style="color:var(--accent);"><?= vnd($order['total_amount']) ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Sản phẩm (Snapshot)</th>
                            <th>SKU / Phân loại</th>
                            <th>Đơn giá</th>
                            <th>SL</th>
                            <th>VAT Snapshot</th>
                            <th>Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($order['items'] as $oi):
                            $taxSnap = $oi['taxes'][0] ?? null; ?>
                            <tr>
                                <td><strong><?= e($oi['product_name']) ?></strong></td>
                                <td style="font-size:0.82rem;color:var(--text-secondary);">
                                    <?= e($oi['sku']) ?> &bull; Size <?= e($oi['size_name']) ?> / <?= e($oi['color_name']) ?>
                                </td>
                                <td><?= vnd($oi['unit_price']) ?></td>
                                <td><?= (int) $oi['quantity'] ?></td>
                                <td style="font-size:0.8rem;">
                                    <?php if ($taxSnap): ?>
                                        <?= e($taxSnap['tax_name_snapshot']) ?> (<?= vnd($taxSnap['tax_amount']) ?>)
                                    <?php else: ?>
                                        <?= vnd($oi['tax_amount']) ?>
                                    <?php endif; ?>
                                </td>
                                <td style="font-family:var(--font-display);font-weight:700;"><?= vnd($oi['total_price']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($canReturn): ?>
                <div class="card">
                    <h3 style="margin:0 0 12px;font-size:1rem;">Yêu cầu đổi trả hàng cho đơn này</h3>
                    <form action="/account/returns" method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="order_code" value="<?= e($order['order_code']) ?>">
                        <div class="form-group">
                            <label class="form-label">Chọn số lượng sản phẩm muốn đổi/trả</label>
                            <?php foreach ($order['items'] as $oi): ?>
                                <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid var(--border);">
                                    <span><?= e($oi['product_name']) ?> (<?= e($oi['size_name']) ?>/<?= e($oi['color_name']) ?> — đã mua <?= (int) $oi['quantity'] ?>)</span>
                                    <input type="number" name="items[<?= (int) $oi['id'] ?>]" value="0" min="0" max="<?= (int) $oi['quantity'] ?>" class="form-control" style="width:90px;">
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="form-group">
                            <label for="ret-reason" class="form-label">Lý do đổi trả</label>
                            <textarea id="ret-reason" name="reason" rows="2" class="form-control" required placeholder="Ví dụ: Đổi size rộng hơn / lỗi đường chỉ..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-dark btn-sm">Gửi yêu cầu đổi trả</button>
                    </form>
                </div>
            <?php endif; ?>

            <div class="card">
                <h3 style="margin:0 0 12px;font-size:1rem;">Lịch sử xử lý đơn hàng</h3>
                <ul style="margin:0;padding-left:18px;font-size:0.88rem;display:flex;flex-direction:column;gap:6px;">
                    <?php foreach ($order['history'] as $h): ?>
                        <li>
                            <strong><?= dt_vn($h['created_at']) ?>:</strong>
                            <?= e($h['old_status'] ? ($h['old_status'] . ' -> ' . $h['new_status']) : $h['new_status']) ?>
                            <?= $h['note'] ? ' — ' . e($h['note']) : '' ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>
