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
                    'label' => '核验管理',
                    'icon' => 'fas fa-clipboard-check',
                    'items' => [
                        [
                            'label' => '基础核验管理',
                            'icon' => 'far fa-circle',
                            'placeholder' => true,
                            'activeRoutes' => [
                                'icp/verification/basic/*',
                            ],
                        ],
                        [
                            'label' => '出口带宽核验管理',
                            'icon' => 'far fa-circle',
                            'placeholder' => true,
                            'activeRoutes' => [
                                'icp/verification/bandwidth/*',
                            ],
                        ],
                        [
                            'label' => 'APP 核验',
                            'icon' => 'far fa-circle',
                            'placeholder' => true,
                            'activeRoutes' => [
                                'icp/verification/app/*',
                            ],
                        ],
                        [
                            'label' => '核验统计',
                            'icon' => 'far fa-circle',
                            'placeholder' => true,
                            'activeRoutes' => [
                                'icp/verification/statistics/*',
                            ],
                        ],
                        [
                            'label' => '报告管理',
                            'icon' => 'far fa-circle',
                            'placeholder' => true,
                            'activeRoutes' => [
                                'icp/verification/report/*',
                            ],
                        ],
                    ],
                ],
                [
                    'label' => '核验设置',
                    'icon' => 'fas fa-cogs',
                    'items' => [
                        [
                            'label' => '基础核验设置',
                            'icon' => 'far fa-circle',
                            'placeholder' => true,
                            'activeRoutes' => [
                                'icp/verification/setting/basic/*',
                            ],
                        ],
                        [
                            'label' => '出口带宽核验设置',
                            'icon' => 'far fa-circle',
                            'placeholder' => true,
                            'activeRoutes' => [
                                'icp/verification/setting/bandwidth/*',
                            ],
                        ],
                    ],
                ],
                [
                    'label' => '违规管理',
                    'icon' => 'fas fa-exclamation-triangle',
                    'items' => [
                        [
                            'label' => '基础违规管理',
                            'icon' => 'far fa-circle',
                            'placeholder' => true,
                            'activeRoutes' => [
                                'icp/violation/basic/*',
                            ],
                        ],
                        [
                            'label' => '出口带宽违规管理',
                            'icon' => 'far fa-circle',
                            'placeholder' => true,
                            'activeRoutes' => [
                                'icp/violation/bandwidth/*',
                            ],
                        ],
                    ],
                ],
                [
                    'label' => '数据管理',
                    'icon' => 'fas fa-database',
                    'items' => [
                        [
                            'label' => '基础数据管理',
                            'icon' => 'far fa-circle',
                            'placeholder' => true,
                            'activeRoutes' => [
                                'icp/data/basic/*',
                            ],
                        ],
                        [
                            'label' => '域名数据管理',
                            'icon' => 'far fa-circle',
                            'placeholder' => true,
                            'activeRoutes' => [
                                'icp/data/domain/*',
                            ],
                        ],
                        [
                            'label' => '核验信息查询',
                            'icon' => 'far fa-circle',
                            'placeholder' => true,
                            'activeRoutes' => [
                                'icp/data/query/*',
                            ],
                        ],
                        [
                            'label' => '核验数据导出',
                            'icon' => 'far fa-circle',
                            'placeholder' => true,
                            'activeRoutes' => [
                                'icp/data/export/*',
                            ],
                        ],
                    ],
                ],
                [
                    'label' => '未备案管理',
                    'icon' => 'fas fa-search-minus',
                    'items' => [
                        [
                            'label' => '未备案网站',
                            'icon' => 'far fa-circle',
                            'placeholder' => true,
                            'activeRoutes' => [
                                'icp/unregistered/site/*',
                            ],
                        ],
                        [
                            'label' => '未备案域名',
                            'icon' => 'far fa-circle',
                            'placeholder' => true,
                            'activeRoutes' => [
                                'icp/unregistered/domain/*',
                            ],
                        ],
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
                            'label' => '缺口清单',
                            'icon' => 'far fa-circle',
                            'placeholder' => true,
                            'activeRoutes' => [
                                'icp/security/gap/*',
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
                            'placeholder' => true,
                            'activeRoutes' => [
                                'icp/tool/icp-query/*',
                            ],
                        ],
                        [
                            'label' => 'IP 查询',
                            'icon' => 'far fa-circle',
                            'placeholder' => true,
                            'activeRoutes' => [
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
        'beian' => [
            'moduleName' => 'beian',
            'label' => '备案',
            'defaultRoute' => ['/beian/default/index'],
            'brand' => [
                'label' => '备案管理后台',
                'shortLabel' => '备案',
                'url' => ['/beian/default/index'],
            ],
            'items' => [
                [
                    'label' => '仪表盘',
                    'icon' => 'fas fa-th-large',
                    'route' => ['/beian/default/index'],
                    'activeRoutes' => [
                        'beian',
                        'beian/default',
                        'beian/default/index',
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
