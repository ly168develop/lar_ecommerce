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
        'thumb_width' => 400,
        'quality' => 85,
        'max_per_product' => 8,
    ],

    'category_max_depth' => 3,
];
