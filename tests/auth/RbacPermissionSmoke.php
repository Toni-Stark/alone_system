<?php

use app\common\helpers\rbac\RouteContextHelper;
use app\common\models\rbac\Staff;
use app\common\services\auth\StaffIdentity;
use app\common\services\rbac\RbacService;

defined('YII_DEBUG') or define('YII_DEBUG', false);
defined('YII_ENV') or define('YII_ENV', 'test');

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';
require $root . '/vendor/yiisoft/yii2/Yii.php';

new yii\web\Application([
    'id' => 'rbac-permission-smoke',
    'basePath' => $root,
    'components' => [
        'request' => [
            'cookieValidationKey' => 'rbac-permission-smoke-cookie-key',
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

$assertFalse = static function ($actual, string $message) use ($fail): void {
    if ($actual !== false) {
        $fail($message . ' Expected false, got ' . var_export($actual, true));
    }
};

$service = new class extends RbacService {
    public array $roleIds = [11];
    public array $actions = [
        [
            'url' => "home/company/rbac/staff/index\nhome/rbac/role/index",
        ],
    ];

    public function getRoleIdsByStaffId(
        int $staffId,
        int $appId = 1,
        int $merchantId = 0
    ): array {
        if ($staffId !== 3001 || $appId !== 1 || $merchantId !== 0) {
            return [];
        }

        return $this->roleIds;
    }

    public function getActionsByRoleIds(
        array $roleIds,
        int $appId = 1,
        int $merchantId = 0
    ): array {
        if ($roleIds !== $this->roleIds || $appId !== 1 || $merchantId !== 0) {
            return [];
        }

        return $this->actions;
    }
};

$identity = new StaffIdentity([
    'uid' => 3001,
    'merchant_id' => 0,
    'current_app_id' => 1,
    'staff_type' => Staff::TYPE_NORMAL,
    'login_name' => 'rbac_smoke',
    'available_apps' => [
        [
            'app_id' => 1,
            'module' => 'company',
            'label' => 'Company',
            'homeUrl' => '/company',
            'brand' => 'Company',
        ],
    ],
]);

$superAdminIdentity = new StaffIdentity([
    'uid' => 3002,
    'merchant_id' => 0,
    'current_app_id' => 1,
    'staff_type' => Staff::TYPE_ADMIN,
    'login_name' => 'rbac_super_smoke',
    'available_apps' => [
        [
            'app_id' => 1,
            'module' => 'company',
            'label' => 'Company',
            'homeUrl' => '/company',
            'brand' => 'Company',
        ],
    ],
]);

$assertSame('home/rbac/staff/index', RouteContextHelper::normalizePermissionRoute('home/company/rbac/staff/index'), 'Context RBAC route normalization failed.');
$assertSame('home/rbac/auth/save', $service->normalizePermissionRoute('/home/company/rbac/auth/save'), 'RbacService permission normalization failed.');

$assertTrue($service->canAccess($identity, 'home/company/rbac/staff/index', 1), 'Context RBAC route should match normalized action permission.');
$assertTrue($service->canAccess($identity, 'home/rbac/role/index', 1), 'Legacy internal RBAC route should match action permission.');
$assertFalse($service->canAccess($identity, 'home/company/rbac/action/index', 1), 'Unlisted action route should be denied.');
$assertFalse($service->canAccess($identity, 'home/company/rbac/staff/index', 2), 'Different current app should be denied.');
$assertFalse($service->canAccess(['uid' => 3001, 'merchant_id' => 0, 'current_app_id' => 0], '', 1), 'Empty route should be denied.');
$assertTrue($service->canAccess($superAdminIdentity, 'home/company/rbac/action/index', 1), 'Super admin should bypass action permission in current app.');
$assertFalse($service->canAccess($superAdminIdentity, 'home/company/rbac/action/index', 2), 'Super admin should not bypass a different current app.');
$assertFalse($service->canAccess(['uid' => 3002, 'merchant_id' => 0, 'current_app_id' => 0, 'staff_type' => Staff::TYPE_ADMIN], 'home/company/rbac/action/index', 1), 'Super admin without current app should be denied.');
$assertTrue($service->canAccess(['uid' => 3002, 'merchant_id' => 0, 'current_app_id' => 1, 'staff_type' => Staff::TYPE_ADMIN], 'home/company/rbac/action/index', 1), 'Array super admin identity should bypass action permission in current app.');

echo "RbacPermission smoke passed.\n";
