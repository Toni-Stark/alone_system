<?php

return [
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
];
