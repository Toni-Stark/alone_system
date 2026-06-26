<?php

namespace app\common\services\menu;

use app\assets\ModuleAdminAsset;
use app\common\services\AppService;

class AppMenuService
{
    private static ?array $config = null;
    private static ?array $applications = null;

    public static function config(): array
    {
        if (self::$config !== null) {
            return self::$config;
        }

        return self::$config = [
            'groups' => [
                'rbac' => [
                    'activeRoutes' => [
                        'home/{module}/rbac/*',
                    ],
                    'items' => [
                        [
                            'label' => 'Departments',
                            'icon' => 'far fa-circle',
                            'route' => ['/home/rbac/department/index'],
                            'activeRoutes' => [
                                'home/{module}/rbac/department/*',
                            ],
                        ],
                        [
                            'label' => 'Staff Members',
                            'icon' => 'far fa-circle',
                            'route' => ['/home/rbac/staff/index'],
                            'activeRoutes' => [
                                'home/{module}/rbac/staff/*',
                            ],
                        ],
                        [
                            'label' => 'Roles',
                            'icon' => 'far fa-circle',
                            'route' => ['/home/rbac/role/index'],
                            'activeRoutes' => [
                                'home/{module}/rbac/role/*',
                            ],
                        ],
                        [
                            'label' => 'Permissions',
                            'icon' => 'far fa-circle',
                            'route' => ['/home/rbac/action/index'],
                            'activeRoutes' => [
                                'home/{module}/rbac/action/*',
                            ],
                        ],
                        [
                            'label' => 'Role Auth',
                            'icon' => 'far fa-circle',
                            'route' => ['/home/rbac/auth/index'],
                            'activeRoutes' => [
                                'home/{module}/rbac/auth/*',
                            ],
                        ],
                    ],
                ],
            ],
            'modules' => [
                'company' => [
                    'moduleName' => 'company',
                    'label' => 'Company',
                    'defaultRoute' => ['/company/inquiry/index'],
                    'layout' => '@app/views/layouts/module-admin',
                    'assetClass' => ModuleAdminAsset::class,
                    'bodyClass' => 'module-admin-company',
                    'footerText' => 'Company',
                    'brand' => [
                        'label' => 'Company',
                        'shortLabel' => 'Company',
                        'url' => ['/company/inquiry/index'],
                        'footer' => 'Company',
                        'title' => 'Company',
                    ],
                    'items' => [
                        [
                            'label' => 'Homepage',
                            'icon' => 'fas fa-home',
                            'activeRoutes' => [
                                'company/homepage/*',
                                'company/case/*',
                            ],
                            'items' => [
                                [
                                    'label' => 'Banners',
                                    'icon' => 'far fa-circle',
                                    'route' => ['/company/homepage/banner'],
                                    'activeRoutes' => ['company/homepage/*'],
                                ],
                                [
                                    'label' => 'Client Cases',
                                    'icon' => 'far fa-circle',
                                    'route' => ['/company/case/index'],
                                    'activeRoutes' => ['company/case/*'],
                                ],
                                [
                                    'label' => 'Factory Info',
                                    'icon' => 'far fa-circle',
                                    'route' => ['/company/homepage/factory'],
                                    'activeRoutes' => [],
                                ],
                            ],
                        ],
                        [
                            'label' => 'Products',
                            'icon' => 'fas fa-box',
                            'activeRoutes' => [
                                'company/product-category/*',
                                'company/product/*',
                            ],
                            'items' => [
                                [
                                    'label' => 'Categories',
                                    'icon' => 'far fa-circle',
                                    'route' => ['/company/product-category/index'],
                                    'activeRoutes' => ['company/product-category/*'],
                                ],
                                [
                                    'label' => 'Product List',
                                    'icon' => 'far fa-circle',
                                    'route' => ['/company/product/index'],
                                    'activeRoutes' => ['company/product/*'],
                                ],
                            ],
                        ],
                        [
                            'label' => 'Inquiries',
                            'icon' => 'fas fa-envelope',
                            'route' => ['/company/inquiry/index'],
                            'activeRoutes' => ['company/inquiry/*'],
                        ],
                        [
                            'label' => 'Settings',
                            'icon' => 'fas fa-cog',
                            'activeRoutes' => ['company/settings/*'],
                            'items' => [
                                [
                                    'label' => 'Contact & Footer',
                                    'icon' => 'far fa-circle',
                                    'route' => ['/company/settings/contact-footer'],
                                    'activeRoutes' => ['company/settings/contact-footer'],
                                ],
                            ],
                        ],
                        [
                            'group' => 'rbac',
                            'label' => 'Staff',
                            'icon' => 'fas fa-users',
                        ],
                    ],
                ],
            ],
        ];
    }

    public static function groups(): array
    {
        $groups = self::config()['groups'] ?? [];

        return is_array($groups) ? $groups : [];
    }

    public static function group($name): array
    {
        $name = trim((string)$name);
        if ($name === '') {
            return [];
        }

        $group = self::groups()[$name] ?? [];

        return is_array($group) ? $group : [];
    }

    public static function modules(): array
    {
        $modules = self::config()['modules'] ?? [];

        return is_array($modules) ? $modules : [];
    }

    public static function module($moduleName): array
    {
        $moduleName = self::normalizeModuleName($moduleName);
        if ($moduleName === '') {
            return [];
        }

        $module = self::modules()[$moduleName] ?? [];

        return is_array($module) ? $module : [];
    }

    public static function moduleItems($moduleName): array
    {
        $items = self::module($moduleName)['items'] ?? [];

        return is_array($items) ? $items : [];
    }

    public static function applications(): array
    {
        if (self::$applications !== null) {
            return self::$applications;
        }

        $configured = self::rawApplications();
        if ($configured === []) {
            return self::$applications = [];
        }

        $apps = [];
        foreach ($configured as $key => $config) {
            if (!is_array($config)) {
                continue;
            }

            $appId = (int)($config['app_id'] ?? (is_numeric($key) ? $key : 0));
            if ($appId <= 0) {
                continue;
            }

            $config['app_id'] = $appId;
            $apps[$appId] = $config;
        }

        ksort($apps);

        return self::$applications = $apps;
    }

    public static function application($appId): ?array
    {
        $appId = (int)$appId;
        if ($appId <= 0) {
            return null;
        }

        return self::applications()[$appId] ?? null;
    }

    private static function rawApplications(): array
    {
        $configured = AppService::applications();

        return is_array($configured) ? $configured : [];
    }

    private static function normalizeModuleName($moduleName): string
    {
        return trim((string)$moduleName, "/ \t\n\r\0\x0B");
    }
}
