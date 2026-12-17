# Fashion Store — Native PHP MVC + MySQL 8.0

Hệ thống thương mại điện tử thời trang **Fashion Store** (Single Store, Single Warehouse, Online Only) được xây dựng theo đặc tả `SRS_Thiet_Ke_He_Thong_Fashion_Store.docx` (v2.0), sử dụng **Native PHP 8.3 MVC** (`Router → Middleware → Controller → Service → Repository → MySQL 8.0 InnoDB utf8mb4 qua PDO`).

## 1. Cấu trúc thư mục
- `app/Core/` — Router, Request, Response, Database (PDO + Savepoint transaction), Auth (DB-fresh RBAC), Csrf, Session, RateLimiter, Logger, Validator, View
- `app/Middleware/` — AuthMiddleware, RoleAreaMiddleware, PermissionMiddleware, CsrfMiddleware, RateLimitMiddleware
- `app/Controllers/` — Customer, Admin, Staff và REST API (`/api/*`)
- `app/Services/` — Auth, Catalog, Inventory (`SELECT ... FOR UPDATE`), Tax (VAT snapshot), Coupon, Cart, Order, Payment, Shipping, Return, Loyalty, Review, Chat, Report, Audit, Notification
- `app/Repositories/` — Truy vấn PDO prepared statements tách biệt hoàn toàn khỏi Controller/View
- `app/Integrations/` — Adapter riêng cho COD, VNPay, MoMo, Bank Transfer Webhook và Shipping
- `database/migrations/` — 11 file SQL chuẩn hóa (48 bảng nghiệp vụ)
- `database/seeds/seed.php` — Dữ liệu mẫu: roles, 18 permissions, sản phẩm Youth streetwear, thuế VAT, mã giảm giá, đơn hàng mẫu
- `scripts/` — Cron giải phóng giữ hàng hết hạn (`expire_reservations.php`), sao lưu (`backup.sh`) & phục hồi (`restore.sh`)
- `tests/` — Bộ kiểm thử tự động 18 tình huống nghiệm thu SRS (`TC-001` .. `TC-018`)

## 2. Yêu cầu môi trường & Cài đặt
- PHP >= 8.2 (extensions: `pdo_mysql`, `mbstring`, `json`, `openssl`)
- MySQL >= 8.0 (`utf8mb4`, `InnoDB`)
- Composer (autoload PSR-4)

```bash
cp .env.example .env
composer dump-autoload
php database/migrate.php --fresh
php database/seeds/seed.php
```

Khởi chạy server cục bộ:
```bash
php -S 127.0.0.1:8080 -t public public/router.php
```

## 3. Tài khoản mẫu & Phân quyền RBAC
| Vai trò | Email | Mật khẩu | Ghi chú quyền |
|---|---|---|---|
| **Admin** | `admin@fashionstore.vn` | `Admin@123456` | Toàn bộ 18 quyền trong hệ thống |
| **Staff / Cashier** | `staff@fashionstore.vn` | `Staff@123456` | Mặc định có `product.view`, `inventory.view`, `order.view`, `order.update`, `return.view`, `chat.reply`, `report.view` (KHÔNG có `refund.approve`, `inventory.adjust`, `staff.manage`, `system.manage`) |
| **Customer** | `minh.nguyen@example.com` | `Customer@123` | Mua hàng, theo dõi đơn, wishlist, chat, loyalty |
| **Customer** | `linh.tran@example.com` | `Customer@123` | Mua hàng & kiểm thử |

## 4. Cổng thanh toán & Webhook Sandbox
- Bật `PAYMENT_SANDBOX_SIMULATOR=true` trong `.env` để thử nghiệm trực tiếp trang mô phỏng VNPay, MoMo và VietQR tại `/payment/sandbox/{reference}`.
- Mọi callback (`POST /api/payments/vnpay/ipn`, `/api/payments/momo/ipn`, `/api/payments/bank/webhook`, `/api/shipping/webhook`) đều bắt buộc xác thực chữ ký HMAC và chống xử lý lặp qua bảng `webhook_events (provider, event_id)`.
- Khi tích hợp nhà cung cấp thật (VNPay, MoMo, VietQR/Bank API, GHN/GHTK), cấu hình khóa bí mật tương ứng trong `.env` hoặc Secret Manager — tuyệt đối không lưu secret trong bảng `settings`.

## 5. Vận hành định kỳ & Backup/Restore
```bash
# Giải phóng giữ chỗ tồn kho hết hạn (khuyến nghị cron mỗi 1-5 phút)
php scripts/expire_reservations.php

# Sao lưu database (gzip SQL dump)
bash scripts/backup.sh fashion_store

# Phục hồi database từ bản sao lưu
bash scripts/restore.sh storage/backups/fashion_store_YYYYMMDD_HHMMSS.sql.gz fashion_store
```

## 6. Kiểm thử nghiệm thu SRS
```bash
php tests/run_all.php
```
Bộ kiểm thử tự động làm sạch và migrate `fashion_store_test`, kiểm tra toàn bộ 18 tình huống `TC-001`..`TC-018` (bao gồm kiểm thử đa tiến trình MySQL `SELECT ... FOR UPDATE` cho `TC-007` và sao lưu/phục hồi thực tế cho `TC-018`).

## 7. Các thông số nghiệp vụ cấu hình (SRS Mục 12)
Các thông số đang được quản lý trong bảng `settings` và `tax_rates` (Admin có thể thay đổi trực tiếp tại `/admin/settings` và `/admin/taxes`):
- Giá niêm yết mặc định đã bao gồm VAT 10% (`tax_rates.is_inclusive = 1`), hỗ trợ cấu hình cả không bao gồm VAT và lưu snapshot theo từng đơn hàng.
- Thời hạn giữ chỗ tồn kho chờ thanh toán online: 15 phút (`reservation_ttl_minutes`).
- Thời hạn gửi yêu cầu đổi trả: 7 ngày (`return_window_days`).
- Quy tắc tích/đổi điểm thành viên: `loyalty_earn_unit = 10000`, `loyalty_redeem_value = 1000`, `loyalty_max_redeem_percent = 50`.
