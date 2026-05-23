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

return [
    'id' => 'icp-platform-console',
    'name' => $params['systemName'],
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'controllerNamespace' => 'app\\commands',
    'timeZone' => 'Asia/Shanghai',
    'aliases' => [
        '@common' => '@app/common',
    ],
    'components' => array_replace_recursive([
        'cache' => [
            'class' => 'yii\\caching\\FileCache',
        ],
        'log' => [
            'targets' => [
                [
                    'class' => 'yii\\log\\FileTarget',
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
    ], $dbComponents),
    'params' => $params,
];
