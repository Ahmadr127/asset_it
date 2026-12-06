<?php

return [
    [
        'title' => 'Menu Utama',
        'menus' => [
            [
                'label' => 'Dashboard',
                'icon' => 'bi-grid-fill',
                'route' => 'dashboard',
                'route_pattern' => 'dashboard',
                'permission' => 'view_dashboard',
            ],
        ],
    ],
    [
        'title' => 'Aset & Perangkat',
        'menus' => [
            [
                'label' => 'Master Aset',
                'icon' => 'bi-pc-display',
                'route' => 'assets.index',
                'route_pattern' => 'assets.*',
                'permission' => 'asset.view',
            ],
            [
                'label' => 'Jenis Perangkat',
                'icon' => 'bi-hdd-stack',
                'route' => 'device-types.index',
                'route_pattern' => 'device-types.*',
                'permission' => 'master.view',
            ],
            [
                'label' => 'Pengguna & Unit',
                'icon' => 'bi-people-fill',
                'route' => 'directory-users.index',
                'route_pattern' => 'directory-users.*',
                'permission' => 'master.view',
            ],
            [
                'label' => 'Lokasi',
                'icon' => 'bi-geo-alt-fill',
                'route' => 'locations.index',
                'route_pattern' => 'locations.*',
                'permission' => 'master.view',
            ],
        ],
    ],
    [
        'title' => 'Preventive Maintenance',
        'menus' => [
            [
                'label' => 'Maintenance',
                'icon' => 'bi-clipboard-check-fill',
                'route' => 'maintenance.index',
                'route_pattern' => 'maintenance.*',
                'permission' => 'maintenance.view',
            ],
            [
                'label' => 'Jadwal',
                'icon' => 'bi-calendar-event-fill',
                'route' => 'schedules.index',
                'route_pattern' => 'schedules.*',
                'permission' => 'schedule.view',
            ],
            [
                'label' => 'Tindak Lanjut',
                'icon' => 'bi-tools',
                'route' => 'follow-ups.index',
                'route_pattern' => 'follow-ups.*',
                'permission' => 'followup.view',
            ],
            [
                'label' => 'Perbaikan',
                'icon' => 'bi-wrench-adjustable',
                'route' => 'repairs.index',
                'route_pattern' => 'repairs.*',
                'permission' => 'repair.view',
            ],
            [
                'label' => 'Template Maintenance',
                'icon' => 'bi-sliders',
                'route' => 'maintenance-templates.index',
                'route_pattern' => 'maintenance-templates.*',
                'permission' => 'maintenance_template.manage',
            ],
        ],
    ],
    [
        'title' => 'Organisasi & Pengaturan',
        'menus' => [
            [
                'label' => 'Pengguna & Akses',
                'icon' => 'bi-person-fill-gear',
                'permissions' => ['manage_users', 'manage_roles'],
                'children' => [
                    [
                        'label' => 'Users',
                        'icon' => 'bi-person-fill-gear',
                        'route' => 'users.index',
                        'route_pattern' => 'users.*',
                        'permission' => 'manage_users',
                    ],
                    [
                        'label' => 'Roles',
                        'icon' => 'bi-person-fill-check',
                        'route' => 'roles.index',
                        'route_pattern' => 'roles.*',
                        'permission' => 'manage_roles',
                    ],
                ],
            ],
            [
                'label' => 'Organisasi',
                'icon' => 'bi-buildings-fill',
                'permissions' => ['manage_organization_types', 'manage_organization_units'],
                'children' => [
                    [
                        'label' => 'Tipe Organisasi',
                        'icon' => 'bi-diagram-3-fill',
                        'route' => 'organization-types.index',
                        'route_pattern' => 'organization-types.*',
                        'permission' => 'manage_organization_types',
                    ],
                    [
                        'label' => 'Unit Organisasi',
                        'icon' => 'bi-buildings-fill',
                        'route' => 'organization-units.index',
                        'route_pattern' => 'organization-units.*',
                        'permission' => 'manage_organization_units',
                    ],
                ],
            ],
            [
                'label' => 'Pengaturan Sistem',
                'icon' => 'bi-gear-fill',
                'route' => 'settings.index',
                'route_pattern' => 'settings.*',
                'permission' => 'settings.manage',
            ],
            [
                'label' => 'Audit Log',
                'icon' => 'bi-clock-history',
                'route' => 'activity-logs.index',
                'route_pattern' => 'activity-logs.*',
                'permission' => 'view_activity_logs',
            ],
        ],
    ],
];
