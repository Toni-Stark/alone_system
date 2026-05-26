<?php

use app\common\helpers\rbac\RouteContextHelper;

defined('YII_DEBUG') or define('YII_DEBUG', false);
defined('YII_ENV') or define('YII_ENV', 'test');

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';
require $root . '/vendor/yiisoft/yii2/Yii.php';

$config = require $root . '/config/web.php';
$config['components']['request']['scriptFile'] = $root . '/web/index.php';
$config['components']['request']['scriptUrl'] = '/index.php';
new yii\web\Application($config);

$fail = static function (string $message): void {
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
};

$assertSame = static function ($expected, $actual, string $message) use ($fail): void {
    if ($expected !== $actual) {
        $fail($message . ' Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
};

$assertNull = static function ($actual, string $message) use ($fail): void {
    if ($actual !== null) {
        $fail($message . ' Expected null, got ' . var_export($actual, true));
    }
};

$assertSame('icp', RouteContextHelper::extractModuleNameFromPath('/home/icp/rbac/staff/index'), 'ICP path module extraction failed.');
$assertSame('isp', RouteContextHelper::extractModuleNameFromPath('home/isp/rbac/action/index'), 'ISP path module extraction failed.');
$assertNull(RouteContextHelper::extractModuleNameFromPath('/home/rbac/staff/index'), 'Legacy RBAC path must not resolve a module.');
$assertSame(true, RouteContextHelper::isLegacyRbacPath('/home/rbac/staff/index'), 'Legacy RBAC path detection failed.');

Yii::$app->request->setPathInfo('home/isp/rbac/role/index');
$assertSame('isp', RouteContextHelper::resolveModuleName(), 'Request path module resolution failed.');
$assertSame('icp', RouteContextHelper::resolveModuleName('icp'), 'Explicit module resolution failed.');
$assertNull(RouteContextHelper::resolveModuleName('missing-module'), 'Unknown modules must be rejected.');

$icpRoute = RouteContextHelper::rbacRoute('/home/rbac/staff/index', 'icp');
$assertSame('/home/rbac/staff/index', $icpRoute[0] ?? null, 'ICP RBAC route name changed.');
$assertSame('icp', $icpRoute[RouteContextHelper::MODULE_PARAM] ?? null, 'ICP RBAC route did not inject module_name.');

$ispRoute = RouteContextHelper::rbacRoute(['/home/rbac/auth/index', 'id' => 7], 'isp', ['page' => 2]);
$assertSame('/home/rbac/auth/index', $ispRoute[0] ?? null, 'ISP RBAC route name changed.');
$assertSame('isp', $ispRoute[RouteContextHelper::MODULE_PARAM] ?? null, 'ISP RBAC route did not inject module_name.');
$assertSame(7, $ispRoute['id'] ?? null, 'RBAC route array parameters were not preserved.');
$assertSame(2, $ispRoute['page'] ?? null, 'RBAC route extra parameters were not merged.');

echo "RouteContextHelper smoke passed.\n";
