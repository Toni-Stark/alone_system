<?php

use app\common\services\AppService;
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

$appServiceSource = file_get_contents($root . '/common/services/AppService.php');
$appMenuServiceSource = file_get_contents($root . '/common/services/menu/AppMenuService.php');
if (!is_string($appServiceSource) || !is_string($appMenuServiceSource)) {
    $fail('Unable to read AppService or AppMenuService source.');
}
$assertTrue(strpos($appMenuServiceSource, 'AppService::applications()') !== false, 'AppMenuService should read applications from AppService.');
$assertTrue(
    preg_match('/Yii::\$app->params\s*\[\s*[\'"]applications[\'"]\s*\]/', $appMenuServiceSource) !== 1,
    'AppMenuService should not read applications from global params.'
);

$resetApplicationsCache = static function (): void {
    $reflection = new ReflectionClass(AppMenuService::class);
    $property = $reflection->getProperty('applications');
    $property->setAccessible(true);
    $property->setValue(null, null);
};

AppService::setApplicationsForTest([
    5 => [
        'module' => 'company',
        'label' => 'Company Five',
        'brand' => 'Company Five Platform',
        'homeUrl' => '/company-five',
    ],
    'embedded-app-id' => [
        'app_id' => 3,
        'module' => 'company',
        'label' => 'Embedded Company',
        'brand' => 'Embedded Company Platform',
        'homeUrl' => '/embedded-company',
    ],
    1 => [
        'module' => 'company',
        'label' => 'Company One',
        'brand' => 'Company One Platform',
        'homeUrl' => '/company-one',
    ],
    'invalid-zero' => [
        'app_id' => 0,
        'module' => 'company',
        'label' => 'Invalid Zero',
        'homeUrl' => '/invalid-zero',
    ],
    'invalid-negative' => [
        'app_id' => -2,
        'module' => 'company',
        'label' => 'Invalid Negative',
        'homeUrl' => '/invalid-negative',
    ],
    'invalid-string-key' => [
        'module' => 'company',
        'label' => 'Invalid String Key',
        'homeUrl' => '/invalid-string-key',
    ],
    8 => 'invalid-config',
]);
$resetApplicationsCache();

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
$assertSame(['company'], array_keys($modules), 'Only the Company module should be configured by default.');
$assertSame([], AppMenuService::module(''), 'Empty module name should return an empty config.');
$assertSame([], AppMenuService::module('/   /'), 'Whitespace-only module name should return an empty config.');
$assertSame([], AppMenuService::module('missing-module'), 'Unknown module should return an empty config.');
$assertSame([], AppMenuService::moduleItems('missing-module'), 'Unknown module items should return an empty list.');

$company = AppMenuService::module('/company/');
$assertSame('company', $company['moduleName'] ?? null, 'Trimmed Company moduleName mismatch.');
$assertSame(['/company/inquiry/index'], $company['defaultRoute'] ?? null, 'Company module defaultRoute must point to the protected inquiry backend.');
$assertSame('@app/views/layouts/module-admin', $company['layout'] ?? null, 'Company layout mismatch.');
$assertSame('module-admin-company', $company['bodyClass'] ?? null, 'Company bodyClass mismatch.');
$assertSame('Company', $company['brand']['label'] ?? null, 'Company brand label mismatch.');
$assertSame(['/company/inquiry/index'], $company['brand']['url'] ?? null, 'Company brand URL must point to the protected inquiry backend.');

$companyItems = AppMenuService::moduleItems('company');
$assertSame(['系统管理'], array_map(
    static fn($item): string => is_array($item) ? (string)($item['label'] ?? '') : '',
    $companyItems
), 'Company top-level menu labels mismatch.');
$assertSame('rbac', $companyItems[0]['group'] ?? null, 'Company menu should contain the RBAC group.');
$assertTrue($findByLabel($companyItems, '员工管理') === null, 'Raw Company module items should keep RBAC group unexpanded.');

$apps = AppMenuService::applications();
$assertSame([1, 3, 5], array_keys($apps), 'Applications should filter invalid entries and sort by app_id.');
$assertSame(1, $apps[1]['app_id'] ?? null, 'Numeric-key application should receive app_id.');
$assertSame(3, $apps[3]['app_id'] ?? null, 'Embedded application app_id should be preserved.');
$assertSame(5, $apps[5]['app_id'] ?? null, 'Later numeric-key application should receive app_id.');
$assertSame('Embedded Company', AppMenuService::application(3)['label'] ?? null, 'Embedded application lookup mismatch.');
$assertSame(null, AppMenuService::application(0), 'Invalid app_id lookup should return null.');
$assertSame(null, AppMenuService::application(-1), 'Negative app_id lookup should return null.');
$assertSame(null, AppMenuService::application(8), 'Non-array application config should be filtered.');
$assertSame(null, AppMenuService::application(99), 'Unknown app_id lookup should return null.');

AppService::setApplicationsForTest(null);
$resetApplicationsCache();
$defaultApps = AppMenuService::applications();
$assertSame([1], array_keys($defaultApps), 'Default AppService applications should expose only Company.');
$assertSame('company', $defaultApps[1]['module'] ?? null, 'Default Company module mismatch.');
$assertSame('/company/inquiry/index', $defaultApps[1]['homeUrl'] ?? null, 'Default Company homeUrl must point to the protected inquiry backend.');
$assertSame('Company 管理后台', $defaultApps[1]['description'] ?? null, 'Default Company description mismatch.');

echo "AppMenuService smoke passed.\n";
