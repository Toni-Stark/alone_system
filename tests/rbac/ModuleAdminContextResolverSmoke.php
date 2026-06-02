<?php

use app\common\services\rbac\ModuleAdminContextResolver;
use app\modules\home\controllers\rbac\BaseController;

defined('YII_DEBUG') or define('YII_DEBUG', false);
defined('YII_ENV') or define('YII_ENV', 'test');

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';
require $root . '/vendor/yiisoft/yii2/Yii.php';

$_SERVER['REQUEST_URI'] = '/home/isp/rbac/staff/index';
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

$icp = ModuleAdminContextResolver::resolve('icp');
if (!is_array($icp)) {
    $fail('ICP module admin context did not resolve.');
}
$assertSame('icp', $icp['moduleName'] ?? null, 'ICP moduleName mismatch.');
$assertSame('icp', $icp['module_name'] ?? null, 'ICP module_name mismatch.');
$assertSame('@app/views/layouts/module-admin', $icp['layout'] ?? null, 'ICP default layout mismatch.');
$assertSame(['/icp/default/index'], $icp['defaultRoute'] ?? null, 'ICP defaultRoute should come from the first module menu route.');
$assertSame('module-admin-icp', $icp['bodyClass'] ?? null, 'ICP bodyClass fallback mismatch.');
$assertTrue(!empty($icp['menu']) && is_array($icp['menu']), 'ICP menu should be available.');

$isp = ModuleAdminContextResolver::resolve('isp');
if (!is_array($isp)) {
    $fail('ISP module admin context did not resolve.');
}
$assertSame('isp', $isp['moduleName'] ?? null, 'ISP moduleName mismatch.');
$assertSame('ISP', $isp['label'] ?? null, 'ISP label should come from module menu config.');
$assertSame(['/isp/default/index'], $isp['defaultRoute'] ?? null, 'ISP defaultRoute should come from module menu config.');
$assertSame('ISP 管理后台', $isp['brand']['label'] ?? null, 'ISP brand label should come from module menu config.');
$assertSame('isp', $isp['brand']['moduleName'] ?? null, 'ISP brand moduleName fallback mismatch.');
$assertSame('module-admin-isp', $isp['bodyClass'] ?? null, 'ISP bodyClass fallback mismatch.');
$assertTrue(!empty($isp['menu']) && is_array($isp['menu']), 'ISP menu should be available.');

Yii::$app->setModule('nomenu', ['class' => yii\base\Module::class]);
$assertSame(null, ModuleAdminContextResolver::resolve('nomenu'), 'Registered modules without menu config must be rejected.');
$assertSame(false, ModuleAdminContextResolver::canResolve('nomenu'), 'canResolve must reject modules without menu config.');

Yii::$app->request->setPathInfo('home/isp/rbac/staff/index');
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
$assertSame('isp', $merged['moduleName'] ?? null, 'Page-level merge lost resolved moduleName.');
$assertSame('Page Override', $merged['label'] ?? null, 'Page-level label override did not win.');
$assertSame('Page Navbar', $merged['navbarLabel'] ?? null, 'Page-level navbarLabel override did not win.');
$assertSame('Page Brand', $merged['brand']['label'] ?? null, 'Page-level brand override did not win.');
$assertTrue(is_callable($controller->view->params['rbacUrl'] ?? null), 'RBAC URL callback was not exposed to the view.');

echo "ModuleAdminContextResolver smoke passed.\n";
