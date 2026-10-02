# TODO

Cập nhật: 02/10/2026.

## Tiến độ theo phase

- [x] Phase 0 — Discovery
- [x] Phase 1 — Architecture & Database (migrations, models, RBAC seed)
- [x] Phase 2 — Authentication & Authorization (kèm đăng nhập Google; Facebook đã làm nhưng đang tắt)
- [x] Phase 3 — Admin foundation
- [x] Phase 4 — Product management
- [x] Phase 5 — Client store
- [x] Phase 6 — Cart & checkout
- [x] Phase 7 — Payment (driver COD/BankTransfer/VNPay/MoMo/Stripe; chưa thử sandbox thật — tạm bỏ qua theo yêu cầu)
- [x] Phase 8 — Order management
- [x] Phase 9 — Reviews
- [x] Phase 10 — Reporting
- [x] Phase 11 — SEO & performance (sitemap, robots, structured data, cache, index, N+1 guard, EXPLAIN, `DEPLOYMENT.md`)
- [~] Phase 12 — Testing (425 test PHPUnit, Larastan level 5; đã chạy tay một phần luồng trình duyệt; chưa chạy/ghi lại đủ các luồng: checkout, admin tạo sản phẩm, đổi trạng thái đơn)
- [~] Phase 13 — UI/UX (đã thiết kế lại header/footer/trang chủ/đăng nhập theo mockup; chưa audit a11y/responsive toàn bộ, các trang còn lại chưa theo mockup)
- [x] Phase 14 — Security audit (header + CSP nonce, cookie, trusted proxies, chống leo thang đặc quyền, chống ảnh bom, `composer audit`/`npm audit` sạch, `SECURITY.md`; còn: 2FA cho admin, siết `style-src`)
- [ ] Phase 15 — Final documentation (README, API, DEPLOYMENT, SECURITY; cập nhật TESTING, UI_UX, DATABASE, ERD)

## Trang chủ so với mockup

- [x] Header (thanh tiện ích, tìm kiếm, tài khoản/yêu thích/giỏ, menu hover), footer, hero, danh mục tròn, 3 banner khuyến mãi, SALE, nổi bật, bán chạy, danh mục sản phẩm, đánh giá, blog, đăng ký nhận ưu đãi
- [ ] Ảnh thật cho hero/khuyến mãi/blog/danh mục (đang dùng gradient + icon)
- [ ] Các khối SALE / nổi bật / đánh giá cuộn ngang bằng mũi tên như mockup (hiện là lưới tĩnh)
- [ ] Blog thật (đang hardcode 3 bài)
- [ ] Đăng ký nhận ưu đãi chạy thật (lưu email / gửi mã giảm giá)
- [ ] Trang tĩnh: chính sách đổi trả, vận chuyển, giới thiệu, liên hệ, điều khoản, bảo mật (footer đang là chữ thường)
- [ ] Banner khuyến mãi và icon danh mục quản lý từ admin (đang hardcode)
- [ ] Các trang khác (chi tiết sản phẩm, giỏ hàng, checkout, tài khoản, admin) chưa chỉnh theo phong cách mới

## Việc treo

- [ ] Liên kết/huỷ liên kết Google/Facebook trong trang tài khoản
- [ ] Bật lại Facebook: cần ứng dụng Facebook đủ điều kiện (biểu tượng 1024×1024, chính sách quyền riêng tư, xoá dữ liệu, hạng mục), đặt `FACEBOOK_LOGIN_ENABLED=true`
- [ ] Đổi `SESSION_SECURE_COOKIE`, `APP_DEBUG=false` ở production (Phase 14 / DEPLOYMENT.md)
- [ ] Worker queue cho email (`php artisan queue:listen`; `composer dev` đã có) — kiểm tra khi triển khai
- [ ] Dark mode admin (tuỳ chọn)
- [ ] Seed ảnh mẫu cho storefront
- [ ] Thứ tự thuộc tính biến thể (MySQL JSON không giữ thứ tự khoá)
- [ ] Phí ship theo vùng/trọng lượng (hiện phí cố định + miễn phí theo ngưỡng)
- [ ] Coupon giới hạn theo sản phẩm/danh mục (hiện áp dụng toàn đơn)
- [ ] Thử VNPay/MoMo/Stripe trên sandbox thật và hoàn tiền tự động qua cổng (tạm bỏ qua)
- [ ] Bảng tổng hợp doanh thu theo ngày nếu dữ liệu đơn hàng rất lớn
- [ ] Nhận nguồn Impeccable / Vercel Web Design Guidelines / Browser-Skills
- [ ] `CLAUDE.md` yêu cầu cài `laravel/boost` — chưa cài, chờ quyết định

## Đã xong (trước đây còn ghi treo)

- [x] Banner homepage: CRUD admin + hiển thị, bố cục/chữ chỉnh được
- [x] Xem trước sản phẩm nháp cho staff
- [x] Sổ địa chỉ trong tài khoản
- [x] Ảnh sản phẩm: sắp xếp thứ tự và alt riêng từng ảnh
- [x] Cache menu danh mục
- [x] Cài đặt cửa hàng (tên, liên hệ, phí ship…)
- [x] Audit log cho thao tác catalog/đơn/cài đặt
