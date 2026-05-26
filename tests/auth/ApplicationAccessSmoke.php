<?php

use app\common\models\rbac\Staff;
use app\common\models\rbac\StaffRole;
use app\common\services\auth\ApplicationAccessService;
use app\common\services\rbac\RbacDefaults;

defined('YII_DEBUG') or define('YII_DEBUG', false);
defined('YII_ENV') or define('YII_ENV', 'test');
defined('YII_ENABLE_ERROR_HANDLER') or define('YII_ENABLE_ERROR_HANDLER', false);

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';
require $root . '/vendor/yiisoft/yii2/Yii.php';

new yii\web\Application([
    'id' => 'application-access-smoke',
    'basePath' => $root,
    'aliases' => [
        '@bower' => '@vendor/yidas/yii2-bower-asset/bower',
    ],
    'components' => [
        'request' => [
            'cookieValidationKey' => 'application-access-smoke-cookie-key',
            'scriptFile' => $root . '/web/index.php',
            'scriptUrl' => '/index.php',
        ],
    ],
    'modules' => [
        'home' => [
            'class' => 'app\\modules\\home\\Module',
        ],
        'icp' => [
            'class' => 'app\\modules\\icp\\Module',
        ],
        'beian' => [
            'class' => 'app\\modules\\beian\\Module',
        ],
    ],
    'params' => [
        'applications' => [
            1 => [
                'module' => 'icp',
                'label' => 'ICP',
                'brand' => 'ICP Platform',
                'homeUrl' => '/icp',
            ],
            2 => [
                'module' => 'beian',
                'label' => 'Beian',
                'brand' => 'Beian Platform',
                'homeUrl' => '/beian',
            ],
            99 => [
                'module' => 'missing-module',
                'label' => 'Missing',
                'brand' => 'Missing',
                'homeUrl' => '/missing',
            ],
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

$staff = new class extends Staff {
    public $uid = 2001;
    public $merchant_id = 0;
    public $app_id = 1;
    public $type = Staff::TYPE_NORMAL;
    public $status = RbacDefaults::STATUS_ACTIVE;
    public $login_name = 'access_smoke';
    public $nickname = 'Access Smoke';
    public $mobile = '';
    public $email = '';
    public $avatar = '';
    public $app_ids = '';
};

$service = new ApplicationAccessService();

$staff->app_ids = '1';
$singleApp = $service->getAvailableApps($staff);
$assertSame(1, count($singleApp), 'Single application branch should return one app.');
$assertSame(1, $singleApp[0]['app_id'] ?? null, 'Single application id mismatch.');
$assertSame('/icp', $singleApp[0]['homeUrl'] ?? null, 'Single application homeUrl mismatch.');

$identity = $service->createIdentity($staff, null, [7], ['icp/default/index']);
$assertSame(1, $identity->current_app_id, 'Identity should select the only available app.');
$assertSame(Staff::TYPE_NORMAL, $identity->staff_type, 'Normal staff_type should be written to identity.');
$assertSame([7], $identity->getRoleIds(), 'Identity role ids mismatch.');
$assertSame(['icp/default/index'], $identity->getPermissions(), 'Identity permissions mismatch.');
$assertTrue($identity->hasApp(1), 'Identity should expose authorized ICP app.');

$staff->app_ids = '1,2,99';
$multiApp = $service->getAvailableApps($staff);
$assertSame(2, count($multiApp), 'Multiple application branch should filter unsupported modules.');
$assertSame([1, 2], array_map(static fn(array $app): int => (int)$app['app_id'], $multiApp), 'Multiple application ids mismatch.');
$assertTrue($service->canAccessApp($staff, 2), 'Staff should access authorized Beian app.');
$assertSame(null, $service->getApp($staff, 99), 'Unsupported configured modules must not be accessible.');

$identity = $service->createIdentity($staff, 2);
$assertSame(2, $identity->current_app_id, 'Identity should keep a valid selected app.');
$assertTrue($identity->hasApp(2), 'Identity should expose authorized Beian app.');

$staffRole = new class extends StaffRole {
    public $staff_id = 2001;
    public $role_id = 7001;
    public $app_id = 2;
    public $status = RbacDefaults::STATUS_ACTIVE;
};
$staff->app_ids = '1';
$roleOnlyApp = $service->getAvailableApps($staff);
$assertSame([1], array_map(static fn(array $app): int => (int)$app['app_id'], $roleOnlyApp), 'StaffRole app_id must not grant application access.');
$assertSame(false, $service->canAccessApp($staff, (int)$staffRole->app_id), 'StaffRole app_id must not make an unauthorized app accessible.');

$staff->type = Staff::TYPE_ADMIN;
$staff->app_ids = '1,2,99';
$adminMultiApp = $service->getAvailableApps($staff);
$assertSame($multiApp, $adminMultiApp, 'Super admin should use the same application source as normal staff.');
$assertTrue($service->canAccessApp($staff, 2), 'Super admin should access explicitly authorized Beian app.');
$assertSame(null, $service->getApp($staff, 99), 'Super admin must not access unsupported configured modules.');

$staff->app_ids = '1';
$adminSingleApp = $service->getAvailableApps($staff);
$assertSame([1], array_map(static fn(array $app): int => (int)$app['app_id'], $adminSingleApp), 'Super admin should only see authorized apps.');
$assertSame(false, $service->canAccessApp($staff, 2), 'Super admin must not access unauthorized apps.');
$assertSame(null, $service->getApp($staff, 99), 'Super admin must not access unsupported apps without authorization.');

$identity = $service->createIdentity($staff, 2);
$assertSame(Staff::TYPE_ADMIN, $identity->staff_type, 'Super admin staff_type should be written to identity.');
$assertSame(true, $identity->isSuperAdmin(), 'Super admin identity should be recognized.');
$assertSame(1, $identity->current_app_id, 'Super admin identity should fall back to an authorized app.');
$assertSame([1], array_map(static fn(array $app): int => (int)$app['app_id'], $identity->available_apps), 'Super admin identity apps should stay within authorization.');

$staff->status = RbacDefaults::STATUS_INACTIVE;
$assertSame([], $service->getAvailableApps($staff), 'Inactive staff should have no applications.');

echo "ApplicationAccess smoke passed.\n";
