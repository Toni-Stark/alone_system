<?php

use app\common\services\applog\AppLogService;
use app\common\services\auth\StaffIdentity;

defined('YII_DEBUG') or define('YII_DEBUG', false);
defined('YII_ENV') or define('YII_ENV', 'test');

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';
require $root . '/vendor/yiisoft/yii2/Yii.php';

Yii::setAlias('@app', $root);
Yii::$app = null;

$fail = static function (string $message): void {
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
};

$assertSame = static function ($expected, $actual, string $message) use ($fail): void {
    if ($expected !== $actual) {
        $fail($message . ' Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
};

$assertTrue = static function ($actual, string $message) use ($fail): void {
    if ($actual !== true) {
        $fail($message . ' Expected true, got ' . var_export($actual, true));
    }
};

$assertFalse = static function ($actual, string $message) use ($fail): void {
    if ($actual !== false) {
        $fail($message . ' Expected false, got ' . var_export($actual, true));
    }
};

$assertContains = static function (string $needle, string $haystack, string $message) use ($fail): void {
    if (strpos($haystack, $needle) === false) {
        $fail($message . ' Missing ' . var_export($needle, true) . ' in ' . var_export($haystack, true));
    }
};

$assertNotContains = static function (string $needle, string $haystack, string $message) use ($fail): void {
    if ($needle !== '' && strpos($haystack, $needle) !== false) {
        $fail($message . ' Unexpected sensitive value leaked.');
    }
};

$sensitiveValues = [
    'password' => str_repeat('p', 12),
    'accessToken' => str_repeat('t', 16),
    'csrf' => str_repeat('c', 16),
    'signature' => str_repeat('s', 16),
    'apiKey' => str_repeat('k', 16),
];

$filtered = AppLogService::filterSensitive([
    'Password' => $sensitiveValues['password'],
    'profile' => [
        'name' => 'visible-name',
        'access_token' => $sensitiveValues['accessToken'],
        'nested' => [
            'csrf_param' => $sensitiveValues['csrf'],
            'signature' => $sensitiveValues['signature'],
            'long_note' => str_repeat('A', 360),
        ],
    ],
    'api_key' => $sensitiveValues['apiKey'],
    'message' => 'token=' . $sensitiveValues['accessToken'] . ' password=' . $sensitiveValues['password'],
]);

$assertSame('[FILTERED]', $filtered['Password'], 'Password should be FILTERED.');
$assertSame('[FILTERED]', $filtered['profile']['access_token'], 'access_token should be FILTERED.');
$assertSame('[FILTERED]', $filtered['profile']['nested']['csrf_param'], 'csrf should be FILTERED.');
$assertSame('[FILTERED]', $filtered['profile']['nested']['signature'], 'signature should be FILTERED.');
$assertSame('[FILTERED]', $filtered['api_key'], 'api key should be FILTERED.');
$assertContains('token=[FILTERED]', $filtered['message'], 'Sensitive text token should be FILTERED.');
$assertContains('password=[FILTERED]', $filtered['message'], 'Sensitive text password should be FILTERED.');
$assertSame(300, strlen($filtered['profile']['nested']['long_note']), 'Nested long value should truncate to 300 bytes.');

$filteredJson = AppLogService::stableJson($filtered);
$assertContains('"Password":"[FILTERED]"', $filteredJson, 'Filtered JSON should keep the replacement marker.');
foreach ($sensitiveValues as $value) {
    $assertNotContains($value, $filteredJson, 'Filtered JSON must not expose secret-like input.');
}

$jsonA = AppLogService::stableJson([
    'b' => 2,
    'list' => [
        ['b' => 2, 'a' => 1],
    ],
    'a' => [
        'z' => 1,
        'm' => 2,
    ],
]);
$jsonB = AppLogService::stableJson([
    'a' => [
        'm' => 2,
        'z' => 1,
    ],
    'b' => 2,
    'list' => [
        ['a' => 1, 'b' => 2],
    ],
]);
$assertSame('{"a":{"m":2,"z":1},"b":2,"list":[{"a":1,"b":2}]}', $jsonA, 'stableJson should sort associative array keys.');
$assertSame($jsonA, $jsonB, 'Array parameters should produce stable JSON regardless of input key order.');
$assertSame('abcde', AppLogService::truncate('abcdefghi', 5), 'Explicit truncate helper should cap long text.');

$assertTrue(AppLogService::shouldIgnore('home/user/login', ''), 'shouldIgnore should skip login route.');
$assertTrue(AppLogService::shouldIgnore('', '/admin/log/index'), 'shouldIgnore should skip log paths.');
$assertTrue(AppLogService::shouldIgnore('', '/home/default/menu'), 'shouldIgnore should skip menu path.');
$assertFalse(AppLogService::shouldIgnore('company/inquiry/index', '/company/inquiry/index'), 'shouldIgnore should allow protected Company backend routes.');
$assertFalse(AppLogService::shouldIgnore('home/company/rbac/staff/index', '/home/company/rbac/staff/index'), 'shouldIgnore should allow Company RBAC routes.');

try {
    $_GET = [
        'page' => '1',
        'token' => $sensitiveValues['accessToken'],
    ];
    $_POST = [
        'name' => 'rbac smoke staff',
        'sign' => $sensitiveValues['signature'],
    ];
    $_COOKIE = [
        'staff_auth' => str_repeat('a', 16),
    ];
    $_SERVER['REQUEST_URI'] = '/home/company/rbac/staff/index';
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['HTTP_USER_AGENT'] = 'AppLogServiceSmoke';
    $_SERVER['REMOTE_ADDR'] = '127.0.0.1';

    $identity = new StaffIdentity([
        'uid' => 9001,
        'merchant_id' => 7001,
        'current_app_id' => 1,
        'login_name' => 'applog_service_smoke',
        'nickname' => 'AppLog Smoke',
        'available_apps' => [
            [
                'app_id' => 1,
                'module' => 'company',
                'label' => 'Company',
                'homeUrl' => '/company/inquiry/index',
            ],
        ],
        'permissions' => [
            'home/company/rbac/staff/index',
        ],
    ]);

    $accessSaved = AppLogService::addStaffAccessLog($identity, 1);
} catch (Throwable $e) {
    $fail('addStaffAccessLog should not throw for Company RBAC access when DB/app components are unavailable: ' . $e->getMessage());
}

$assertFalse($accessSaved, 'Missing app/db access save path should return false without an uncaught exception.');

try {
    $_GET = [
        'page' => '1',
        'token' => $sensitiveValues['accessToken'],
    ];
    $_POST = [
        'comment' => str_repeat('B', 360),
        'sign' => $sensitiveValues['signature'],
    ];
    $_COOKIE = [
        'auth_smoke' => str_repeat('a', 16),
    ];
    $_SERVER['REQUEST_URI'] = '/home/default/error';
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['HTTP_USER_AGENT'] = 'AppLogServiceSmoke';
    $_SERVER['REMOTE_ADDR'] = '127.0.0.1';

    $saved = AppLogService::addErrLog('smoke', 'save failure smoke token=' . $sensitiveValues['accessToken'], 0);
} catch (Throwable $e) {
    $fail('addErrLog should not throw when DB/app components are unavailable: ' . $e->getMessage());
}

$assertFalse($saved, 'Missing app/db save path should return false without an uncaught exception.');

echo 'AppLogService smoke passed.' . PHP_EOL;
