# DATABASE ERD

Cập nhật file này mỗi khi schema thay đổi.

```mermaid
erDiagram
    users ||--o{ role_user : has
    roles ||--o{ role_user : has
    roles ||--o{ permission_role : has
    permissions ||--o{ permission_role : has
    users ||--o{ addresses : owns
    users ||--o{ social_accounts : signs_in_with
    users ||--o| carts : has
    users ||--o| wishlists : has
    users ||--o{ orders : places
    users ||--o{ reviews : writes
    users ||--o{ audit_logs : performs

    categories ||--o{ categories : parent
    categories ||--o{ products : contains
    brands ||--o{ products : makes
    products ||--o{ product_images : has
    products ||--o{ product_variants : has
    products ||--o{ inventories : stocked
    product_variants ||--o| inventories : stocked
    inventories ||--o{ inventory_transactions : logs

    carts ||--o{ cart_items : contains
    products ||--o{ cart_items : in
    wishlists ||--o{ wishlist_items : contains
    products ||--o{ wishlist_items : in

    orders ||--|{ order_items : contains
    orders ||--o{ order_status_histories : tracks
    orders ||--o{ payments : paid_by
    payments ||--o{ payment_transactions : logs
    orders }o--o| coupons : uses
    coupons ||--o{ coupon_usages : recorded
    orders ||--o{ coupon_usages : recorded
    products ||--o{ reviews : receives
    order_items ||--o{ reviews : verifies

    users { bigint id PK string email UK string password string status }
    social_accounts { bigint id PK bigint user_id FK string provider string provider_id }
    banners { bigint id PK string title string layout string image string link bool show_caption bool is_active }
    roles { bigint id PK string slug UK }
    permissions { bigint id PK string slug UK }
    categories { bigint id PK bigint parent_id FK string slug UK string status }
    brands { bigint id PK string slug UK }
    products { bigint id PK bigint category_id FK bigint brand_id FK string slug UK string sku UK bigint price bigint sale_price string status }
    product_variants { bigint id PK bigint product_id FK string sku UK json options }
    inventories { bigint id PK bigint product_id FK bigint variant_id FK int quantity int reserved }
    inventory_transactions { bigint id PK bigint inventory_id FK string type int quantity_change }
    orders { bigint id PK string code UK bigint user_id FK string status string payment_status bigint grand_total }
    order_items { bigint id PK bigint order_id FK string product_name string sku bigint unit_price int quantity }
    payments { bigint id PK bigint order_id FK string method string status bigint amount }
    payment_transactions { bigint id PK bigint payment_id FK string idempotency_key UK }
    coupons { bigint id PK string code UK string type bigint value }
    reviews { bigint id PK bigint product_id FK bigint user_id FK tinyint rating string status }
    audit_logs { bigint id PK bigint user_id FK string action string entity_type bigint entity_id json old_values json new_values }
```

Bảng phụ không vẽ để gọn: `addresses`, `banners`, `settings`, `notifications`, `coupon_usages` chi tiết, `password_reset_tokens`, `sessions`, `cache`, `jobs`. Chi tiết cột: xem [DATABASE.md](DATABASE.md).
