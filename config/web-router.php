<?php

$pagePublicRoutes = [
    'home/user/login',
    'home/user/captcha',
    'home/user/wechat-open-config',
    'home/user/wechat-open-callback',
    'home/user/logout',
    'home/default/error',
];

$companyPagePublicRoutes = [
    'company/default/index',
    'company/default/products',
    'company/default/product-detail',
    'company/default/factory',
    'company/default/cases',
    'company/default/kitchen-cabinet',
    'company/default/furniture-bedroom',
    'company/default/furniture-dining',
    'company/default/furniture-living',
];

$pagePublicRoutes = array_merge($pagePublicRoutes, $companyPagePublicRoutes);

$publicRoutes = $pagePublicRoutes;

$jsonPublicRoutes = [
    'company/inquiry/create',
];

$homeRules = [
    '' => 'company/default/index',
    'admin' => 'home/default/application',
    'home/user/login' => 'home/user/login',
    'home/user/captcha' => 'home/user/captcha',
    'home/user/wechat-open-config' => 'home/user/wechat-open-config',
    'home/user/wechat-open-callback' => 'home/user/wechat-open-callback',
    'home/user/profile' => 'home/user/profile',
    'home/user/wechat-open-bind-config' => 'home/user/wechat-open-bind-config',
    'home/user/wechat-open-bind-callback' => 'home/user/wechat-open-bind-callback',
    'home/user/wechat-open-unbind' => 'home/user/wechat-open-unbind',
    'home/user/logout' => 'home/user/logout',
    'home/default/application' => 'home/default/application',
    'home/default/forbidden' => 'home/default/forbidden',
];

$companyRules = [
    'company' => 'company/default/index',
    'company/default/index' => 'company/default/index',
    'company/default/products' => 'company/default/products',
    'company/default/product-detail' => 'company/default/product-detail',
    'company/default/factory' => 'company/default/factory',
    'company/default/cases' => 'company/default/cases',
    'company/default/kitchen-cabinet' => 'company/default/kitchen-cabinet',
    'company/default/furniture-bedroom' => 'company/default/furniture-bedroom',
    'company/default/furniture-dining' => 'company/default/furniture-dining',
    'company/default/furniture-living' => 'company/default/furniture-living',
    'POST company/inquiry/create' => 'company/inquiry/create',
];

$rbacRules = [
    'home/<module_name>/rbac/<controller>/<action>' => 'home/rbac/<controller>/<action>',
];

$rules = $homeRules
    + $companyRules
    + $rbacRules;

return [
    'components' => [
        'globalLoginGuard' => [
            'class' => 'app\\common\\components\\GlobalLoginGuard',
            'publicRoutes' => $publicRoutes,
            'publicPrefixes' => [],
            'jsonPublicRoutes' => $jsonPublicRoutes,
        ],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => $rules,
        ],
    ],
];
