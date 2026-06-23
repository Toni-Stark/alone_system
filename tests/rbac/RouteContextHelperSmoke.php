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

$assertSame('company', RouteContextHelper::extractModuleNameFromPath('/home/company/rbac/staff/index'), 'Company path module extraction failed.');
$assertNull(RouteContextHelper::extractModuleNameFromPath('/home/rbac/staff/index'), 'Legacy RBAC path must not resolve a module.');
$assertSame(true, RouteContextHelper::isLegacyRbacPath('/home/rbac/staff/index'), 'Legacy RBAC path detection failed.');

Yii::$app->request->setPathInfo('home/company/rbac/role/index');
$assertSame('company', RouteContextHelper::resolveModuleName(), 'Request path module resolution failed.');
$assertSame('company', RouteContextHelper::resolveModuleName('company'), 'Explicit module resolution failed.');
$assertNull(RouteContextHelper::resolveModuleName('missing-module'), 'Unknown modules must be rejected.');

$companyStaffRoute = RouteContextHelper::rbacRoute('/home/rbac/staff/index', 'company');
$assertSame('/home/rbac/staff/index', $companyStaffRoute[0] ?? null, 'Company staff RBAC route name changed.');
$assertSame('company', $companyStaffRoute[RouteContextHelper::MODULE_PARAM] ?? null, 'Company staff RBAC route did not inject module_name.');

$companyAuthRoute = RouteContextHelper::rbacRoute(['/home/rbac/auth/index', 'id' => 7], 'company', ['page' => 2]);
$assertSame('/home/rbac/auth/index', $companyAuthRoute[0] ?? null, 'Company auth RBAC route name changed.');
$assertSame('company', $companyAuthRoute[RouteContextHelper::MODULE_PARAM] ?? null, 'Company auth RBAC route did not inject module_name.');
$assertSame(7, $companyAuthRoute['id'] ?? null, 'RBAC route array parameters were not preserved.');
$assertSame(2, $companyAuthRoute['page'] ?? null, 'RBAC route extra parameters were not merged.');

echo "RouteContextHelper smoke passed.\n";
