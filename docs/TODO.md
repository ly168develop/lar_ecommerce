# TODO

- [x] Phase 0 — Discovery
- [x] Phase 1 — Architecture & Database (migrations, models, RBAC seed)
- [x] Phase 2 — Authentication & Authorization
- [x] Phase 3 — Admin foundation
- [x] Phase 4 — Product management
- [x] Phase 5 — Client store
- [x] Phase 6 — Cart & checkout
- [x] Phase 7 — Payment
- [x] Phase 8 — Order management
- [x] Phase 9 — Reviews
- [x] Phase 10 — Reporting
- [~] Phase 11 — SEO & performance (sitemap, robots, structured data, cache, N+1 guard xong; còn: rà soát query bằng EXPLAIN, tài liệu DEPLOYMENT)
- [ ] Phase 12 — Testing
- [ ] Phase 13 — UI/UX audit
- [ ] Phase 14 — Security audit
- [ ] Phase 15 — Final documentation

## Việc treo
- [ ] Factories cho các model (thêm khi cần ở từng phase)
- [ ] Nhận nguồn Impeccable / Vercel Web Design Guidelines / Browser-Skills


- [ ] Audit log cho các thao tác của Phase 4+ (product/category/order/settings) qua `AuditLogger`
- [ ] Đổi `SESSION_SECURE_COOKIE`, `APP_DEBUG=false` ở production (Phase 14 / DEPLOYMENT.md)
- [ ] Dark mode admin (tuỳ chọn, Phase 13)
- [ ] Ảnh sản phẩm: sắp xếp thứ tự (kéo thả) và alt text riêng từng ảnh
- [ ] Seed ảnh mẫu cho storefront (hiện dùng placeholder)
- [ ] Cân nhắc thứ tự thuộc tính biến thể (MySQL JSON không giữ thứ tự khoá)
- [ ] Banner homepage: CRUD admin (`banners.*`) và hiển thị (bảng đã có)
- [ ] Xem trước sản phẩm nháp cho staff trên storefront
- [ ] Cân nhắc FULLTEXT / cache menu danh mục ở Phase 11
- [ ] Sổ địa chỉ trong tài khoản (thêm/sửa/xoá/đặt mặc định); hiện chỉ lưu qua checkout
- [ ] Worker queue cho email (`php artisan queue:listen`; `composer dev` đã có) — kiểm tra khi triển khai
- [ ] Phí ship theo vùng/trọng lượng (hiện phí cố định + miễn phí theo ngưỡng)
- [ ] Coupon: giới hạn theo sản phẩm/danh mục (hiện áp dụng toàn đơn)
- [ ] Thử VNPay/MoMo/Stripe trên sandbox thật khi có credential (driver mới được test offline)
- [ ] Bảng tổng hợp doanh thu theo ngày nếu dữ liệu đơn hàng rất lớn (báo cáo hiện tổng hợp trực tiếp từ `orders`)
