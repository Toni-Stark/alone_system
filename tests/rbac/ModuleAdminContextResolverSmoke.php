<?php

use app\common\services\rbac\ModuleAdminContextResolver;
use app\modules\home\controllers\rbac\BaseController;

defined('YII_DEBUG') or define('YII_DEBUG', false);
defined('YII_ENV') or define('YII_ENV', 'test');

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';
require $root . '/vendor/yiisoft/yii2/Yii.php';

$_SERVER['REQUEST_URI'] = '/home/company/rbac/staff/index';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $root . '/web/index.php';

$config = require $root . '/config/web.php';
$config['components']['request']['scriptFile'] = $root . '/web/index.php';
$config['components']['request']['scriptUrl'] = '/index.php';
$config['components']['request']['cookieValidationKey'] = 'module-admin-context-smoke-key';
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

$assertTrue = static function ($actual, string $message) use ($fail): void {
    if ($actual !== true) {
        $fail($message . ' Expected true, got ' . var_export($actual, true));
    }
};

$assertSame(null, ModuleAdminContextResolver::resolve(''), 'Empty module name must be rejected.');
$assertSame(false, ModuleAdminContextResolver::canResolve('missing-module'), 'Unknown module must be rejected.');

$company = ModuleAdminContextResolver::resolve('company');
if (!is_array($company)) {
    $fail('Company module admin context did not resolve.');
}
$assertSame('company', $company['moduleName'] ?? null, 'Company moduleName mismatch.');
$assertSame('company', $company['module_name'] ?? null, 'Company module_name mismatch.');
$assertSame('Company', $company['label'] ?? null, 'Company label should come from module menu config.');
$assertSame('@app/views/layouts/module-admin', $company['layout'] ?? null, 'Company default layout mismatch.');
$assertSame(['/company/inquiry/index'], $company['defaultRoute'] ?? null, 'Company module admin defaultRoute should point to the protected inquiry backend.');
$assertSame('Company', $company['brand']['label'] ?? null, 'Company brand label should come from module menu config.');
$assertSame(['/company/inquiry/index'], $company['brand']['url'] ?? null, 'Company brand URL should point to the protected inquiry backend.');
$assertSame('company', $company['brand']['moduleName'] ?? null, 'Company brand moduleName fallback mismatch.');
$assertSame('module-admin-company', $company['bodyClass'] ?? null, 'Company bodyClass mismatch.');
$assertTrue(!empty($company['menu']) && is_array($company['menu']), 'Company menu should be available.');

Yii::$app->setModule('nomenu', ['class' => yii\base\Module::class]);
$assertSame(null, ModuleAdminContextResolver::resolve('nomenu'), 'Registered modules without menu config must be rejected.');
$assertSame(false, ModuleAdminContextResolver::canResolve('nomenu'), 'canResolve must reject modules without menu config.');

Yii::$app->request->setPathInfo('home/company/rbac/staff/index');
$controller = new class('rbac/staff', Yii::$app->getModule('home')) extends BaseController {
};
$controller->view->params['moduleAdmin'] = [
    'label' => 'Page Override',
    'navbarLabel' => 'Page Navbar',
    'brand' => [
        'label' => 'Page Brand',
    ],
];
$action = new yii\base\InlineAction('index', $controller, 'index');
$controller->action = $action;
$controller->beforeAction($action);

$merged = $controller->view->params['moduleAdmin'] ?? [];
$assertSame('company', $merged['moduleName'] ?? null, 'Page-level merge lost resolved moduleName.');
$assertSame('Page Override', $merged['label'] ?? null, 'Page-level label override did not win.');
$assertSame('Page Navbar', $merged['navbarLabel'] ?? null, 'Page-level navbarLabel override did not win.');
$assertSame('Page Brand', $merged['brand']['label'] ?? null, 'Page-level brand override did not win.');
$assertTrue(is_callable($controller->view->params['rbacUrl'] ?? null), 'RBAC URL callback was not exposed to the view.');

echo "ModuleAdminContextResolver smoke passed.\n";
