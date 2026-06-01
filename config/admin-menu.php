<?php

use app\assets\IcpAsset;

return [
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
                    'label' => '角色管理',
                    'icon' => 'far fa-circle',
                    'route' => ['/home/rbac/role/index'],
                    'activeRoutes' => [
                        'home/{module}/rbac/role/*',
                    ],
                ],
                [
                    'label' => '资源管理',
                    'icon' => 'far fa-circle',
                    'route' => ['/home/rbac/action/index'],
                    'activeRoutes' => [
                        'home/{module}/rbac/action/*',
                    ],
                ],
                [
                    'label' => '角色授权',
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
                        [
                            'label' => '机构查询',
                            'icon' => 'far fa-circle',
                            'placeholder' => true,
                            'activeRoutes' => [
                                'icp/tool/org-query/*',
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
                            'label' => '操作日志',
                            'icon' => 'far fa-circle',
                            'placeholder' => true,
                            'activeRoutes' => [
                                'icp/system/operation-log/*',
                            ],
                        ],
                        [
                            'label' => '登录日志',
                            'icon' => 'far fa-circle',
                            'placeholder' => true,
                            'activeRoutes' => [
                                'icp/system/login-log/*',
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
