# INVENTORY (đã implement ở Phase 4)

## Mô hình
- `inventories`: số dư hiện tại cho từng sellable unit — sản phẩm không biến thể (`variant_id` NULL) hoặc từng biến thể. Cột `quantity`, `reserved`, `low_stock_threshold`. `available = quantity - reserved`.
- `inventory_transactions`: sổ cái append-only, mỗi thay đổi một dòng: `type` (purchase, sale, adjustment, return, cancel), `quantity_change` (có dấu), `quantity_after`, tham chiếu morph (`reference_type/id`, vd order), `note`, `created_by`.
- Tồn của sản phẩm = tổng `available` của mọi dòng inventory của nó (`Product::availableStock()`); **không có cột `products.stock`**.

## Quy tắc duy nhất: mọi thay đổi tồn đi qua `App\Services\InventoryService`
| Method | Loại giao dịch | Ghi chú |
|---|---|---|
| `ensure($product, $variant)` | — | tạo dòng inventory nếu chưa có |
| `receive(...)` | purchase | nhập hàng, số lượng > 0 |
| `adjustTo(..., $newQty, $reason)` | adjustment | đặt tồn thực tế (kiểm kê); không đổi thì không ghi ledger |
| `sell(...)` | sale | ném `InsufficientStockException` nếu `available < qty` (Phase 6 dùng khi checkout) |
| `restockCancelled(...)` | cancel | hoàn kho khi huỷ đơn |
| `restockReturned(...)` | return | hoàn kho khi khách trả hàng |

- Mỗi thao tác chạy trong `DB::transaction`, khoá dòng `products` (tuần tự hoá việc tạo inventory vì unique index không bắt được `variant_id` NULL) rồi `lockForUpdate()` dòng inventory, ghi ledger cùng transaction.
- Tồn không bao giờ âm (bị chặn ở service).
- `reserved` chưa dùng (dành cho giữ hàng khi thanh toán online, Phase 7).

## Admin
- `/admin/inventory`: danh sách (tìm theo tên/SKU, lọc "Sắp hết hàng": `available <= low_stock_threshold`), sắp xếp theo khả dụng tăng dần.
- `/admin/inventory/{id}`: số liệu, nhập hàng, điều chỉnh (bắt buộc lý do), đổi ngưỡng cảnh báo, lịch sử giao dịch. Cần `inventory.view` để xem, `inventory.adjust` để thay đổi.
- Thẻ "Tồn kho thấp" trên dashboard link tới danh sách lọc sẵn.
- Tạo sản phẩm với tồn ban đầu / thêm biến thể với tồn ban đầu ⇒ giao dịch `purchase` "Tồn kho ban đầu".
- Không cho thêm biến thể đầu tiên khi tồn ở cấp sản phẩm còn > 0 (tồn được quản lý theo biến thể).
