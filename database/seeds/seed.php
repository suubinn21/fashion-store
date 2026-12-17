<?php

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Core\Database;
use App\Core\Env;

Env::load(__DIR__ . '/../../.env');
$options = getopt('', ['db::']);
$dbConfig = require __DIR__ . '/../../config/database.php';
$targetDb = $options['db'] ?? $dbConfig['database'];

$pdo = Database::connection($targetDb);

$countRoles = (int) $pdo->query("SELECT COUNT(*) FROM roles")->fetchColumn();
if ($countRoles > 0) {
    echo "Database {$targetDb} already seeded, skipping.\n";
    return;
}

$pdo->beginTransaction();

try {
    // 1. Roles
    $roleStmt = $pdo->prepare("INSERT INTO roles (name, display_name, description) VALUES (?, ?, ?)");
    $roles = [
        ['customer', 'Khách hàng', 'Tài khoản mua sắm trực tuyến'],
        ['cashier', 'Nhân viên vận hành (Cashier/Staff)', 'Nhân viên hỗ trợ đơn hàng, kho, chat và đổi trả theo quyền'],
        ['admin', 'Quản trị viên (Admin)', 'Toàn quyền quản trị hệ thống'],
    ];
    foreach ($roles as $r) {
        $roleStmt->execute($r);
    }
    $roleMap = $pdo->query("SELECT name, id FROM roles")->fetchAll(PDO::FETCH_KEY_PAIR);

    // 2. Permissions (18 permissions aligned with SRS 2.1)
    $permStmt = $pdo->prepare("INSERT INTO permissions (code, name, module) VALUES (?, ?, ?)");
    $perms = [
        ['product.view', 'Xem sản phẩm & danh mục', 'product'],
        ['product.create', 'Tạo sản phẩm & biến thể', 'product'],
        ['product.update', 'Cập nhật sản phẩm & biến thể', 'product'],
        ['inventory.view', 'Xem tồn kho & lịch sử kho', 'inventory'],
        ['inventory.adjust', 'Điều chỉnh tồn kho thủ công', 'inventory'],
        ['inventory.import', 'Tạo & xác nhận phiếu nhập kho', 'inventory'],
        ['order.view', 'Xem danh sách & chi tiết đơn hàng', 'order'],
        ['order.update', 'Cập nhật trạng thái xử lý đơn hàng', 'order'],
        ['order.export_stock', 'Xuất kho thực tế cho đơn hàng', 'order'],
        ['coupon.manage', 'Quản lý mã giảm giá', 'promo'],
        ['return.view', 'Xem & kiểm tra hàng đổi trả', 'return'],
        ['return.approve', 'Phê duyệt yêu cầu đổi trả & nhập lại kho', 'return'],
        ['refund.approve', 'Phê duyệt hoàn tiền giao dịch', 'refund'],
        ['chat.reply', 'Trả lời hội thoại hỗ trợ khách hàng', 'chat'],
        ['report.view', 'Xem báo cáo vận hành cơ bản', 'report'],
        ['report.full', 'Xem báo cáo tài chính & lợi nhuận đầy đủ', 'report'],
        ['staff.manage', 'Quản lý nhân viên & phân quyền RBAC', 'staff'],
        ['system.manage', 'Cấu hình hệ thống, VAT & đối soát thanh toán', 'system'],
    ];
    foreach ($perms as $p) {
        $permStmt->execute($p);
    }
    $permMap = $pdo->query("SELECT code, id FROM permissions")->fetchAll(PDO::FETCH_KEY_PAIR);

    // Role permissions matrix
    $rpStmt = $pdo->prepare("INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)");
    foreach ($permMap as $permId) {
        $rpStmt->execute([(int) $roleMap['admin'], (int) $permId]);
    }
    $cashierDefaults = [
        'product.view',
        'inventory.view',
        'order.view',
        'order.update',
        'return.view',
        'chat.reply',
        'report.view',
    ];
    foreach ($cashierDefaults as $code) {
        $rpStmt->execute([(int) $roleMap['cashier'], (int) $permMap[$code]]);
    }

    // 3. Users
    $userStmt = $pdo->prepare(
        "INSERT INTO users (role_id, full_name, email, phone, password_hash, status) VALUES (?, ?, ?, ?, ?, 'active')"
    );
    $userStmt->execute([(int) $roleMap['admin'], 'Nguyễn Quản Trị', 'admin@fashionstore.vn', '0909000001', password_hash('Admin@123456', PASSWORD_DEFAULT)]);
    $adminId = (int) $pdo->lastInsertId();

    $userStmt->execute([(int) $roleMap['cashier'], 'Lê Minh Thư (Staff)', 'staff@fashionstore.vn', '0909000002', password_hash('Staff@123456', PASSWORD_DEFAULT)]);
    $staffId = (int) $pdo->lastInsertId();

    $userStmt->execute([(int) $roleMap['customer'], 'Nguyễn Hoàng Minh', 'minh.nguyen@example.com', '0901234567', password_hash('Customer@123', PASSWORD_DEFAULT)]);
    $cust1Id = (int) $pdo->lastInsertId();

    $userStmt->execute([(int) $roleMap['customer'], 'Trần Khánh Linh', 'linh.tran@example.com', '0907654321', password_hash('Customer@123', PASSWORD_DEFAULT)]);
    $cust2Id = (int) $pdo->lastInsertId();

    // User addresses
    $addrStmt = $pdo->prepare(
        "INSERT INTO user_addresses (user_id, recipient_name, phone, province_code, province_name, district_code, district_name, ward_code, ward_name, address_detail, is_default)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $addrStmt->execute([$cust1Id, 'Nguyễn Hoàng Minh', '0901234567', '79', 'TP. Hồ Chí Minh', '760', 'Quận 1', '26734', 'Phường Bến Nghé', '128 Nguyễn Huệ', 1]);
    $addrStmt->execute([$cust2Id, 'Trần Khánh Linh', '0907654321', '01', 'Hà Nội', '001', 'Quận Hoàn Kiếm', '00004', 'Phường Hàng Trống', '45 Phố Nhà Chung', 1]);

    // Wishlists & Loyalty accounts
    $wlStmt = $pdo->prepare("INSERT INTO wishlists (user_id) VALUES (?)");
    $laStmt = $pdo->prepare("INSERT INTO loyalty_accounts (user_id, points_balance, tier) VALUES (?, ?, ?)");
    foreach ([$adminId => 0, $staffId => 0, $cust1Id => 120, $cust2Id => 45] as $uid => $pts) {
        $wlStmt->execute([$uid]);
        $tier = $pts >= 200 ? 'gold' : ($pts >= 100 ? 'silver' : 'bronze');
        $laStmt->execute([$uid, $pts, $tier]);
    }
    $cust1LoyaltyId = (int) $pdo->query("SELECT id FROM loyalty_accounts WHERE user_id = {$cust1Id}")->fetchColumn();

    // 4. Categories & Brands
    $catStmt = $pdo->prepare("INSERT INTO categories (parent_id, name, slug, status, sort_order) VALUES (?, ?, ?, 1, ?)");
    $catStmt->execute([null, 'Áo Thời Trang', 'ao', 1]);
    $catAoId = (int) $pdo->lastInsertId();
    $catStmt->execute([$catAoId, 'Áo Thun', 'ao-thun', 2]);
    $catAoThunId = (int) $pdo->lastInsertId();
    $catStmt->execute([$catAoId, 'Áo Khoác', 'ao-khoac', 3]);
    $catAoKhoacId = (int) $pdo->lastInsertId();
    $catStmt->execute([$catAoId, 'Áo Len & Cardigan', 'ao-len', 4]);
    $catAoLenId = (int) $pdo->lastInsertId();

    $catStmt->execute([null, 'Quần & Chân Váy', 'quan-vay', 5]);
    $catQuanVayId = (int) $pdo->lastInsertId();
    $catStmt->execute([$catQuanVayId, 'Quần Cargo', 'quan-cargo', 6]);
    $catCargoId = (int) $pdo->lastInsertId();
    $catStmt->execute([$catQuanVayId, 'Chân Váy', 'chan-vay', 7]);
    $catVayId = (int) $pdo->lastInsertId();

    $catStmt->execute([null, 'Phụ Kiện', 'phu-kien', 8]);
    $catPhuKienId = (int) $pdo->lastInsertId();

    $brandStmt = $pdo->prepare("INSERT INTO brands (name, slug, status) VALUES (?, ?, 1)");
    $brandStmt->execute(['NOVAWEAR Studio', 'novawear-studio']);
    $bNova = (int) $pdo->lastInsertId();
    $brandStmt->execute(['SGN Street', 'sgn-street']);
    $bSgn = (int) $pdo->lastInsertId();
    $brandStmt->execute(['K-Lab Basic', 'k-lab-basic']);
    $bKlab = (int) $pdo->lastInsertId();

    // 5. Sizes & Colors
    $sizeStmt = $pdo->prepare("INSERT INTO sizes (name, sort_order) VALUES (?, ?)");
    foreach (['S' => 1, 'M' => 2, 'L' => 3, 'XL' => 4, 'Free Size' => 5] as $sName => $sOrder) {
        $sizeStmt->execute([$sName, $sOrder]);
    }
    $sizeMap = $pdo->query("SELECT name, id FROM sizes")->fetchAll(PDO::FETCH_KEY_PAIR);

    $colorStmt = $pdo->prepare("INSERT INTO colors (name, hex_code) VALUES (?, ?)");
    $colorsData = [
        ['Đen Than', '#18181B'],
        ['Trắng Kem', '#F4F3EE'],
        ['Xám Khói', '#52525B'],
        ['Xanh Indigo', '#2B4C7E'],
        ['Xanh Olive', '#4D5D3B'],
        ['Xanh Navy', '#1E3A8A'],
    ];
    foreach ($colorsData as $c) {
        $colorStmt->execute($c);
    }
    $colorMap = $pdo->query("SELECT name, id FROM colors")->fetchAll(PDO::FETCH_KEY_PAIR);

    // 6. Products, Images, Variants & Inventory
    $productsData = [
        [
            'category_id' => $catAoThunId,
            'brand_id' => $bSgn,
            'name' => 'Áo Thun Boxy Heavyweight 280GSM',
            'slug' => 'ao-thun-boxy-heavyweight-280gsm',
            'description' => 'Phom dáng Boxy rộng trẻ trung, chất liệu cotton 100% dệt kim 280GSM đứng phom, xử lý wash mềm thoáng mát cho ngày năng động.',
            'gender' => 'unisex',
            'image' => '/assets/images/prod_boxy_tee.jpg',
            'variants' => [
                ['S', 'Đen Than', 'FS-TEE-BLK-S', 349000, 170000, 18],
                ['M', 'Đen Than', 'FS-TEE-BLK-M', 349000, 170000, 24],
                ['L', 'Đen Than', 'FS-TEE-BLK-L', 349000, 170000, 15],
                ['M', 'Trắng Kem', 'FS-TEE-CRM-M', 349000, 170000, 20],
            ],
        ],
        [
            'category_id' => $catAoKhoacId,
            'brand_id' => $bNova,
            'name' => 'Áo Khoác Denim Wash Vintage Cropped',
            'slug' => 'ao-khoac-denim-wash-vintage-cropped',
            'description' => 'Áo khoác jean wash bụi nhẹ phong cách streetwear, đường chỉ đôi tương phản và phom cropped tôn dáng dễ phối layer.',
            'gender' => 'unisex',
            'image' => '/assets/images/prod_denim_jacket.jpg',
            'variants' => [
                ['M', 'Xanh Indigo', 'FS-DNM-IND-M', 890000, 460000, 12],
                ['L', 'Xanh Indigo', 'FS-DNM-IND-L', 890000, 460000, 9],
                ['XL', 'Xanh Indigo', 'FS-DNM-IND-XL', 890000, 460000, 3], // low stock alert!
            ],
        ],
        [
            'category_id' => $catCargoId,
            'brand_id' => $bSgn,
            'name' => 'Quần Cargo Parachute Túi Hộp Rộng',
            'slug' => 'quan-cargo-parachute-tui-hop-rong',
            'description' => 'Chất liệu nylon-cotton nhẹ chống nhăn, dây rút điều chỉnh ống quần linh hoạt, hai túi hộp lớn chuẩn street style.',
            'gender' => 'unisex',
            'image' => '/assets/images/prod_cargo_pants.jpg',
            'variants' => [
                ['S', 'Xanh Olive', 'FS-CRG-OLV-S', 649000, 310000, 14],
                ['M', 'Xanh Olive', 'FS-CRG-OLV-M', 649000, 310000, 19],
                ['L', 'Xanh Olive', 'FS-CRG-OLV-L', 649000, 310000, 11],
                ['M', 'Đen Than', 'FS-CRG-BLK-M', 649000, 310000, 15],
            ],
        ],
        [
            'category_id' => $catAoKhoacId,
            'brand_id' => $bKlab,
            'name' => 'Hoodie Nỉ Bông Drop-Shoulder Oatmeal',
            'slug' => 'hoodie-ni-bong-drop-shoulder-oatmeal',
            'description' => 'Hoodie nỉ chân cua dày dặn 420GSM, mũ hai lớp đứng form, túi kangaroo tiện lợi với gam màu kem yến mạch hiện đại.',
            'gender' => 'unisex',
            'image' => '/assets/images/prod_hoodie.jpg',
            'variants' => [
                ['M', 'Trắng Kem', 'FS-HOD-OAT-M', 690000, 340000, 16],
                ['L', 'Trắng Kem', 'FS-HOD-OAT-L', 690000, 340000, 14],
                ['XL', 'Xám Khói', 'FS-HOD-GRY-XL', 690000, 340000, 10],
            ],
        ],
        [
            'category_id' => $catAoLenId,
            'brand_id' => $bNova,
            'name' => 'Cardigan Len Gân Kẻ Ngang Cropped',
            'slug' => 'cardigan-len-gan-ke-ngang-cropped',
            'description' => 'Sợi len cotton mềm mịn không xù, họa tiết kẻ navy phối kem thanh lịch trẻ trung phù hợp khí hậu Việt Nam.',
            'gender' => 'female',
            'image' => '/assets/images/prod_knit_cardigan.jpg',
            'variants' => [
                ['S', 'Xanh Navy', 'FS-CRD-NVY-S', 549000, 260000, 15],
                ['M', 'Xanh Navy', 'FS-CRD-NVY-M', 549000, 260000, 20],
                ['L', 'Xanh Navy', 'FS-CRD-NVY-L', 549000, 260000, 8],
            ],
        ],
        [
            'category_id' => $catAoKhoacId,
            'brand_id' => $bSgn,
            'name' => 'Áo Khoác Varsity Bomber Tay Kem Studio',
            'slug' => 'ao-khoac-varsity-bomber-tay-kem-studio',
            'description' => 'Thiết kế varsity biểu tượng phối thân dạ đen dày và tay giả da kem sang trọng, bo gân sọc dệt chắc chắn.',
            'gender' => 'male',
            'image' => '/assets/images/prod_varsity_bomber.jpg',
            'variants' => [
                ['M', 'Đen Than', 'FS-VAR-BLK-M', 1290000, 680000, 10],
                ['L', 'Đen Than', 'FS-VAR-BLK-L', 1290000, 680000, 12],
                ['XL', 'Đen Than', 'FS-VAR-BLK-XL', 1290000, 680000, 6],
            ],
        ],
        [
            'category_id' => $catVayId,
            'brand_id' => $bNova,
            'name' => 'Chân Váy Xếp Ly Mini Xám Khói',
            'slug' => 'chan-vay-xep-ly-mini-xam-khoi',
            'description' => 'Chân váy xếp ly giữ nếp sắc nét kèm quần bảo hộ lót trong tinh tế, dễ kết hợp cùng áo thun boxy hoặc cardigan.',
            'gender' => 'female',
            'image' => '/assets/images/prod_pleated_skirt.jpg',
            'variants' => [
                ['S', 'Xám Khói', 'FS-SKT-GRY-S', 459000, 210000, 16],
                ['M', 'Xám Khói', 'FS-SKT-GRY-M', 459000, 210000, 18],
                ['L', 'Đen Than', 'FS-SKT-BLK-L', 459000, 210000, 10],
            ],
        ],
        [
            'category_id' => $catPhuKienId,
            'brand_id' => $bKlab,
            'name' => 'Combo Túi Tote Canvas Đứng Phom & Nón Lưỡi Trai',
            'slug' => 'tui-tote-canvas-dung-phom-non-luoi-trai',
            'description' => 'Vải canvas mộc 16oz siêu bền đựng vừa laptop 15 inch, kèm dây đeo chéo tháo rời và nón wash xám khói đồng bộ.',
            'gender' => 'unisex',
            'image' => '/assets/images/prod_canvas_tote.jpg',
            'variants' => [
                ['Free Size', 'Trắng Kem', 'FS-ACC-TOT-FS', 389000, 180000, 25],
                ['Free Size', 'Xám Khói', 'FS-ACC-CAP-FS', 389000, 180000, 14],
            ],
        ],
    ];

    $prodStmt = $pdo->prepare("INSERT INTO products (category_id, brand_id, name, slug, description, gender, status) VALUES (?, ?, ?, ?, ?, ?, 'active')");
    $imgStmt = $pdo->prepare("INSERT INTO product_images (product_id, image_path, alt_text, sort_order, is_primary) VALUES (?, ?, ?, 0, 1)");
    $varStmt = $pdo->prepare("INSERT INTO product_variants (product_id, size_id, color_id, sku, price, cost_price, status) VALUES (?, ?, ?, ?, ?, ?, 1)");
    $invStmt = $pdo->prepare("INSERT INTO inventory (variant_id, on_hand, reserved, min_stock) VALUES (?, ?, 0, 5)");

    $variantIds = [];
    $productIds = [];
    foreach ($productsData as $p) {
        $prodStmt->execute([$p['category_id'], $p['brand_id'], $p['name'], $p['slug'], $p['description'], $p['gender']]);
        $pid = (int) $pdo->lastInsertId();
        $productIds[$p['slug']] = $pid;
        $imgStmt->execute([$pid, $p['image'], $p['name']]);
        foreach ($p['variants'] as [$sName, $cName, $sku, $price, $cost, $qty]) {
            $varStmt->execute([$pid, (int) $sizeMap[$sName], (int) $colorMap[$cName], $sku, $price, $cost]);
            $vid = (int) $pdo->lastInsertId();
            $variantIds[$sku] = ['id' => $vid, 'price' => $price, 'product_id' => $pid, 'name' => $p['name'], 'size' => $sName, 'color' => $cName];
            $invStmt->execute([$vid, $qty]);
        }
    }

    // 7. Tax rate, payment methods, shipping providers, coupons, settings
    $pdo->prepare(
        "INSERT INTO tax_rates (name, rate, is_inclusive, effective_from, effective_to, is_active) VALUES ('VAT 10% (Tiêu chuẩn)', 10.00, 1, '2025-01-01 00:00:00', NULL, 1)"
    )->execute();
    $taxRateId = (int) $pdo->lastInsertId();

    $pmStmt = $pdo->prepare("INSERT INTO payment_methods (code, name, provider, description, is_active) VALUES (?, ?, ?, ?, 1)");
    $pmStmt->execute(['cod', 'Thanh toán khi nhận hàng (COD)', 'cod', 'Kiểm tra và thanh toán tiền mặt khi giao hàng']);
    $pmCodId = (int) $pdo->lastInsertId();
    $pmStmt->execute(['vnpay', 'Cổng thanh toán VNPay', 'vnpay', 'Thẻ ATM, Visa/Mastercard và VNPAY-QR']);
    $pmVnpayId = (int) $pdo->lastInsertId();
    $pmStmt->execute(['momo', 'Ví điện tử MoMo', 'momo', 'Thanh toán nhanh qua ứng dụng MoMo']);
    $pmStmt->execute(['bank_transfer', 'Chuyển khoản ngân hàng (VietQR)', 'bank_transfer', 'Tự động đối soát giao dịch qua webhook']);

    $spStmt = $pdo->prepare("INSERT INTO shipping_providers (code, name, base_fee, api_base_url, is_active) VALUES (?, ?, ?, ?, 1)");
    $spStmt->execute(['ghn_sandbox', 'Giao Hàng Nhanh (GHN Express)', 30000.00, 'https://sandbox.ghn.vn/api']);
    $spGhnId = (int) $pdo->lastInsertId();
    $spStmt->execute(['ghtk_sandbox', 'Giao Hàng Tiết Kiệm (Tiêu chuẩn)', 25000.00, 'https://sandbox.ghtk.vn/api']);

    $cStmt = $pdo->prepare(
        "INSERT INTO coupons (code, name, discount_type, discount_value, max_discount, min_order_value, usage_limit, per_user_limit, start_at, end_at, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $cStmt->execute(['YOUTH15', 'Giảm 15% BST Youth Mới', 'percentage', 15.00, 100000.00, 300000.00, 500, 3, '2026-01-01 00:00:00', '2027-12-31 23:59:59', 1]);
    $cStmt->execute(['FREESHIP', 'Miễn phí vận chuyển đơn từ 400K', 'free_shipping', 0.00, 50000.00, 400000.00, 1000, 5, '2026-01-01 00:00:00', '2027-12-31 23:59:59', 1]);
    $cStmt->execute(['EXPIRED50', 'Mã giảm giá đã hết hạn', 'fixed', 50000.00, 50000.00, 100000.00, 100, 1, '2024-01-01 00:00:00', '2025-01-01 23:59:59', 1]);

    // Non-secret store settings
    $setStmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value, description) VALUES (?, ?, ?)");
    $settings = [
        ['store_name', 'Fashion Store', 'Tên cửa hàng hiển thị'],
        ['store_hotline', '1900 6868', 'Hotline hỗ trợ khách hàng'],
        ['store_email', 'hello@fashionstore.vn', 'Email liên hệ chính thức'],
        ['store_address', '128 Nguyễn Huệ, Quận 1, TP. Hồ Chí Minh', 'Địa chỉ cửa hàng / kho trung tâm'],
        ['reservation_ttl_minutes', '15', 'Thời gian giữ tồn kho cho đơn chờ thanh toán online (phút)'],
        ['return_window_days', '7', 'Số ngày cho phép yêu cầu đổi trả kể từ khi giao hàng'],
        ['loyalty_earn_unit', '10000', 'Số VND chi tiêu để tích 1 điểm thành viên'],
        ['loyalty_redeem_value', '1000', 'Giá trị quy đổi 1 điểm thành viên (VND)'],
        ['loyalty_max_redeem_percent', '50', 'Tỷ lệ phần trăm tối đa giá trị đơn có thể thanh toán bằng điểm'],
    ];
    foreach ($settings as $s) {
        $setStmt->execute($s);
    }

    // 8. Sample historical completed order (with VAT snapshot, shipment, payment, loyalty earn & verified review)
    $vTee = $variantIds['FS-TEE-BLK-M'];
    $vCargo = $variantIds['FS-CRG-OLV-M'];
    $subtotal = $vTee['price'] + $vCargo['price']; // 998000
    $shipFee = 30000.00;
    $tax1 = round($vTee['price'] * 10 / 110, 2);
    $tax2 = round($vCargo['price'] * 10 / 110, 2);
    $totalTax = $tax1 + $tax2;
    $total1 = $subtotal + $shipFee; // inclusive VAT

    $pdo->prepare(
        "INSERT INTO orders (order_code, user_id, recipient_name, recipient_phone, shipping_address, shipping_provider_code, subtotal, discount_amount, loyalty_discount_amount, shipping_fee, tax_amount, total_amount, payment_method, payment_status, order_status, created_at)
         VALUES ('FS-20261215-0001', ?, 'Nguyễn Hoàng Minh', '0901234567', '128 Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh', 'ghn_sandbox', ?, 0, 0, ?, ?, ?, 'vnpay', 'paid', 'completed', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 DAY))"
    )->execute([$cust1Id, $subtotal, $shipFee, $totalTax, $total1]);
    $ord1Id = (int) $pdo->lastInsertId();

    $oiStmt = $pdo->prepare(
        "INSERT INTO order_items (order_id, variant_id, product_id, product_name, sku, size_name, color_name, quantity, unit_price, discount_amount, tax_amount, total_price)
         VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, 0, ?, ?)"
    );
    $oitStmt = $pdo->prepare(
        "INSERT INTO order_item_taxes (order_item_id, tax_rate_id, tax_name_snapshot, rate_snapshot, is_inclusive_snapshot, taxable_amount, tax_amount, gross_amount)
         VALUES (?, ?, 'VAT 10% (Tiêu chuẩn)', 10.00, 1, ?, ?, ?)"
    );

    $oiStmt->execute([$ord1Id, $vTee['id'], $vTee['product_id'], $vTee['name'], 'FS-TEE-BLK-M', 'M', 'Đen Than', $vTee['price'], $tax1, $vTee['price']]);
    $oi1Id = (int) $pdo->lastInsertId();
    $oitStmt->execute([$oi1Id, $taxRateId, $vTee['price'] - $tax1, $tax1, $vTee['price']]);

    $oiStmt->execute([$ord1Id, $vCargo['id'], $vCargo['product_id'], $vCargo['name'], 'FS-CRG-OLV-M', 'M', 'Xanh Olive', $vCargo['price'], $tax2, $vCargo['price']]);
    $oi2Id = (int) $pdo->lastInsertId();
    $oitStmt->execute([$oi2Id, $taxRateId, $vCargo['price'] - $tax2, $tax2, $vCargo['price']]);

    $pdo->prepare(
        "INSERT INTO order_status_history (order_id, old_status, new_status, changed_by, note, created_at)
         VALUES (?, NULL, 'pending_payment', ?, 'Khách đặt đơn trực tuyến', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 DAY)),
                (?, 'pending_payment', 'confirmed', ?, 'VNPay xác nhận thanh toán', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 DAY)),
                (?, 'confirmed', 'completed', ?, 'Đã giao hàng thành công', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY))"
    )->execute([$ord1Id, $cust1Id, $ord1Id, $adminId, $ord1Id, $staffId]);

    $pdo->prepare(
        "INSERT INTO payments (order_id, payment_method_id, amount, status, transaction_reference, paid_at)
         VALUES (?, ?, ?, 'paid', 'PAY-FS-20261215-0001', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 DAY))"
    )->execute([$ord1Id, $pmVnpayId, $total1]);
    $pay1Id = (int) $pdo->lastInsertId();

    $pdo->prepare(
        "INSERT INTO payment_transactions (payment_id, provider, provider_transaction_id, transaction_code, amount, transaction_type, status, response_code)
         VALUES (?, 'vnpay', 'VNP14592001', 'TX-VNP-20261215-0001', ?, 'payment', 'success', '00')"
    )->execute([$pay1Id, $total1]);

    $pdo->prepare(
        "INSERT INTO shipments (order_id, provider_id, tracking_code, shipping_fee, recipient_name_snapshot, recipient_phone_snapshot, shipping_address_snapshot, provider_name_snapshot, status, cod_amount, shipped_at, delivered_at)
         VALUES (?, ?, 'GHN-FS-998811', ?, 'Nguyễn Hoàng Minh', '0901234567', '128 Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh', 'Giao Hàng Nhanh (GHN Express)', 'delivered', 0, DATE_SUB(UTC_TIMESTAMP(), INTERVAL 36 HOUR), DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY))"
    )->execute([$ord1Id, $spGhnId, $shipFee]);

    $pdo->prepare(
        "INSERT INTO loyalty_transactions (loyalty_account_id, order_id, points, transaction_type, description)
         VALUES (?, ?, 120, 'earn', 'Tích điểm đơn hàng FS-20261215-0001')"
    )->execute([$cust1LoyaltyId, $ord1Id]);

    $pdo->prepare(
        "INSERT INTO reviews (user_id, product_id, order_item_id, rating, content, status)
         VALUES (?, ?, ?, 5, 'Vải cotton 280GSM cực dày dặn, lên form boxy chuẩn street style. Giao hàng nhanh đóng gói rất kỹ!', 'approved')"
    )->execute([$cust1Id, $vTee['product_id'], $oi1Id]);

    // 9. Second sample COD order pending confirmation (with active reservation)
    $vDenim = $variantIds['FS-DNM-IND-M'];
    $taxDenim = round($vDenim['price'] * 10 / 110, 2);
    $total2 = $vDenim['price'] + 25000;
    $pdo->prepare(
        "INSERT INTO orders (order_code, user_id, recipient_name, recipient_phone, shipping_address, shipping_provider_code, subtotal, discount_amount, loyalty_discount_amount, shipping_fee, tax_amount, total_amount, payment_method, payment_status, order_status, created_at)
         VALUES ('FS-20261216-0002', ?, 'Trần Khánh Linh', '0907654321', '45 Phố Nhà Chung, Phường Hàng Trống, Quận Hoàn Kiếm, Hà Nội', 'ghtk_sandbox', ?, 0, 0, 25000, ?, ?, 'cod', 'unpaid', 'pending_confirmation', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 HOUR))"
    )->execute([$cust2Id, $vDenim['price'], $taxDenim, $total2]);
    $ord2Id = (int) $pdo->lastInsertId();

    $oiStmt->execute([$ord2Id, $vDenim['id'], $vDenim['product_id'], $vDenim['name'], 'FS-DNM-IND-M', 'M', 'Xanh Indigo', $vDenim['price'], $taxDenim, $vDenim['price']]);
    $oi3Id = (int) $pdo->lastInsertId();
    $oitStmt->execute([$oi3Id, $taxRateId, $vDenim['price'] - $taxDenim, $taxDenim, $vDenim['price']]);

    $pdo->prepare(
        "INSERT INTO order_status_history (order_id, old_status, new_status, changed_by, note)
         VALUES (?, NULL, 'pending_confirmation', ?, 'Đơn COD mới chờ nhân viên xác nhận')"
    )->execute([$ord2Id, $cust2Id]);

    $pdo->prepare(
        "INSERT INTO payments (order_id, payment_method_id, amount, status, transaction_reference)
         VALUES (?, ?, ?, 'pending', 'PAY-FS-20261216-0002')"
    )->execute([$ord2Id, $pmCodId, $total2]);

    $pdo->prepare(
        "INSERT INTO stock_reservations (order_id, variant_id, quantity, status, expires_at)
         VALUES (?, ?, 1, 'active', DATE_ADD(UTC_TIMESTAMP(), INTERVAL 7 DAY))"
    )->execute([$ord2Id, $vDenim['id']]);
    $pdo->prepare("UPDATE inventory SET reserved = reserved + 1 WHERE variant_id = ?")->execute([$vDenim['id']]);

    // 10. Sample Support Chat conversation
    $pdo->prepare(
        "INSERT INTO conversations (customer_id, assigned_staff_id, subject, status)
         VALUES (?, ?, 'Tư vấn chọn size Áo khoác Denim Cropped', 'open')"
    )->execute([$cust1Id, $staffId]);
    $convId = (int) $pdo->lastInsertId();

    $msgStmt = $pdo->prepare("INSERT INTO messages (conversation_id, sender_id, message_type, content, is_read) VALUES (?, ?, 'text', ?, ?)");
    $msgStmt->execute([$convId, $cust1Id, 'Chào shop, mình cao 1m74 nặng 66kg thì áo khoác denim cropped mặc size M hay L sẽ đẹp ạ?', 1]);
    $msgStmt->execute([$convId, $staffId, 'Chào Minh! Với chiều cao 1m74 và cân nặng 66kg, size L sẽ cho form rộng thoải mái đúng chất streetwear khi layer cùng hoodie hoặc áo thun boxy nhé!', 0]);

    $pdo->commit();
    echo "Seeded {$targetDb} successfully!\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "Seed failed: " . $e->getMessage() . "\n");
    exit(1);
}
