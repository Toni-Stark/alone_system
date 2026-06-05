<?php

$params = require __DIR__ . '/params.php';
$paramsLocalFile = __DIR__ . '/params-local.php';
if (is_file($paramsLocalFile)) {
    $params = array_replace_recursive($params, require $paramsLocalFile);
}

$dbConfig = require __DIR__ . '/db.php';
$dbLocalFile = __DIR__ . '/db-local.php';
if (is_file($dbLocalFile)) {
    $dbConfig = array_replace_recursive($dbConfig, require $dbLocalFile);
}
$dbComponents = $dbConfig['components'] ?? [];

$config = [
    'id' => 'icp-platform-web',
    'name' => $params['systemName'],
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log', 'globalLoginGuard'],
    'defaultRoute' => 'home/default/application',
    'timeZone' => 'Asia/Shanghai',
    'aliases' => [
        '@common' => '@app/common',
        '@bower' => '@vendor/yidas/yii2-bower-asset/bower',
    ],
    'components' => array_replace_recursive([
        'request' => [
            'cookieValidationKey' => getenv('ICP_PLATFORM_COOKIE_KEY')
                ?: ($params['cookieValidationKey'] ?? (YII_ENV_DEV ? 'v0.1-development-cookie-key' : '')),
        ],
        'staffAuth' => [
            'class' => 'app\\common\\components\\StaffAuthComponent',
            'loginUrl' => ['/home/user/login'],
            'forbiddenUrl' => ['/home/default/forbidden'],
            'applicationUrl' => ['/home/default/application'],
            'authCookieName' => $params['auth']['authCookieName'],
            'captchaCookieName' => $params['auth']['captchaCookieName'],
            'applicationCookieName' => $params['auth']['applicationCookieName'],
            'authTokenSalt' => $params['auth']['authTokenSalt'],
            'tokenExpire' => $params['auth']['tokenExpire'],
            'rememberExpire' => $params['auth']['rememberExpire'],
            'captchaExpire' => $params['auth']['captchaExpire'],
        ],
        'globalLoginGuard' => [
            'class' => 'app\\common\\components\\GlobalLoginGuard',
            'publicRoutes' => $params['auth']['publicRoutes'],
            'jsonPublicRoutes' => \app\modules\icp\controllers\BaseController::jsonPublicRoutes(),
        ],
        'cache' => [
            'class' => 'yii\\caching\\FileCache',
        ],
        'errorHandler' => [
            'errorAction' => 'home/default/error',
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => 'yii\\log\\FileTarget',
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [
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
                'home/<module_name>/rbac/<controller>/<action>' => 'home/rbac/<controller>/<action>',
                'icp' => 'icp/default/index',
                'icp/infosec/dns/<action>' => 'icp/infosec-dns/<action>',
                'icp/infosec-dns/verify-iframe' => 'icp/infosec-dns/verify-iframe',
                'GET,POST icp/infosec-dns/plugin-task' => 'icp/infosec-dns/plugin-task',
                'POST icp/infosec-dns/plugin-result' => 'icp/infosec-dns/plugin-result',
                'icp/infosec-dns/<action>' => 'icp/infosec-dns/<action>',
                'isp' => 'isp/default/index',
                'POST api/infosec/received' => 'api/infosec/received',
                'GET,POST api/infosec/result' => 'api/infosec/result',
                'POST api/icp/infosec/received' => 'api/infosec/received',
                'GET,POST api/icp/infosec/result' => 'api/infosec/result',
                'GET,POST api/icp/violation/info-sec-dns-sync' => 'api/infosec/info-sec-dns-sync',
                'api' => 'api/default/index',
            ],
        ],
        'assetManager' => [
            'basePath' => '@webroot/assets',
            'baseUrl' => '@web/assets',
        ],
    ], $dbComponents),
    'modules' => [
        'home' => [
            'class' => 'app\\modules\\home\\Module',
        ],
        'icp' => [
            'class' => 'app\\modules\\icp\\Module',
        ],
        'isp' => [
            'class' => 'app\modules\isp\Module',
        ],
        'api' => [
            'class' => 'app\\modules\\api\\Module',
        ],
    ],
    'params' => $params,
];

if (YII_ENV_DEV && class_exists('yii\\gii\\Module')) {
    $allowedIPs = getenv('ICP_PLATFORM_GII_ALLOWED_IPS');
    $allowedIPs = $allowedIPs ? preg_split('/\\s*,\\s*/', $allowedIPs, -1, PREG_SPLIT_NO_EMPTY) : [
        '127.0.0.1',
        '::1',
        '10.*.*.*',
        '172.16.*.*',
        '172.17.*.*',
        '172.18.*.*',
        '172.19.*.*',
        '172.20.*.*',
        '172.21.*.*',
        '172.22.*.*',
        '172.23.*.*',
        '172.24.*.*',
        '172.25.*.*',
        '172.26.*.*',
        '172.27.*.*',
        '172.28.*.*',
        '172.29.*.*',
        '172.30.*.*',
        '172.31.*.*',
        '192.168.*.*',
    ];

    $config['bootstrap'][] = 'gii';
    $config['modules']['gii'] = [
        'class' => 'yii\\gii\\Module',
        'allowedIPs' => $allowedIPs,
    ];
}

return $config;
