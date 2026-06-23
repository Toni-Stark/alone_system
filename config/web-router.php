<?php

$pagePublicRoutes = [
    'home/user/login',
    'home/user/captcha',
    'home/user/wechat-open-config',
    'home/user/wechat-open-callback',
    'home/user/logout',
    'home/default/error',
];

$publicRoutes = $pagePublicRoutes;

$jsonPublicRoutes = [];

$homeRules = [
    '' => 'home/default/application',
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
