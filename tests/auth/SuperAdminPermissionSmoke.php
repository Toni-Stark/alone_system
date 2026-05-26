<?php

use app\common\components\StaffBaseController;
use app\common\models\rbac\Staff;
use app\common\services\auth\StaffIdentity;
use yii\base\Component;
use yii\base\Module;

defined('YII_DEBUG') or define('YII_DEBUG', false);
defined('YII_ENV') or define('YII_ENV', 'test');
defined('YII_ENABLE_ERROR_HANDLER') or define('YII_ENABLE_ERROR_HANDLER', false);

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';
require $root . '/vendor/yiisoft/yii2/Yii.php';

$_SERVER['HTTP_ACCEPT'] = 'application/json';
$_SERVER['REQUEST_URI'] = '/smoke/rbac/action/index';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $root . '/web/index.php';

$staffAuth = new class extends Component {
    public ?StaffIdentity $identity = null;
    public array $accessibleApps = [];

    public function getIdentity(): ?StaffIdentity
    {
        return $this->identity;
    }

    public function canAccessApp(int $appId): bool
    {
        return (bool)($this->accessibleApps[$appId] ?? false);
    }

    public function isSuperAdmin(): bool
    {
        return $this->identity !== null && $this->identity->isSuperAdmin();
    }
};

new yii\web\Application([
    'id' => 'super-admin-permission-smoke',
    'basePath' => $root,
    'components' => [
        'request' => [
            'cookieValidationKey' => 'super-admin-permission-smoke-cookie-key',
            'scriptFile' => $root . '/web/index.php',
            'scriptUrl' => '/index.php',
        ],
        'staffAuth' => $staffAuth,
    ],
    'params' => [
        'applications' => [
            1 => [
                'module' => 'smoke',
                'label' => 'Smoke',
                'homeUrl' => '/smoke',
            ],
        ],
    ],
]);

$fail = static function (string $message): void {
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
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

$identity = static function (int $staffType, array $permissions = []): StaffIdentity {
    return new StaffIdentity([
        'uid' => 4001,
        'merchant_id' => 0,
        'current_app_id' => 1,
        'staff_type' => $staffType,
        'login_name' => 'super_admin_permission_smoke',
        'permissions' => $permissions,
        'available_apps' => [
            [
                'app_id' => 1,
                'module' => 'smoke',
                'label' => 'Smoke',
                'homeUrl' => '/smoke',
                'brand' => 'Smoke',
            ],
        ],
    ]);
};

$controller = static function (string $moduleId = 'smoke'): StaffBaseController {
    return new class('rbac/action', new Module($moduleId)) extends StaffBaseController {
        public function actionIndex(): void
        {
        }
    };
};

$runBeforeAction = static function (StaffBaseController $controller) use ($fail): bool {
    $action = $controller->createAction('index');
    if ($action === null) {
        $fail('Smoke controller failed to create action.');
    }

    $controller->action = $action;

    return $controller->beforeAction($action);
};

$staffAuth->identity = null;
$staffAuth->accessibleApps = [1 => true];
$assertFalse($runBeforeAction($controller()), 'Unauthenticated request must be denied before app and action checks.');

$staffAuth->identity = $identity(Staff::TYPE_ADMIN);
$staffAuth->accessibleApps = [1 => true];
$assertFalse($runBeforeAction($controller('missing')), 'Super admin without a resolvable app must be denied.');

$staffAuth->identity = $identity(Staff::TYPE_ADMIN);
$staffAuth->accessibleApps = [1 => false];
$assertFalse($runBeforeAction($controller()), 'Super admin without app access must be denied before action permission bypass.');

$staffAuth->identity = $identity(Staff::TYPE_ADMIN);
$staffAuth->accessibleApps = [1 => true];
$assertTrue($runBeforeAction($controller()), 'Super admin should bypass action permission after app access passes.');

$staffAuth->identity = $identity(Staff::TYPE_NORMAL);
$staffAuth->accessibleApps = [1 => true];
$assertFalse($runBeforeAction($controller()), 'Normal staff without action permission must be denied.');

$staffAuth->identity = $identity(Staff::TYPE_NORMAL, ['smoke/rbac/action/index']);
$staffAuth->accessibleApps = [1 => true];
$assertTrue($runBeforeAction($controller()), 'Normal staff with matching action permission should pass.');

echo "SuperAdminPermission smoke passed.\n";
