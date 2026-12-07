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
                'route_pattern' => 'assets.index',
                'permission' => 'asset.view',
            ],
            [
                'label' => 'Aset Saya',
                'icon' => 'bi-person-badge',
                'route' => 'assets.mine',
                'route_pattern' => 'assets.mine',
                'permission' => 'asset.mine',
            ],
            [
                'label' => 'Jenis Perangkat',
                'icon' => 'bi-hdd-stack',
                'route' => 'device-types.index',
                'route_pattern' => 'device-types.*',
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
                'label' => 'Template Maintenance',
                'icon' => 'bi-sliders',
                'route' => 'maintenance-templates.index',
                'route_pattern' => 'maintenance-templates.*',
                'permission' => 'maintenance_template.manage',
            ],
        ],
    ],
    [
        'title' => 'Pengaturan',
        'menus' => [
              [
                'label' => 'Pengguna',
                'icon' => 'bi-people-fill',
                'route' => 'directory-users.index',
                'route_pattern' => 'directory-users.*',
                'permission' => 'master.view',
            ],
            [
                'label' => 'Roles & Hak Akses',
                'icon' => 'bi-person-fill-gear',
                'permissions' => ['manage_roles'],
                'route' => 'roles.index',
                // 'children' => [
                //     [
                //         'label' => 'Roles',
                //         'icon' => 'bi-person-fill-check',
                //         'route' => 'roles.index',
                //         'route_pattern' => 'roles.*',
                //         'permission' => 'manage_roles',
                //     ],
                // ],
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
