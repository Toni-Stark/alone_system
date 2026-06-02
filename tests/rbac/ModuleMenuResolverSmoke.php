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

foreach (['icp', 'isp'] as $moduleName) {
    $state = ModuleMenuResolver::resolveState(
        ModuleMenuResolver::load($moduleName),
        null,
        'home/' . $moduleName . '/rbac/staff/index',
        $moduleName
    );

    $current = $state['current'] ?? null;
    if (!is_array($current)) {
        $fail($moduleName . ' staff menu item was not selected.');
    }

    $assertSame('员工管理', $current['label'] ?? null, $moduleName . ' current RBAC menu label mismatch.');
    $assertSame('/home/rbac/staff/index', $current['route'][0] ?? null, $moduleName . ' current RBAC route mismatch.');
    $assertSame($moduleName, $current['route']['module_name'] ?? null, $moduleName . ' current RBAC route missing module_name.');
    $assertSame('/home/' . $moduleName . '/rbac/staff/index', $current['url'] ?? null, $moduleName . ' current RBAC URL mismatch.');
    $assertSame(['系统管理'], $state['parents'] ?? null, $moduleName . ' current RBAC parents mismatch.');

    $systemGroup = $findByLabel($state['items'] ?? [], '系统管理');
    if ($systemGroup === null) {
        $fail($moduleName . ' system menu group was not expanded.');
    }
    $assertTrue(!empty($systemGroup['active']), $moduleName . ' system menu group should be active.');
    $assertTrue(!empty($systemGroup['open']), $moduleName . ' system menu group should be open.');
    $assertSame(['home/' . $moduleName . '/rbac/*'], $systemGroup['activeRoutes'] ?? null, $moduleName . ' system group activeRoutes mismatch.');

    $staff = $findByLabel($state['items'] ?? [], '员工管理');
    if ($staff === null) {
        $fail($moduleName . ' staff menu item was not expanded.');
    }
    $assertSame($moduleName, $staff['route']['module_name'] ?? null, $moduleName . ' staff route missing module_name.');
    $assertSame('/home/' . $moduleName . '/rbac/staff/index', $staff['url'] ?? null, $moduleName . ' staff URL mismatch.');
    $assertSame(['home/' . $moduleName . '/rbac/staff/*'], $staff['activeRoutes'] ?? null, $moduleName . ' staff activeRoutes mismatch.');
    $assertTrue(!empty($staff['active']), $moduleName . ' staff menu item should be active.');
}

$icpState = ModuleMenuResolver::resolveState(
    ModuleMenuResolver::load('icp'),
    null,
    'home/icp/rbac/staff/index',
    'icp'
);
$icpTopLabels = array_map(
    static fn($item): string => is_array($item) ? (string)($item['label'] ?? '') : '',
    $icpState['items'] ?? []
);
$assertSame(['仪表盘', '信安漏覆盖', '工具集合', '系统管理'], $icpTopLabels, 'ICP top-level menu should be converged.');
foreach (['核验管理', '核验设置', '违规管理', '数据管理', '未备案管理'] as $removedTopLabel) {
    if (in_array($removedTopLabel, $icpTopLabels, true)) {
        $fail('Removed ICP top-level menu is still present: ' . $removedTopLabel);
    }
}

$ipQueryState = ModuleMenuResolver::resolveState(
    ModuleMenuResolver::load('icp'),
    null,
    'icp/tool/ip-query',
    'icp'
);
$ipQueryCurrent = $ipQueryState['current'] ?? null;
if (!is_array($ipQueryCurrent)) {
    $fail('ICP IP query menu item was not selected.');
}
$assertSame('IP 查询', $ipQueryCurrent['label'] ?? null, 'ICP IP query current menu label mismatch.');
$assertSame('/icp/tool/ip-query', $ipQueryCurrent['route'][0] ?? null, 'ICP IP query route mismatch.');
$assertSame('/icp/tool/ip-query', $ipQueryCurrent['url'] ?? null, 'ICP IP query URL mismatch.');
$assertTrue(empty($ipQueryCurrent['placeholder']), 'ICP IP query current menu should not be placeholder.');
$assertSame(['工具集合'], $ipQueryState['parents'] ?? null, 'ICP IP query parents mismatch.');

$toolGroup = $findByLabel($ipQueryState['items'] ?? [], '工具集合');
if ($toolGroup === null) {
    $fail('ICP tool menu group was not expanded.');
}
$assertTrue(!empty($toolGroup['active']), 'ICP tool menu group should be active.');
$assertTrue(!empty($toolGroup['open']), 'ICP tool menu group should be open.');

$ipQuery = $findByLabel($ipQueryState['items'] ?? [], 'IP 查询');
if ($ipQuery === null) {
    $fail('ICP IP query menu item was not expanded.');
}
$assertSame('/icp/tool/ip-query', $ipQuery['route'][0] ?? null, 'ICP IP query item route mismatch.');
$assertSame('/icp/tool/ip-query', $ipQuery['url'] ?? null, 'ICP IP query item URL mismatch.');
$assertSame(['icp/tool/ip-query', 'icp/tool/ip-query/*'], $ipQuery['activeRoutes'] ?? null, 'ICP IP query activeRoutes mismatch.');
$assertTrue(!empty($ipQuery['active']), 'ICP IP query menu item should be active.');
$assertTrue(empty($ipQuery['placeholder']), 'ICP IP query menu item should not be placeholder.');

