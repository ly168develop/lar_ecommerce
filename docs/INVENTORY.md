# INVENTORY (đề xuất kiến trúc)

- `inventories`: số dư hiện tại cho từng sellable unit (product không variant, hoặc từng variant). Cột `quantity`, `reserved`, `low_stock_threshold`.
- `inventory_transactions`: sổ cái append-only, mỗi thay đổi 1 dòng (`type`: purchase, sale, adjustment, return, cancel; `quantity_change` có dấu; `quantity_after`; tham chiếu morph tới order/…; người thực hiện).
- **Quy tắc duy nhất**: mọi thay đổi tồn đi qua `InventoryService` (`receive`, `sell`, `adjust`, `restock`, `release`) — không update trực tiếp cột `quantity`.
- Cập nhật = transaction + `lockForUpdate()` trên dòng inventory, ghi ledger cùng transaction. Khoá theo thứ tự id tăng dần để tránh deadlock.
- Không cho `quantity` âm (kiểm tra + CHECK constraint nếu MySQL bản dùng hỗ trợ).
- `available = quantity - reserved`. (Ban đầu `reserved` chưa dùng; dự phòng cho giữ hàng khi thanh toán online.)
- Tồn thấp: `available <= low_stock_threshold` → hiện ở dashboard, có thể notification cho staff.
- `products.stock` trong mockup = giá trị dẫn xuất từ `inventories` (accessor/cached), không lưu trùng để tránh lệch.
- Admin: xem tồn, điều chỉnh (bắt buộc lý do), lịch sử giao dịch, nhập hàng.
