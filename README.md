# TrumAcc x WusTeam - Shop Acc Game

Tích hợp chức năng **bán acc game / nạp tiền / mua acc** của trumacc.vn (tungmmo) vào framework PHP **WusTeam v2.5**.
Giao diện dùng chung theme WusTeam (biến CSS, dark/light, toast `notyf`), ví dùng chung `users.sodu`.

## Tính năng đã hoàn thành
- **Mua acc**: trang chủ Shop Acc (12 game), danh sách theo game (lọc/sắp xếp/phân trang), chi tiết acc, mã giảm giá, mua bằng số dư ví (giao dịch DB khóa dòng, chống mua trùng), xem tài khoản/mật khẩu ở "Đơn đã mua", đánh giá shop 1-5 sao.
- **Nạp tiền**: thông tin chuyển khoản (bảng `ws_transfer`, nội dung `NAPTIEN{id}`), nạp thẻ cào (admin duyệt, quy đổi theo tỷ lệ), lịch sử thẻ & biến động số dư.
- **Bán acc (Seller)**: đăng ký gian hàng (chờ admin duyệt), đăng/sửa/ẩn/xóa acc theo form riêng từng game + upload ảnh, đơn đã bán, mã khuyến mãi, rút tiền (có phí), cài đặt shop.
- **Admin**: menu "Shop Acc" (duyệt/khóa gian hàng, quản lý acc, đơn hàng, duyệt rút tiền, duyệt thẻ cào, cấu hình phí/tỷ lệ/tự duyệt shop).
- Bảo mật: prepared statements, kiểm tra same-origin cho AJAX, phân quyền admin/seller/buyer, kiểm tra file ảnh thật (chặn upload PHP).

## Đường dẫn chính
| Đường dẫn | Mô tả |
|---|---|
| `/shop-acc`, `/shop-acc/{game}`, `/shop-acc/acc/{code}`, `/shop-acc/shop/{id}` | Mua acc |
| `/shop-acc/don-hang` | Đơn đã mua |
| `/nap-tien` | Nạp tiền |
| `/seller`, `/seller/{acc,them-acc[/game],sua-acc/{id},don-ban,khuyen-mai,rut-tien,cai-dat}` | Gian hàng |
| `/admin/acc/{shops,accounts,orders,withdraws,cards,settings}` | Quản trị |
| `POST /ajax/acc/global` | AJAX duy nhất của module (JSON) |

## Dữ liệu
Bảng `acc_shops, acc_accounts, acc_orders, acc_promos, acc_withdraws, acc_ratings, acc_wallet_log, acc_settings` (xem `database/acc_module.sql`). Ví dùng `users.sodu/tongnap/tongtieu`; thẻ cào dùng `ws_history_card`.
Code: `app/function/acc/` (AccModel, games.php catalog 12 game), `layout/Acc/`, `admin/acc.php`, `app/ajax/acc/global.acc.php`, `public/src/vtd/{css/acc.css,js/acc.js}`.

## Chạy thử (dev)
```
./dev/start.sh                       # MariaDB + PHP server :8080 (router giả lập .htaccess)
php database/seed_dev.php            # cài đặt + 3 tài khoản test
php database/seed_acc_demo.php       # shop + 8 acc demo + mã GIAM10
```
Env DB: `WS_DB_HOST/USER/PASS/NAME`. `install.lock` phải chứa chuỗi `thanhdieu`.
Production Apache: đã bổ sung rule trong `.htaccess`; import `database/acc_module.sql`.

## Tài khoản test
| Vai trò | User | Mật khẩu |
|---|---|---|
| Admin (admin site: `/admin/auth/login`) | admin | Admin@123 |
| Seller (shop demo đã duyệt) | seller | Seller@123 |
| Buyer (số dư 5.000.000đ) | buyer | Buyer@123 |

## Chưa làm / gợi ý
- Nạp thẻ tự động qua cổng (hiện admin duyệt tay), webhook ngân hàng dùng cơ chế gốc của WusTeam.
- Thông báo email/inbox khi có đơn mới, tranh chấp/hoàn tiền.
- Đã test E2E qua AJAX; chưa test trên Apache thật.

Không deploy Cloudflare (theo yêu cầu).