$icpQueryState = ModuleMenuResolver::resolveState(
    ModuleMenuResolver::load('icp'),
    null,
    'icp/tool/icp-query',
    'icp'
);
$icpQueryCurrent = $icpQueryState['current'] ?? null;
if (!is_array($icpQueryCurrent)) {
    $fail('ICP record query menu item was not selected.');
}
$assertSame('备案查询', $icpQueryCurrent['label'] ?? null, 'ICP record query current menu label mismatch.');
$assertSame('/icp/tool/icp-query', $icpQueryCurrent['route'][0] ?? null, 'ICP record query route mismatch.');
$assertSame('/icp/tool/icp-query', $icpQueryCurrent['url'] ?? null, 'ICP record query URL mismatch.');
$assertTrue(empty($icpQueryCurrent['placeholder']), 'ICP record query current menu should not be placeholder.');
$assertSame(['工具集合'], $icpQueryState['parents'] ?? null, 'ICP record query parents mismatch.');

$icpQueryToolGroup = $findByLabel($icpQueryState['items'] ?? [], '工具集合');
if ($icpQueryToolGroup === null) {
    $fail('ICP tool menu group was not expanded for record query.');
}
$assertTrue(!empty($icpQueryToolGroup['active']), 'ICP tool menu group should be active for record query.');
$assertTrue(!empty($icpQueryToolGroup['open']), 'ICP tool menu group should be open for record query.');

$icpQuery = $findByLabel($icpQueryState['items'] ?? [], '备案查询');
if ($icpQuery === null) {
    $fail('ICP record query menu item was not expanded.');
}
$assertSame('/icp/tool/icp-query', $icpQuery['route'][0] ?? null, 'ICP record query item route mismatch.');
$assertSame('/icp/tool/icp-query', $icpQuery['url'] ?? null, 'ICP record query item URL mismatch.');
$assertSame(
    ['icp/tool/icp-query', 'icp/tool/icp-query/*', 'icp/tool/icp-query-search'],
    $icpQuery['activeRoutes'] ?? null,
    'ICP record query item activeRoutes mismatch.'
);
$assertTrue(!empty($icpQuery['active']), 'ICP record query menu item should be active.');
$assertTrue(empty($icpQuery['placeholder']), 'ICP record query menu item should not be placeholder.');

$icpQuerySearchState = ModuleMenuResolver::resolveState(
    ModuleMenuResolver::load('icp'),
    null,
    'icp/tool/icp-query-search',
    'icp'
);
$icpQuerySearchCurrent = $icpQuerySearchState['current'] ?? null;
if (!is_array($icpQuerySearchCurrent)) {
    $fail('ICP record query search route did not select the menu item.');
}
$assertSame('备案查询', $icpQuerySearchCurrent['label'] ?? null, 'ICP record query search current menu label mismatch.');
$assertSame('/icp/tool/icp-query', $icpQuerySearchCurrent['route'][0] ?? null, 'ICP record query search route should use page entry.');
$assertTrue(empty($icpQuerySearchCurrent['placeholder']), 'ICP record query search current menu should not be placeholder.');
$assertSame(['工具集合'], $icpQuerySearchState['parents'] ?? null, 'ICP record query search parents mismatch.');

$icpQuerySearchToolGroup = $findByLabel($icpQuerySearchState['items'] ?? [], '工具集合');
if ($icpQuerySearchToolGroup === null) {
    $fail('ICP tool menu group was not expanded for record query search.');
}
$assertTrue(!empty($icpQuerySearchToolGroup['active']), 'ICP tool menu group should be active for record query search.');
$assertTrue(!empty($icpQuerySearchToolGroup['open']), 'ICP tool menu group should be open for record query search.');

$filterMenu = [
    [
        'label' => '系统管理',
        'items' => [
            [
                'label' => '员工管理',
                'route' => ['home/rbac/staff/index', 'module_name' => 'icp'],
            ],
            [
                'label' => '岗位管理',
                'route' => ['home/rbac/role/index', 'module_name' => 'icp'],
            ],
        ],
    ],
    [
        'label' => '业务报表',
        'route' => 'home/icp/report/index',
    ],
    [
        'label' => '操作日志',
        'placeholder' => true,
    ],
];

$normalFiltered = ModuleMenuResolver::filter($filterMenu, [
    'permissions' => ['home/icp/report/index'],
    'staff_type' => Staff::TYPE_NORMAL,
]);
$assertNull($findByLabel($normalFiltered, '员工管理'), 'Normal staff without permission should not see staff menu.');
$assertNull($findByLabel($normalFiltered, '岗位管理'), 'Normal staff without permission should not see post menu.');
if ($findByLabel($normalFiltered, '业务报表') === null) {
    $fail('Normal staff with permission should see report menu.');
}
if ($findByLabel($normalFiltered, '操作日志') === null) {
    $fail('Placeholder menu item should remain visible after filtering.');
}

$superIdentity = new StaffIdentity([
    'uid' => 5001,
    'merchant_id' => 0,
    'current_app_id' => 1,
    'staff_type' => Staff::TYPE_ADMIN,
]);
$superObjectFiltered = ModuleMenuResolver::filter($filterMenu, $superIdentity);
foreach (['系统管理', '员工管理', '岗位管理', '业务报表', '操作日志'] as $label) {
    if ($findByLabel($superObjectFiltered, $label) === null) {
        $fail('Super admin object identity should see current module menu item: ' . $label);
    }
}

$superArrayFiltered = ModuleMenuResolver::filter($filterMenu, [
    'permissions' => [],
    'staff_type' => Staff::TYPE_ADMIN,
]);
foreach (['系统管理', '员工管理', '岗位管理', '业务报表', '操作日志'] as $label) {
    if ($findByLabel($superArrayFiltered, $label) === null) {
        $fail('Super admin array identity should see current module menu item: ' . $label);
    }
}

echo "ModuleMenuResolver smoke passed.\n";
