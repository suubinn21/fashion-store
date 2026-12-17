<div class="container" style="padding:32px 20px 56px;">
    <h1 class="section-title" style="margin-bottom:20px;">Giỏ Hàng Của Bạn (<?= (int) $summary['total_qty'] ?> sản phẩm)</h1>

    <?php if (empty($summary['items'])): ?>
        <div class="card" style="text-align:center;padding:56px 24px;">
            <p style="margin:0 0 18px;color:var(--text-secondary);">Giỏ hàng đang trống. Khám phá bộ sưu tập mới nhất ngay!</p>
            <a href="/products" class="btn btn-primary">Tiếp tục mua sắm</a>
        </div>
    <?php else: ?>
        <div class="split-layout">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Sản phẩm</th>
                            <th>Đơn giá</th>
                            <th>Số lượng</th>
                            <th>Tạm tính</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($summary['items'] as $item): ?>
                            <tr>
                                <td>
                                    <div style="display:flex;gap:12px;align-items:center;">
                                        <img src="<?= e($item['image_path']) ?>" alt="<?= e($item['product_name']) ?>" style="width:58px;height:74px;object-fit:cover;border-radius:6px;">
                                        <div>
                                            <a href="/products/<?= e($item['product_slug']) ?>" style="font-weight:600;display:block;"><?= e($item['product_name']) ?></a>
                                            <span style="font-size:0.8rem;color:var(--text-muted);">
                                                SKU: <?= e($item['sku']) ?> &bull; Size <?= e($item['size_name']) ?> / <?= e($item['color_name']) ?>
                                            </span>
                                            <div style="font-size:0.76rem;color:var(--success);">Khả dụng: <?= (int) $item['available'] ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td style="font-family:var(--font-display);font-weight:600;"><?= vnd($item['price']) ?></td>
                                <td>
                                    <form action="/cart/items/<?= (int) $item['id'] ?>" method="post" style="display:flex;gap:6px;align-items:center;">
                                        <?= csrf_field() ?>
                                        <input type="number" name="quantity" value="<?= (int) $item['quantity'] ?>" min="1" max="<?= max(1, (int) $item['available']) ?>" class="form-control" style="width:72px;padding:6px 8px;">
                                        <button type="submit" class="btn btn-outline btn-sm">Cập nhật</button>
                                    </form>
                                </td>
                                <td style="font-family:var(--font-display);font-weight:700;"><?= vnd($item['line_total']) ?></td>
                                <td>
                                    <form action="/cart/items/<?= (int) $item['id'] ?>/delete" method="post">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline btn-sm" style="color:var(--danger);">Xóa</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="card">
                <h2 style="margin:0 0 14px;font-size:1.15rem;">Tóm tắt đơn hàng</h2>
                <div style="display:flex;justify-content:space-between;margin-bottom:10px;">
                    <span style="color:var(--text-secondary);">Tạm tính hàng hóa</span>
                    <strong style="font-family:var(--font-display);"><?= vnd($summary['subtotal']) ?></strong>
                </div>
                <div style="display:flex;justify-content:space-between;margin-bottom:16px;font-size:0.86rem;color:var(--text-muted);">
                    <span>Thuế VAT &amp; Phí vận chuyển</span>
                    <span>Tính tại bước thanh toán</span>
                </div>
                <a href="/checkout" class="btn btn-primary" style="width:100%;padding:12px;">Tiến hành thanh toán</a>
                <a href="/products" class="btn btn-outline" style="width:100%;margin-top:10px;">Mua thêm sản phẩm</a>
            </div>
        </div>
    <?php endif; ?>
</div>
