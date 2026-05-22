<?php

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';

return [
    'id' => 'icp-platform-web',
    'name' => $params['systemName'],
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'defaultRoute' => 'home/default/index',
    'timeZone' => 'Asia/Shanghai',
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
    ],
    'components' => [
        'request' => [
            'cookieValidationKey' => getenv('ICP_PLATFORM_COOKIE_KEY') ?: 'v0.1-development-cookie-key',
        ],
        'cache' => [
            'class' => 'yii\caching\FileCache',
        ],
        'db' => $db,
        'errorHandler' => [
            'errorAction' => 'home/default/error',
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [
                '' => 'home/default/index',
                'icp' => 'icp/default/index',
                'beian' => 'beian/default/index',
                'api' => 'api/default/index',
            ],
        ],
        'assetManager' => [
            'basePath' => '@webroot/assets',
            'baseUrl' => '@web/assets',
        ],
    ],
    'modules' => [
        'home' => [
            'class' => 'app\modules\home\Module',
        ],
        'icp' => [
            'class' => 'app\modules\icp\Module',
        ],
        'beian' => [
            'class' => 'app\modules\beian\Module',
        ],
        'api' => [
            'class' => 'app\modules\api\Module',
        ],
    ],
    'params' => $params,
];
