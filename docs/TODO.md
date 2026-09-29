# TODO

- [x] Phase 0 — Discovery
- [x] Phase 1 — Architecture & Database (migrations, models, RBAC seed)
- [x] Phase 2 — Authentication & Authorization
- [x] Phase 3 — Admin foundation
- [x] Phase 4 — Product management
- [x] Phase 5 — Client store
- [x] Phase 6 — Cart & checkout
- [x] Phase 7 — Payment
- [ ] Phase 8 — Order management
- [ ] Phase 9 — Reviews
- [ ] Phase 10 — Reporting
- [ ] Phase 11 — SEO & performance
- [ ] Phase 12 — Testing
- [ ] Phase 13 — UI/UX audit
- [ ] Phase 14 — Security audit
- [ ] Phase 15 — Final documentation

## Việc treo
- [ ] Factories cho các model (thêm khi cần ở từng phase)
- [ ] Nhận nguồn Impeccable / Vercel Web Design Guidelines / Browser-Skills

- [ ] Charts doanh thu/đơn/sản phẩm/danh mục trên dashboard (Phase 10, khi có dữ liệu đơn hàng)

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
- [ ] Hoàn tiền tự động qua API cổng (hiện manual) — cùng Phase 8
- [ ] Admin: nút "Xác nhận đã nhận tiền" (gọi `markPaidManually`) — Phase 8
- [ ] Tự huỷ đơn online quá hạn không thanh toán và trả lại kho (job định kỳ) — Phase 8
