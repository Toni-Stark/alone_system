<?php

use app\common\components\StaffBaseController;
use app\common\models\rbac\Staff;
use app\common\services\auth\StaffIdentity;
use app\common\services\rbac\RbacDefaults;
use yii\base\Component;
use yii\base\Module;

defined('YII_DEBUG') or define('YII_DEBUG', false);
defined('YII_ENV') or define('YII_ENV', 'test');
defined('YII_ENABLE_ERROR_HANDLER') or define('YII_ENABLE_ERROR_HANDLER', false);

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';
require $root . '/vendor/yiisoft/yii2/Yii.php';

$_SERVER['HTTP_ACCEPT'] = 'application/json';
$_SERVER['REQUEST_URI'] = '/company/rbac/action/index';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $root . '/web/index.php';

$staffAuth = new class extends Component {
    public ?StaffIdentity $identity = null;
    public ?Staff $currentStaff = null;
    public array $accessibleApps = [];

    public function getIdentity(): ?StaffIdentity
    {
        return $this->identity;
    }

    public function getCurrentStaff(): ?Staff
    {
        return $this->currentStaff;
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
                'module' => 'company',
                'label' => 'Company',
                'homeUrl' => '/company',
            ],
            2 => [
                'module' => 'secondary',
                'label' => 'Secondary',
                'homeUrl' => '/secondary',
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

$staff = static function (int $staffType, string $appIds): Staff {
    $staff = new class extends Staff {
        public $uid = 4001;
        public $merchant_id = 0;
        public $type = Staff::TYPE_NORMAL;
        public $status = RbacDefaults::STATUS_ACTIVE;
        public $login_name = 'super_admin_permission_smoke';
        public $nickname = 'Super Admin Permission Smoke';
        public $mobile = '';
        public $email = '';
        public $avatar = '';
        public $app_ids = '';
    };
    $staff->type = $staffType;
    $staff->app_ids = $appIds;

    return $staff;
};

$identity = static function (int $staffType, array $permissions = [], array $appIds = [1]): StaffIdentity {
    $availableApps = [];
    foreach ($appIds as $appId) {
        $appId = (int)$appId;
        $module = $appId === 2 ? 'secondary' : 'company';
        $label = ucfirst($module);
        $availableApps[] = [
            'app_id' => $appId,
            'module' => $module,
            'label' => $label,
            'homeUrl' => '/' . $module,
            'brand' => $label,
        ];
    }

    return new StaffIdentity([
        'uid' => 4001,
        'merchant_id' => 0,
        'current_app_id' => 1,
        'staff_type' => $staffType,
        'login_name' => 'super_admin_permission_smoke',
        'permissions' => $permissions,
        'available_apps' => $availableApps,
    ]);
};

$controller = static function (string $moduleId = 'company', bool $checkActionPermission = true): StaffBaseController {
    return new class('rbac/action', new Module($moduleId), $checkActionPermission) extends StaffBaseController {
        private bool $checkActionPermission;

        public function __construct($id, $module, bool $checkActionPermission = true, $config = [])
        {
            $this->checkActionPermission = $checkActionPermission;

            parent::__construct($id, $module, $config);
        }

        public function actionIndex(): void
        {
        }

        protected function shouldCheckActionPermission(): bool
        {
            return $this->checkActionPermission;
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
$staffAuth->currentStaff = null;
$staffAuth->accessibleApps = [1 => true];
$assertFalse($runBeforeAction($controller()), 'Unauthenticated request must be denied before app and action checks.');

$staffAuth->identity = $identity(Staff::TYPE_ADMIN);
$staffAuth->currentStaff = $staff(Staff::TYPE_ADMIN, '1');
$staffAuth->accessibleApps = [1 => true];
$assertFalse($runBeforeAction($controller('missing')), 'Super admin without a resolvable app must be denied.');

$staffAuth->identity = $identity(Staff::TYPE_ADMIN);
$staffAuth->currentStaff = $staff(Staff::TYPE_ADMIN, '1');
$staffAuth->accessibleApps = [1 => false];
$assertFalse($runBeforeAction($controller()), 'Super admin without app access must be denied before action permission bypass.');

$staffAuth->identity = $identity(Staff::TYPE_ADMIN, [], [1, 2]);
$staffAuth->currentStaff = $staff(Staff::TYPE_ADMIN, '1');
$staffAuth->accessibleApps = [1 => true, 2 => true];
$assertFalse($runBeforeAction($controller('secondary')), 'Super admin with Staff::TYPE_ADMIN must be denied when staff.app_ids does not authorize the current app.');

$staffAuth->identity = $identity(Staff::TYPE_ADMIN, [], [1]);
$staffAuth->currentStaff = $staff(Staff::TYPE_ADMIN, '1,2');
$staffAuth->accessibleApps = [1 => true, 2 => true];
$assertFalse($runBeforeAction($controller('secondary')), 'Super admin must be denied when identity hasApp does not include the current app.');

$staffAuth->identity = $identity(Staff::TYPE_ADMIN);
$staffAuth->currentStaff = $staff(Staff::TYPE_ADMIN, '1');
$staffAuth->accessibleApps = [1 => true];
$assertTrue($runBeforeAction($controller()), 'Super admin should bypass action permission after app access passes.');

$staffAuth->identity = $identity(Staff::TYPE_NORMAL);
$staffAuth->currentStaff = $staff(Staff::TYPE_NORMAL, '1');
$staffAuth->accessibleApps = [1 => true];
$assertTrue($runBeforeAction($controller('company', false)), 'Normal staff should pass when the application is authorized and action permission check is disabled.');

$staffAuth->identity = $identity(Staff::TYPE_NORMAL, [], [1, 2]);
$staffAuth->currentStaff = $staff(Staff::TYPE_NORMAL, '1');
$staffAuth->accessibleApps = [1 => true, 2 => true];
$assertFalse($runBeforeAction($controller('secondary', false)), 'Normal staff must be denied when staff.app_ids does not authorize the current app.');

echo "SuperAdminPermission smoke passed.\n";
