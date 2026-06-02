<?php

use app\common\services\menu\AppMenuService;

defined('YII_DEBUG') or define('YII_DEBUG', false);
defined('YII_ENV') or define('YII_ENV', 'test');

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';
require $root . '/vendor/yiisoft/yii2/Yii.php';

new yii\web\Application([
    'id' => 'app-menu-service-smoke',
    'basePath' => $root,
    'aliases' => [
        '@bower' => '@vendor/yidas/yii2-bower-asset/bower',
        '@common' => $root . '/common',
    ],
    'components' => [
        'request' => [
            'cookieValidationKey' => 'app-menu-service-smoke-cookie-key',
            'scriptFile' => $root . '/web/index.php',
            'scriptUrl' => '/index.php',
        ],
    ],
    'params' => [
        'applications' => [
            5 => [
                'module' => 'isp',
                'label' => 'ISP Five',
                'brand' => 'ISP Five Platform',
                'homeUrl' => '/isp-five',
            ],
            'embedded-app-id' => [
                'app_id' => 3,
                'module' => 'icp',
                'label' => 'Embedded ICP',
                'brand' => 'Embedded ICP Platform',
                'homeUrl' => '/embedded-icp',
            ],
            1 => [
                'module' => 'icp',
                'label' => 'ICP One',
                'brand' => 'ICP One Platform',
                'homeUrl' => '/icp-one',
            ],
            'invalid-zero' => [
                'app_id' => 0,
                'module' => 'icp',
                'label' => 'Invalid Zero',
                'homeUrl' => '/invalid-zero',
            ],
            'invalid-negative' => [
                'app_id' => -2,
                'module' => 'icp',
                'label' => 'Invalid Negative',
                'homeUrl' => '/invalid-negative',
            ],
            'invalid-string-key' => [
                'module' => 'icp',
                'label' => 'Invalid String Key',
                'homeUrl' => '/invalid-string-key',
            ],
            8 => 'invalid-config',
        ],
    ],
]);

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

$resetApplicationsCache = static function (): void {
    $reflection = new ReflectionClass(AppMenuService::class);
    $property = $reflection->getProperty('applications');
    $property->setAccessible(true);
    $property->setValue(null, null);
};

$findByLabel = static function (array $items, string $label) use (&$findByLabel): ?array {
    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }
        if (($item['label'] ?? null) === $label) {
            return $item;
        }
        if (!empty($item['items']) && is_array($item['items'])) {
            $found = $findByLabel($item['items'], $label);
            if ($found !== null) {
                return $found;
            }
        }
    }

    return null;
};

$config = AppMenuService::config();
$assertTrue(isset($config['groups'], $config['modules']), 'AppMenuService config should expose groups and modules.');
$assertTrue(isset(AppMenuService::groups()['rbac']), 'RBAC group should be available.');
$assertSame([], AppMenuService::group(''), 'Empty group name should return an empty config.');
$assertSame([], AppMenuService::group('missing-group'), 'Unknown group should return an empty config.');
$assertSame(['home/{module}/rbac/*'], AppMenuService::group('rbac')['activeRoutes'] ?? null, 'RBAC group activeRoutes mismatch.');

$modules = AppMenuService::modules();
$assertTrue(isset($modules['icp'], $modules['isp']), 'ICP and ISP modules should be available.');
$assertSame([], AppMenuService::module(''), 'Empty module name should return an empty config.');
$assertSame([], AppMenuService::module('/   /'), 'Whitespace-only module name should return an empty config.');
$assertSame([], AppMenuService::module('missing-module'), 'Unknown module should return an empty config.');
$assertSame([], AppMenuService::moduleItems('missing-module'), 'Unknown module items should return an empty list.');

$icp = AppMenuService::module('/icp/');
$assertSame('icp', $icp['moduleName'] ?? null, 'Trimmed ICP moduleName mismatch.');
$assertSame(['/icp/default/index'], $icp['defaultRoute'] ?? null, 'ICP defaultRoute mismatch.');
$assertSame('@app/views/layouts/module-admin', $icp['layout'] ?? null, 'ICP layout mismatch.');
$assertSame('module-admin-icp', $icp['bodyClass'] ?? null, 'ICP bodyClass mismatch.');
$assertSame('ICP 管理后台', $icp['brand']['label'] ?? null, 'ICP brand label mismatch.');

$icpItems = AppMenuService::moduleItems('icp');
$assertSame(['仪表盘', '信安漏覆盖', '工具集合', '系统管理'], array_map(
    static fn($item): string => is_array($item) ? (string)($item['label'] ?? '') : '',
    $icpItems
), 'ICP top-level menu labels mismatch.');
$assertTrue($findByLabel($icpItems, '备案查询') !== null, 'ICP record query menu should be available.');
$assertTrue($findByLabel($icpItems, 'IP 查询') !== null, 'ICP IP query menu should be available.');
$assertTrue($findByLabel($icpItems, '员工管理') === null, 'Raw ICP module items should keep RBAC group unexpanded.');

$isp = AppMenuService::module(" /isp/\n");
$assertSame('isp', $isp['moduleName'] ?? null, 'Trimmed ISP moduleName mismatch.');
$assertSame('ISP 管理后台', $isp['brand']['label'] ?? null, 'ISP brand label mismatch.');
$assertSame(['/isp/default/index'], $isp['defaultRoute'] ?? null, 'ISP defaultRoute mismatch.');

$apps = AppMenuService::applications();
$assertSame([1, 3, 5], array_keys($apps), 'Applications should filter invalid entries and sort by app_id.');
$assertSame(1, $apps[1]['app_id'] ?? null, 'Numeric-key application should receive app_id.');
$assertSame(3, $apps[3]['app_id'] ?? null, 'Embedded application app_id should be preserved.');
$assertSame(5, $apps[5]['app_id'] ?? null, 'Later numeric-key application should receive app_id.');
$assertSame('Embedded ICP', AppMenuService::application(3)['label'] ?? null, 'Embedded application lookup mismatch.');
$assertSame(null, AppMenuService::application(0), 'Invalid app_id lookup should return null.');
$assertSame(null, AppMenuService::application(-1), 'Negative app_id lookup should return null.');
$assertSame(null, AppMenuService::application(8), 'Non-array application config should be filtered.');
$assertSame(null, AppMenuService::application(99), 'Unknown app_id lookup should return null.');

$applicationParamsKey = 'applications';
Yii::$app->params[$applicationParamsKey] = 'invalid-applications-config';
$resetApplicationsCache();
$assertSame([], AppMenuService::applications(), 'Non-array applications params should return an empty list.');
$assertSame(null, AppMenuService::application(1), 'Application lookup should return null when params are non-array.');

echo "AppMenuService smoke passed.\n";
