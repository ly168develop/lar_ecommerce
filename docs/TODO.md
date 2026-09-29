# TODO

- [x] Phase 0 — Discovery
- [x] Phase 1 — Architecture & Database (migrations, models, RBAC seed)
- [x] Phase 2 — Authentication & Authorization
- [x] Phase 3 — Admin foundation
- [x] Phase 4 — Product management
- [ ] Phase 5 — Client store
- [ ] Phase 6 — Cart & checkout
- [ ] Phase 7 — Payment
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
- [ ] Middleware `verified` cho checkout (Phase 6)
- [ ] Charts doanh thu/đơn/sản phẩm/danh mục trên dashboard (Phase 10, khi có dữ liệu đơn hàng)

- [ ] Audit log cho các thao tác của Phase 4+ (product/category/order/settings) qua `AuditLogger`
- [ ] Đổi `SESSION_SECURE_COOKIE`, `APP_DEBUG=false` ở production (Phase 14 / DEPLOYMENT.md)
- [ ] Dark mode admin (tuỳ chọn, Phase 13)
- [ ] Ảnh sản phẩm: sắp xếp thứ tự (kéo thả) và alt text riêng từng ảnh
- [ ] Seed ảnh mẫu / placeholder cho storefront (Phase 5)
- [ ] Cân nhắc thứ tự thuộc tính biến thể (MySQL JSON không giữ thứ tự khoá)
