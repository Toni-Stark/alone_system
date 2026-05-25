<?php

return [
    'systemName' => 'ICP Platform',
    'version' => 'v0.4',
    'static' => [
        'domain' => '',
    ],
    'visibleApps' => [
        'icp',
        'beian',
    ],
    'rbacModuleContexts' => [
        'icp' => [
            'moduleName' => 'icp',
            'label' => 'ICP',
            'navbarLabel' => 'ICP 管理后台',
            'layout' => '@app/views/layouts/module-admin',
            'menuConfig' => '@app/modules/icp/config/menu.php',
            'bodyClass' => 'module-admin-icp',
            'defaultRoute' => ['/home/rbac/staff/index', 'module_name' => 'icp'],
            'homeLabel' => 'ICP',
            'brand' => [
                'label' => 'ICP 管理后台',
                'shortLabel' => 'ICP',
                'url' => ['/icp/default/index'],
                'footer' => 'ICP Platform',
            ],
            'breadcrumbs' => [
                [
                    'label' => '系统管理',
                    'url' => ['/home/rbac/staff/index', 'module_name' => 'icp'],
                ],
            ],
        ],
    ],
    'defaultMerchantId' => 'default-merchant',
];
