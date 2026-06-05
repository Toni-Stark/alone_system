<?php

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

$rbacRules = [
    'home/<module_name>/rbac/<controller>/<action>' => 'home/rbac/<controller>/<action>',
];

$icpCompatibilityRules = [
    'icp' => 'icp/default/index',
    'icp/infosec/dns/<action>' => 'icp/infosec-dns/<action>',
    'icp/infosec-dns/verify-iframe' => 'icp/infosec-dns/verify-iframe',
];

$infosecPluginRules = [
    'GET,POST icp/infosec-dns/plugin-task' => 'icp/infosec-dns/plugin-task',
    'POST icp/infosec-dns/plugin-result' => 'icp/infosec-dns/plugin-result',
];

$icpRules = $icpCompatibilityRules
    + $infosecPluginRules
    + [
        'icp/infosec-dns/<action>' => 'icp/infosec-dns/<action>',
    ];

$moduleRules = [
    'isp' => 'isp/default/index',
];

$apiRules = [
    'POST api/infosec/received' => 'api/infosec/received',
    'GET,POST api/infosec/result' => 'api/infosec/result',
    'POST api/icp/infosec/received' => 'api/infosec/received',
    'GET,POST api/icp/infosec/result' => 'api/infosec/result',
    'GET,POST api/icp/violation/info-sec-dns-sync' => 'api/infosec/info-sec-dns-sync',
];

$defaultModuleRules = [
    'api' => 'api/default/index',
];

return $homeRules
    + $rbacRules
    + $icpRules
    + $moduleRules
    + $apiRules
    + $defaultModuleRules;
