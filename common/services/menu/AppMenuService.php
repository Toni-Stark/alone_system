<?php

namespace app\common\services\menu;

use app\assets\IcpAsset;
use Yii;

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
                'icp' => [
                    'moduleName' => 'icp',
                    'label' => 'ICP',
                    'defaultRoute' => ['/icp/default/index'],
                    'layout' => '@app/views/layouts/module-admin',
                    'assetClass' => IcpAsset::class,
                    'bodyClass' => 'module-admin-icp',
                    'footerText' => 'ICP Platform ICP 管理后台',
                    'brand' => [
                        'label' => 'ICP 管理后台',
                        'shortLabel' => 'ICP',
                        'url' => ['/icp/default/index'],
                        'footer' => 'ICP Platform',
                        'title' => 'ICP Platform',
                    ],
                    'items' => [
                        [
                            'label' => '仪表盘',
                            'icon' => 'fas fa-th-large',
                            'route' => ['/icp/default/index'],
                            'activeRoutes' => [
                                'icp',
                                'icp/default',
                                'icp/default/index',
                            ],
                        ],
                        [
                            'label' => '信安漏覆盖',
                            'icon' => 'fas fa-shield-alt',
                            'items' => [
                                [
                                    'label' => '覆盖核查',
                                    'icon' => 'far fa-circle',
                                    'placeholder' => true,
                                    'activeRoutes' => [
                                        'icp/security/coverage/*',
                                    ],
                                ],
                                [
                                    'label' => '漏覆盖数据',
                                    'icon' => 'far fa-circle',
                                    'route' => ['/icp/infosec-dns/index'],
                                    'activeRoutes' => [
                                        'icp/infosec-dns/*',
                                        'icp/infosec/dns/*',
                                    ],
                                ],
                            ],
                        ],
                        [
                            'label' => '工具集合',
                            'icon' => 'fas fa-toolbox',
                            'items' => [
                                [
                                    'label' => '备案查询',
                                    'icon' => 'far fa-circle',
                                    'route' => ['/icp/tool/icp-query'],
                                    'activeRoutes' => [
                                        'icp/tool/icp-query',
                                        'icp/tool/icp-query/*',
                                        'icp/tool/icp-query-search',
                                    ],
                                ],
                                [
                                    'label' => 'IP 查询',
                                    'icon' => 'far fa-circle',
                                    'route' => ['/icp/tool/ip-query'],
                                    'activeRoutes' => [
                                        'icp/tool/ip-query',
                                        'icp/tool/ip-query/*',
                                    ],
                                ],
                            ],
                        ],
                        [
                            'group' => 'rbac',
                            'label' => '系统管理',
                            'icon' => 'fas fa-user-shield',
                            'items' => [
                                [
                                    'label' => '访问日志',
                                    'icon' => 'far fa-circle',
                                    'route' => ['/icp/system/access-log'],
                                    'activeRoutes' => [
                                        'icp/system/access-log',
                                    ],
                                ],
                                [
                                    'label' => '错误日志',
                                    'icon' => 'far fa-circle',
                                    'route' => ['/icp/system/error-log'],
                                    'activeRoutes' => [
                                        'icp/system/error-log',
                                    ],
                                ],
                                [
                                    'label' => '企微管理',
                                    'icon' => 'far fa-circle',
                                    'placeholder' => true,
                                    'activeRoutes' => [
                                        'icp/system/wecom/*',
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
                'isp' => [
                    'moduleName' => 'isp',
                    'label' => 'ISP',
                    'defaultRoute' => ['/isp/default/index'],
                    'brand' => [
                        'label' => 'ISP 管理后台',
                        'shortLabel' => 'ISP',
                        'url' => ['/isp/default/index'],
                    ],
                    'items' => [
                        [
                            'label' => '仪表盘',
                            'icon' => 'fas fa-th-large',
                            'route' => ['/isp/default/index'],
                            'activeRoutes' => [
                                'isp',
                                'isp/default',
                                'isp/default/index',
                            ],
                        ],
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
        if (!class_exists(Yii::class, false) || Yii::$app === null) {
            return [];
        }

        $params = Yii::$app->params ?? [];
        $configured = $params['applications'] ?? [];

        return is_array($configured) ? $configured : [];
    }

    private static function normalizeModuleName($moduleName): string
    {
        return trim((string)$moduleName, "/ \t\n\r\0\x0B");
    }
}
