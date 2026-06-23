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
                            'label' => '部门管理',
                            'icon' => 'far fa-circle',
                            'route' => ['/home/rbac/department/index'],
                            'activeRoutes' => [
                                'home/{module}/rbac/department/*',
                            ],
                        ],
                        [
                            'label' => '员工管理',
                            'icon' => 'far fa-circle',
                            'route' => ['/home/rbac/staff/index'],
                            'activeRoutes' => [
                                'home/{module}/rbac/staff/*',
                            ],
                        ],
                        [
                            'label' => '岗位管理',
                            'icon' => 'far fa-circle',
                            'route' => ['/home/rbac/role/index'],
                            'activeRoutes' => [
                                'home/{module}/rbac/role/*',
                            ],
                        ],
                        [
                            'label' => '权限管理',
                            'icon' => 'far fa-circle',
                            'route' => ['/home/rbac/action/index'],
                            'activeRoutes' => [
                                'home/{module}/rbac/action/*',
                            ],
                        ],
                        [
                            'label' => '岗位授权',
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
                    'defaultRoute' => ['/company/default/index'],
                    'layout' => '@app/views/layouts/module-admin',
                    'assetClass' => ModuleAdminAsset::class,
                    'bodyClass' => 'module-admin-company',
                    'footerText' => 'Company',
                    'brand' => [
                        'label' => 'Company',
                        'shortLabel' => 'Company',
                        'url' => ['/company/default/index'],
                        'footer' => 'Company',
                        'title' => 'Company',
                    ],
                    'items' => [
                        [
                            'group' => 'rbac',
                            'label' => '系统管理',
                            'icon' => 'fas fa-user-shield',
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
