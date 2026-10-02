# PRODUCT

Ngữ cảnh sản phẩm cho các công cụ thiết kế (Impeccable) và cho người mới vào dự án. Nguồn thật là mã nguồn và `docs/`; file này chỉ tóm tắt.

## Sản phẩm

StyleShop: website bán thời trang trực tuyến cho thị trường Việt Nam. Khách xem sản phẩm, mua hàng bằng COD / chuyển khoản / ví điện tử, theo dõi đơn. Nhân viên quản lý sản phẩm, kho, đơn hàng, banner, đánh giá, báo cáo.

## Người dùng

- **Khách mua hàng**: chủ yếu trên điện thoại (màn hình 360–414px), quen mua trên các sàn lớn, muốn thấy giá, giảm giá và tình trạng còn hàng ngay.
- **Nhân viên / quản trị**: dùng máy tính, làm việc lặp lại với bảng và biểu mẫu; cần quét nhanh, thao tác an toàn.

## Chế độ thiết kế (theo Impeccable)

| Bề mặt | Chế độ |
|---|---|
| Trang chủ, danh mục, chi tiết sản phẩm | **Persuade** — người xem quyết định mua |
| Giỏ hàng, thanh toán, tài khoản, đơn hàng | **Operate** — hoàn thành một tác vụ |
| Khu quản trị | **Operate** |
| Chính sách, hướng dẫn (chưa có trang) | **Read** |

## Brief đã chốt

Ảnh `mockup/screenshot-mockup.png` là brief cho trang chủ và là nguồn sự thật về phong cách: navy + trắng, sạch, nhiều ảnh sản phẩm, banner khuyến mãi màu pastel, nhãn giảm giá đỏ. Theo quy tắc "brief wins" của Impeccable, các lựa chọn có trong mockup (dòng nhỏ phía trên tiêu đề hero, thẻ danh mục tròn có icon) được giữ nguyên dù mặc định của skill khuyên tránh.

## Giọng điệu

Tiếng Việt, ngắn gọn, thân thiện, xưng "bạn". Nút nêu đúng hành động ("Thêm vào giỏ", "Tạo tài khoản"); lỗi nêu vấn đề kèm cách sửa.

## Ràng buộc

- Render phía máy chủ (Blade) + Bootstrap 5.3 tuỳ biến bằng Sass; không có framework JS.
- Tiền VND, giá đã gồm VAT 10%.
- Truy cập: WCAG 2.2 AA; tôn trọng `prefers-reduced-motion` (ngoại lệ có chủ đích: zoom ảnh và submenu).
- CSP có nonce: không viết JS inline.
- Chưa có ảnh thật: banner và blog đang dùng gradient + icon (xem `docs/TODO.md`).
