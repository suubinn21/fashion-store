<?php
$defaultAddr = $addresses[0] ?? null;
$idempotencyKey = bin2hex(random_bytes(16));
?>
<div class="container" style="padding:32px 20px 56px;">
    <h1 class="section-title" style="margin-bottom:20px;">Thanh Toán Đơn Hàng</h1>

    <form action="/checkout" method="post" class="split-layout">
        <?= csrf_field() ?>
        <input type="hidden" name="idempotency_key" value="<?= e($idempotencyKey) ?>">

        <div style="display:flex;flex-direction:column;gap:20px;">
            <!-- Shipping Address -->
            <div class="card">
                <h2 style="margin:0 0 14px;font-size:1.1rem;">1. Thông tin người nhận &amp; Giao hàng</h2>
                <?php if (!empty($addresses)): ?>
                    <div class="form-group">
                        <label for="co-addr-select" class="form-label">Chọn nhanh từ sổ địa chỉ (hoặc nhập mới bên dưới)</label>
                        <select id="co-addr-select" name="address_id" class="form-control">
                            <option value="">— Nhập địa chỉ khác —</option>
                            <?php foreach ($addresses as $addr): ?>
                                <option value="<?= (int) $addr['id'] ?>" <?= $addr['is_default'] ? 'selected' : '' ?>>
                                    <?= e($addr['recipient_name']) ?> (<?= e($addr['phone']) ?>) — <?= e($addr['address_detail']) ?>, <?= e($addr['ward_name']) ?>, <?= e($addr['district_name']) ?>, <?= e($addr['province_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="grid-2">
                    <div class="form-group">
                        <label for="co-name" class="form-label">Họ tên người nhận</label>
                        <input id="co-name" type="text" name="recipient_name" class="form-control" value="<?= e($defaultAddr['recipient_name'] ?? auth_user()['full_name']) ?>">
                    </div>
                    <div class="form-group">
                        <label for="co-phone" class="form-label">Số điện thoại</label>
                        <input id="co-phone" type="text" name="recipient_phone" class="form-control" value="<?= e($defaultAddr['phone'] ?? auth_user()['phone'] ?? '') ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label for="co-address" class="form-label">Địa chỉ chi tiết (Số nhà, Đường, Phường/Xã, Tỉnh/Thành)</label>
                    <input id="co-address" type="text" name="shipping_address" class="form-control" value="<?= $defaultAddr ? e($defaultAddr['address_detail'] . ', ' . $defaultAddr['ward_name'] . ', ' . $defaultAddr['district_name'] . ', ' . $defaultAddr['province_name']) : '' ?>">
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label for="co-note" class="form-label">Ghi chú giao hàng</label>
                    <input id="co-note" type="text" name="note" class="form-control" placeholder="Ví dụ: Giao giờ hành chính">
                </div>
            </div>

            <!-- Shipping Provider -->
            <div class="card">
                <h2 style="margin:0 0 14px;font-size:1.1rem;">2. Đơn vị vận chuyển</h2>
                <div style="display:flex;flex-direction:column;gap:10px;">
                    <?php foreach ($shippingProviders as $idx => $sp): ?>
                        <label style="display:flex;justify-content:space-between;align-items:center;padding:12px 14px;border:1px solid var(--border);border-radius:var(--radius-sm);cursor:pointer;">
                            <span style="display:flex;align-items:center;gap:10px;">
                                <input type="radio" name="shipping_provider_code" value="<?= e($sp['code']) ?>" data-fee="<?= (float) $sp['base_fee'] ?>" <?= $idx === 0 ? 'checked' : '' ?>>
                                <strong><?= e($sp['name']) ?></strong>
                            </span>
                            <span style="font-family:var(--font-display);font-weight:700;"><?= vnd($sp['base_fee']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Payment Method -->
            <div class="card">
                <h2 style="margin:0 0 14px;font-size:1.1rem;">3. Phương thức thanh toán</h2>
                <div style="display:flex;flex-direction:column;gap:10px;">
                    <?php foreach ($paymentMethods as $idx => $pm): ?>
                        <label style="display:flex;gap:12px;align-items:flex-start;padding:12px 14px;border:1px solid var(--border);border-radius:var(--radius-sm);cursor:pointer;">
                            <input type="radio" name="payment_method" value="<?= e($pm['code']) ?>" style="margin-top:4px;" <?= $idx === 0 ? 'checked' : '' ?>>
                            <div>
                                <strong style="display:block;"><?= e($pm['name']) ?></strong>
                                <span style="font-size:0.82rem;color:var(--text-secondary);"><?= e($pm['description']) ?></span>
                            </div>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Order Summary -->
        <div class="card">
            <h2 style="margin:0 0 14px;font-size:1.15rem;">Đơn hàng (<?= (int) $summary['total_qty'] ?> sản phẩm)</h2>
            <div style="display:flex;flex-direction:column;gap:10px;padding-bottom:14px;border-bottom:1px solid var(--border);margin-bottom:14px;">
                <?php foreach ($summary['items'] as $it): ?>
                    <div style="display:flex;justify-content:space-between;gap:10px;font-size:0.88rem;">
                        <span><?= e($it['product_name']) ?> (<?= e($it['size_name']) ?>/<?= e($it['color_name']) ?>) &times; <?= (int) $it['quantity'] ?></span>
                        <strong style="font-family:var(--font-display);"><?= vnd($it['line_total']) ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="form-group">
                <label for="co-coupon-code" class="form-label">Mã giảm giá (YOUTH15, FREESHIP)</label>
                <div style="display:flex;gap:8px;">
                    <input id="co-coupon-code" type="text" name="coupon_code" class="form-control" placeholder="Nhập mã ưu đãi">
                    <button type="button" id="btn-apply-coupon" class="btn btn-outline">Áp dụng</button>
                </div>
                <div id="co-coupon-msg" style="font-size:0.8rem;margin-top:5px;"></div>
            </div>

            <?php if ((int) $loyaltyAccount['points_balance'] > 0): ?>
                <div class="form-group">
                    <label for="co-redeem-points" class="form-label">
                        Dùng điểm thành viên (Hiện có <?= (int) $loyaltyAccount['points_balance'] ?> điểm = <?= vnd($loyaltyAccount['points_balance'] * 1000) ?>)
                    </label>
                    <input id="co-redeem-points" type="number" name="redeem_points" value="0" min="0" max="<?= (int) $loyaltyAccount['points_balance'] ?>" class="form-control">
                </div>
            <?php endif; ?>

            <div style="display:flex;flex-direction:column;gap:8px;font-size:0.9rem;padding-top:10px;border-top:1px solid var(--border);">
                <div style="display:flex;justify-content:space-between;">
                    <span>Tạm tính</span>
                    <strong id="co-subtotal" data-val="<?= (float) $summary['subtotal'] ?>"><?= vnd($summary['subtotal']) ?></strong>
                </div>
                <div style="display:flex;justify-content:space-between;">
                    <span>Phí vận chuyển</span>
                    <span id="co-ship-display"><?= vnd($shippingProviders[0]['base_fee'] ?? 30000) ?></span>
                </div>
                <div style="display:flex;justify-content:space-between;color:var(--success);">
                    <span>Giảm giá mã ưu đãi</span>
                    <span id="co-discount-display">-0₫</span>
                </div>
                <div style="display:flex;justify-content:space-between;color:var(--success);">
                    <span>Quy đổi điểm thành viên</span>
                    <span id="co-loyalty-display">-0₫</span>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:0.82rem;color:var(--text-muted);">
                    <span>Chính sách thuế áp dụng</span>
                    <span><?= e($taxPolicy['name']) ?> (<?= ((int) $taxPolicy['is_inclusive']) === 1 ? 'Đã gồm VAT' : 'Chưa gồm VAT' ?>)</span>
                </div>
                <div style="display:flex;justify-content:space-between;padding-top:12px;border-top:1px solid var(--border);font-size:1.15rem;font-weight:700;">
                    <span>Tổng thanh toán</span>
                    <span id="co-total-display" style="font-family:var(--font-display);color:var(--accent);">
                        <?= vnd((float) $summary['subtotal'] + (float) ($shippingProviders[0]['base_fee'] ?? 30000)) ?>
                    </span>
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;margin-top:18px;padding:13px;">
                Xác nhận đặt hàng &amp; Giữ kho
            </button>
            <p style="font-size:0.78rem;color:var(--text-muted);margin:10px 0 0;text-align:center;">
                Tổng tiền cuối cùng luôn được máy chủ xác minh lại tại thời điểm tạo đơn.
            </p>
        </div>
    </form>
</div>
