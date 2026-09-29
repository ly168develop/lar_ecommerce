<?php

/*
| Sidebar navigation for the admin area. Items are hidden when the user lacks
| `permission` (server-side checks still apply on every route).
| `active` is a route name pattern. `group` renders a small section heading.
| Later phases add their entries here.
*/
return [
    'menu' => [
        ['label' => 'Tổng quan', 'icon' => 'speedometer2', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'permission' => 'dashboard.view'],

        ['label' => 'Đơn hàng', 'icon' => 'receipt', 'route' => 'admin.orders.index', 'active' => 'admin.orders.*', 'permission' => 'orders.view', 'group' => 'Cửa hàng'],
        ['label' => 'Sản phẩm', 'icon' => 'box-seam', 'route' => 'admin.products.index', 'active' => 'admin.products.*', 'permission' => 'products.view'],
        ['label' => 'Danh mục', 'icon' => 'diagram-3', 'route' => 'admin.categories.index', 'active' => 'admin.categories.*', 'permission' => 'categories.view'],
        ['label' => 'Thương hiệu', 'icon' => 'award', 'route' => 'admin.brands.index', 'active' => 'admin.brands.*', 'permission' => 'brands.view'],
        ['label' => 'Tồn kho', 'icon' => 'boxes', 'route' => 'admin.inventory.index', 'active' => 'admin.inventory.*', 'permission' => 'inventory.view'],
        ['label' => 'Banner', 'icon' => 'images', 'route' => 'admin.banners.index', 'active' => 'admin.banners.*', 'permission' => 'banners.view'],
        ['label' => 'Đánh giá', 'icon' => 'star', 'route' => 'admin.reviews.index', 'active' => 'admin.reviews.*', 'permission' => 'reviews.moderate'],
        ['label' => 'Mã giảm giá', 'icon' => 'ticket-perforated', 'route' => 'admin.coupons.index', 'active' => 'admin.coupons.*', 'permission' => 'coupons.view'],

        ['label' => 'Báo cáo', 'icon' => 'bar-chart-line', 'route' => 'admin.reports.show', 'active' => 'admin.reports.*', 'permission' => 'reports.view'],

        ['label' => 'Người dùng', 'icon' => 'people', 'route' => 'admin.users.index', 'active' => 'admin.users.*', 'permission' => 'users.view', 'group' => 'Hệ thống'],
        ['label' => 'Vai trò & quyền', 'icon' => 'shield-lock', 'route' => 'admin.roles.index', 'active' => 'admin.roles.*', 'permission' => 'roles.manage'],
        ['label' => 'Cài đặt', 'icon' => 'gear', 'route' => 'admin.settings.edit', 'active' => 'admin.settings.*', 'permission' => 'settings.view'],
        ['label' => 'Nhật ký hoạt động', 'icon' => 'clock-history', 'route' => 'admin.audit-logs.index', 'active' => 'admin.audit-logs.*', 'permission' => 'audit.view'],
    ],
];
