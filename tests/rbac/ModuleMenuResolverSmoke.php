<?php

use app\common\models\rbac\Staff;
use app\common\services\auth\StaffIdentity;
use app\common\services\rbac\ModuleMenuResolver;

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

$assertTrue = static function ($actual, string $message) use ($fail): void {
    if ($actual !== true) {
        $fail($message . ' Expected true, got ' . var_export($actual, true));
    }
};

$assertNull = static function ($actual, string $message) use ($fail): void {
    if ($actual !== null) {
        $fail($message . ' Expected null, got ' . var_export($actual, true));
    }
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

$moduleName = 'company';
$state = ModuleMenuResolver::resolveState(
    ModuleMenuResolver::load($moduleName),
    null,
    'home/company/rbac/staff/index',
    $moduleName
);

$current = $state['current'] ?? null;
if (!is_array($current)) {
    $fail('Company staff menu item was not selected.');
}

$assertSame('员工管理', $current['label'] ?? null, 'Company current RBAC menu label mismatch.');
$assertSame('/home/rbac/staff/index', $current['route'][0] ?? null, 'Company current RBAC route mismatch.');
$assertSame($moduleName, $current['route']['module_name'] ?? null, 'Company current RBAC route missing module_name.');
$assertSame('/home/company/rbac/staff/index', $current['url'] ?? null, 'Company current RBAC URL mismatch.');
$assertSame(['系统管理'], $state['parents'] ?? null, 'Company current RBAC parents mismatch.');

$topLabels = array_map(
    static fn($item): string => is_array($item) ? (string)($item['label'] ?? '') : '',
    $state['items'] ?? []
);
$assertSame(['系统管理'], $topLabels, 'Company top-level menu should only contain the RBAC group.');

$systemGroup = $findByLabel($state['items'] ?? [], '系统管理');
if ($systemGroup === null) {
    $fail('Company system menu group was not expanded.');
}
$assertTrue(!empty($systemGroup['active']), 'Company system menu group should be active.');
$assertTrue(!empty($systemGroup['open']), 'Company system menu group should be open.');
$assertSame(['home/company/rbac/*'], $systemGroup['activeRoutes'] ?? null, 'Company system group activeRoutes mismatch.');

$managementItems = [
    '部门管理' => ['home/rbac/department/index', '/home/company/rbac/department/index', ['home/company/rbac/department/*']],
    '员工管理' => ['home/rbac/staff/index', '/home/company/rbac/staff/index', ['home/company/rbac/staff/*']],
    '岗位管理' => ['home/rbac/role/index', '/home/company/rbac/role/index', ['home/company/rbac/role/*']],
    '权限管理' => ['home/rbac/action/index', '/home/company/rbac/action/index', ['home/company/rbac/action/*']],
    '岗位授权' => ['home/rbac/auth/index', '/home/company/rbac/auth/index', ['home/company/rbac/auth/*']],
];

$assertSame(array_keys($managementItems), array_map(
    static fn($item): string => is_array($item) ? (string)($item['label'] ?? '') : '',
    $systemGroup['items'] ?? []
), 'Company RBAC management labels mismatch.');

foreach ($managementItems as $label => [$routeName, $url, $activeRoutes]) {
    $item = $findByLabel($state['items'] ?? [], $label);
    if ($item === null) {
        $fail('Company RBAC management menu item was not expanded: ' . $label);
    }

    $assertSame('/' . $routeName, $item['route'][0] ?? null, $label . ' route mismatch.');
    $assertSame($moduleName, $item['route']['module_name'] ?? null, $label . ' route missing module_name.');
    $assertSame($url, $item['url'] ?? null, $label . ' URL mismatch.');
    $assertSame($activeRoutes, $item['activeRoutes'] ?? null, $label . ' activeRoutes mismatch.');
}

$staff = $findByLabel($state['items'] ?? [], '员工管理');
if ($staff === null) {
    $fail('Company staff menu item was not expanded.');
}
$assertTrue(!empty($staff['active']), 'Company staff menu item should be active.');

$filterMenu = [
    [
        'label' => '系统管理',
        'items' => [
            [
                'label' => '员工管理',
                'route' => ['/home/rbac/staff/index', 'module_name' => 'company'],
            ],
            [
                'label' => '岗位管理',
                'route' => ['/home/rbac/role/index', 'module_name' => 'company'],
            ],
        ],
    ],
    [
        'label' => '权限管理',
        'route' => ['/home/rbac/action/index', 'module_name' => 'company'],
    ],
    [
        'label' => '岗位授权',
        'route' => ['/home/rbac/auth/index', 'module_name' => 'company'],
    ],
];

$normalFiltered = ModuleMenuResolver::filter($filterMenu, [
    'permissions' => [],
    'staff_type' => Staff::TYPE_NORMAL,
]);
$assertNull($findByLabel($normalFiltered, '员工管理'), 'Normal staff without permission should not see staff menu.');
$assertNull($findByLabel($normalFiltered, '岗位管理'), 'Normal staff without permission should not see role menu.');
$assertNull($findByLabel($normalFiltered, '权限管理'), 'Normal staff without permission should not see action menu.');
$assertNull($findByLabel($normalFiltered, '岗位授权'), 'Normal staff without permission should not see auth menu.');
$assertSame([], $normalFiltered, 'Normal staff without permissions should see an empty Company menu.');

$limitedFiltered = ModuleMenuResolver::filter($filterMenu, [
    'permissions' => ['home/company/rbac/staff/index'],
    'staff_type' => Staff::TYPE_NORMAL,
]);
if ($findByLabel($limitedFiltered, '员工管理') === null) {
    $fail('Normal staff with staff permission should see staff menu.');
}
$assertNull($findByLabel($limitedFiltered, '岗位管理'), 'Normal staff with staff permission should not see role menu.');
$assertNull($findByLabel($limitedFiltered, '权限管理'), 'Normal staff with staff permission should not see action menu.');
$assertNull($findByLabel($limitedFiltered, '岗位授权'), 'Normal staff with staff permission should not see auth menu.');

$limitedState = ModuleMenuResolver::resolveState(
    $limitedFiltered,
    null,
    'home/company/rbac/staff/index'
);
$assertSame('员工管理', $limitedState['current']['label'] ?? null, 'Filtered staff menu should resolve active state.');
$assertSame(['系统管理'], $limitedState['parents'] ?? null, 'Filtered staff menu parents mismatch.');

$superIdentity = new StaffIdentity([
    'uid' => 5001,
    'merchant_id' => 0,
    'current_app_id' => 1,
    'staff_type' => Staff::TYPE_ADMIN,
]);
$superObjectFiltered = ModuleMenuResolver::filter($filterMenu, $superIdentity);
foreach (['系统管理', '员工管理', '岗位管理', '权限管理', '岗位授权'] as $label) {
    if ($findByLabel($superObjectFiltered, $label) === null) {
        $fail('Super admin object identity should see current module menu item: ' . $label);
    }
}

$superArrayFiltered = ModuleMenuResolver::filter($filterMenu, [
    'permissions' => [],
    'staff_type' => Staff::TYPE_ADMIN,
]);
foreach (['系统管理', '员工管理', '岗位管理', '权限管理', '岗位授权'] as $label) {
    if ($findByLabel($superArrayFiltered, $label) === null) {
        $fail('Super admin array identity should see current module menu item: ' . $label);
    }
}

echo "ModuleMenuResolver smoke passed.\n";
