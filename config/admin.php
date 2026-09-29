<?php

/*
| Sidebar navigation for the admin area. Items are hidden when the user lacks
| `permission` (server-side checks still apply on every route).
| `active` is a route name pattern. Later phases add their entries here.
*/
return [
    'menu' => [
        ['label' => 'Tổng quan', 'icon' => 'speedometer2', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'permission' => 'dashboard.view'],
        ['label' => 'Người dùng', 'icon' => 'people', 'route' => 'admin.users.index', 'active' => 'admin.users.*', 'permission' => 'users.view'],
        ['label' => 'Vai trò & quyền', 'icon' => 'shield-lock', 'route' => 'admin.roles.index', 'active' => 'admin.roles.*', 'permission' => 'roles.manage'],
        ['label' => 'Nhật ký hoạt động', 'icon' => 'clock-history', 'route' => 'admin.audit-logs.index', 'active' => 'admin.audit-logs.*', 'permission' => 'audit.view'],
    ],
];
