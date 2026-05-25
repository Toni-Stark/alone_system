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
            'layout' => '@app/views/layouts/module-admin',
            'menuConfig' => '@app/modules/icp/config/menu.php',
            'bodyClass' => 'module-admin-icp',
            'defaultRoute' => ['/home/rbac/staff/index', 'module_name' => 'icp'],
        ],
    ],
    'defaultMerchantId' => 'default-merchant',
];
