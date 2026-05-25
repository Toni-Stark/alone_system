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
$assertSame('beian', RouteContextHelper::extractModuleNameFromPath('home/beian/rbac/action/index'), 'Beian path module extraction failed.');
$assertNull(RouteContextHelper::extractModuleNameFromPath('/home/rbac/staff/index'), 'Legacy RBAC path must not resolve a module.');
$assertSame(true, RouteContextHelper::isLegacyRbacPath('/home/rbac/staff/index'), 'Legacy RBAC path detection failed.');

Yii::$app->request->setPathInfo('home/beian/rbac/role/index');
$assertSame('beian', RouteContextHelper::resolveModuleName(), 'Request path module resolution failed.');
$assertSame('icp', RouteContextHelper::resolveModuleName('icp'), 'Explicit module resolution failed.');
$assertNull(RouteContextHelper::resolveModuleName('missing-module'), 'Unknown modules must be rejected.');

$icpRoute = RouteContextHelper::rbacRoute('/home/rbac/staff/index', 'icp');
$assertSame('/home/rbac/staff/index', $icpRoute[0] ?? null, 'ICP RBAC route name changed.');
$assertSame('icp', $icpRoute[RouteContextHelper::MODULE_PARAM] ?? null, 'ICP RBAC route did not inject module_name.');

$beianRoute = RouteContextHelper::rbacRoute(['/home/rbac/auth/index', 'id' => 7], 'beian', ['page' => 2]);
$assertSame('/home/rbac/auth/index', $beianRoute[0] ?? null, 'Beian RBAC route name changed.');
$assertSame('beian', $beianRoute[RouteContextHelper::MODULE_PARAM] ?? null, 'Beian RBAC route did not inject module_name.');
$assertSame(7, $beianRoute['id'] ?? null, 'RBAC route array parameters were not preserved.');
$assertSame(2, $beianRoute['page'] ?? null, 'RBAC route extra parameters were not merged.');

echo "RouteContextHelper smoke passed.\n";
