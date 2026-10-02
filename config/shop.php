<?php

return [
    /*
    | Disk used for uploaded catalog images. Switch to `s3` (plus a CDN url) via .env
    | without touching code; paths stored in the DB are disk-relative.
    */
    'image_disk' => env('SHOP_IMAGE_DISK', 'public'),

    'image' => [
        'mimes' => ['jpg', 'jpeg', 'png', 'webp'],
        'max_kb' => 2048,
        'max_dimension' => 2000,
        // Decoding needs ~4 bytes per pixel; a tiny PNG can declare billions of them ("image bomb").
        'max_pixels' => 40_000_000,
        'thumb_width' => 400,
        'quality' => 85,
        'max_per_product' => 8,
    ],

    'category_max_depth' => 3,

    'currency' => 'VND',

    'cart' => [
        'max_quantity_per_line' => 20,
        'max_lines' => 50,
        'guest_cart_days' => 30,
    ],

    /*
    | Flat-rate shipping, free above the threshold (amounts in VND, after discount).
    | Zones / weight based rates are a later extension (see docs/ORDER_FLOW.md).
    */
    'shipping' => [
        'flat_rate' => (int) env('SHOP_SHIPPING_FLAT_RATE', 30000),
        'free_threshold' => (int) env('SHOP_SHIPPING_FREE_THRESHOLD', 500000),
    ],

    /*
    | Prices already include VAT. `tax_total` on an order is the VAT portion contained in the
    | payable amount; it is informational and never added on top.
    */
    'tax' => [
        'rate' => (float) env('SHOP_VAT_RATE', 0.10),
    ],

    /*
    | Unpaid orders release their stock automatically (`orders:cancel-expired`, hourly):
    | online gateways after this many minutes, bank transfers after this many hours. COD never expires.
    */
    'order' => [
        'online_payment_ttl_minutes' => (int) env('SHOP_ONLINE_PAYMENT_TTL_MINUTES', 120),
        'bank_transfer_ttl_hours' => (int) env('SHOP_BANK_TRANSFER_TTL_HOURS', 72),
    ],

];
