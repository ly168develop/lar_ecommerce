# REPORTS (Phase 10)

Quyền `reports.view` (admin, manager). Trang: `/admin/reports/{sales|products|customers|inventory}`, mỗi trang có **Xuất CSV** (`/admin/reports/{report}/export`). Dashboard hiển thị biểu đồ doanh thu 30 ngày, đơn theo trạng thái, sản phẩm bán chạy, doanh thu theo danh mục (ẩn nếu thiếu quyền).

## Định nghĩa (dùng thống nhất ở dashboard, báo cáo và CSV — `ReportService`)
| Khái niệm | Quy tắc |
|---|---|
| Đơn hợp lệ | Không phải `cancelled` / `refunded`, tính theo **ngày đặt** (`placed_at`) |
| Doanh thu | `grand_total` của đơn hợp lệ có `payment_status = paid` (COD chỉ tính sau khi thu tiền) |
| Số lượng bán | Tổng số lượng trên đơn hợp lệ (đã trả tiền hay chưa) |
| Giá trị đơn trung bình | Doanh thu / số đơn đã thanh toán |
| Khách mua lại | Khách có ≥ 2 đơn hợp lệ trong kỳ |
| Tồn kho | Theo từng biến thể/sản phẩm còn sống; giá trị vốn = tồn × giá vốn (bỏ qua nếu chưa nhập giá vốn) |

Đơn đã huỷ nhưng đã thu tiền (chờ hoàn) **không** vào doanh thu. Tên sản phẩm lấy từ snapshot đơn hàng nên sản phẩm đã xoá vẫn hiện trong "bán chạy".

## Khoảng thời gian
Mặc định 30 ngày gần nhất; ngày đảo ngược được hoán đổi; tối đa 366 ngày (tự cắt); ngày sai định dạng bị từ chối (validation). Khoảng > 92 ngày gom theo **tháng**, còn lại theo ngày; kỳ không có đơn hiển thị 0 (không đứt biểu đồ).

## Biểu đồ
Chart.js được nạp **lười** (`import()`): chỉ trang có `<canvas data-chart>` tải thêm ~200 kB. Mỗi biểu đồ có `role="img"` + `aria-label` và luôn kèm bảng số liệu tương ứng; tôn trọng `prefers-reduced-motion`. Dữ liệu truyền qua thuộc tính đã escape.

## CSV
UTF-8 có BOM (Excel đọc đúng tiếng Việt), stream trực tiếp. **Chống CSV/formula injection**: ô bắt đầu bằng `= + - @` (hoặc tab/CR) và không phải số sẽ được thêm dấu `'` phía trước (`CsvExporter::cell`). Tên tệp `bao-cao-<loại>-<từ>-<đến>.csv`.

## Hiệu năng
Toàn bộ là truy vấn tổng hợp trong DB (không tải bản ghi về PHP). Thêm index `orders(placed_at)` và `users(created_at)`. Báo cáo khách hàng/đơn theo kỳ đều lọc theo `placed_at`. Nếu dữ liệu lớn, cân nhắc bảng tổng hợp theo ngày (xem docs/TODO).
