<?php

use app\common\services\AppService;
use app\common\models\rbac\Staff;
use app\common\models\rbac\StaffRole;
use app\common\services\auth\ApplicationAccessService;
use app\common\services\auth\StaffIdentity;
use app\common\services\menu\AppMenuService;
use app\common\services\rbac\RbacDefaults;
use app\modules\home\controllers\DefaultController;
use yii\base\Component;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\Response;

defined('YII_DEBUG') or define('YII_DEBUG', false);
defined('YII_ENV') or define('YII_ENV', 'test');
defined('YII_ENABLE_ERROR_HANDLER') or define('YII_ENABLE_ERROR_HANDLER', false);

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';
require $root . '/vendor/yiisoft/yii2/Yii.php';

$staffAuth = new class extends Component {
    public ?Staff $staff = null;
    public ?StaffIdentity $identity = null;
    public array $apps = [];

    public function getStaff(): ?Staff
    {
        return $this->staff;
    }

    public function getIdentity(): ?StaffIdentity
    {
        return $this->identity;
    }

    public function getApps(): array
    {
        return $this->apps;
    }
};

new yii\web\Application([
    'id' => 'application-access-smoke',
    'basePath' => $root,
    'aliases' => [
        '@bower' => '@vendor/yidas/yii2-bower-asset/bower',
        '@common' => $root . '/common',
    ],
    'components' => [
        'request' => [
            'cookieValidationKey' => 'application-access-smoke-cookie-key',
            'scriptFile' => $root . '/web/index.php',
            'scriptUrl' => '/index.php',
        ],
        'staffAuth' => $staffAuth,
    ],
    'modules' => [
        'home' => [
            'class' => 'app\\modules\\home\\Module',
        ],
        'company' => [
            'class' => 'app\\modules\\company\\Module',
        ],
    ],
]);

AppService::setApplicationsForTest([
    1 => [
        'module' => 'company',
        'label' => 'Company',
        'brand' => 'Company',
        'homeUrl' => '/company/inquiry/index',
        'description' => 'Company 管理后台',
    ],
    2 => [
        'module' => 'company',
        'label' => 'Company Reports',
        'brand' => 'Company Reports',
        'homeUrl' => '/company/reports',
        'description' => 'Company 报表后台',
    ],
    'embedded-app-id' => [
        'app_id' => 3,
        'module' => 'company',
        'label' => 'Embedded Company',
        'brand' => 'Embedded Company',
        'homeUrl' => '/embedded-company',
    ],
    99 => [
        'module' => 'missing-module',
        'label' => 'Missing',
        'brand' => 'Missing',
        'homeUrl' => '/missing',
    ],
    'invalid-app-id' => [
        'app_id' => 0,
        'module' => 'company',
        'label' => 'Invalid',
        'homeUrl' => '/invalid',
    ],
    'invalid-config',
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

$assertStringContains = static function (string $needle, string $haystack, string $message) use ($fail): void {
    if (strpos($haystack, $needle) === false) {
        $fail($message . ' Missing ' . var_export($needle, true));
    }
};

$assertStringNotContains = static function (string $needle, string $haystack, string $message) use ($fail): void {
    if (strpos($haystack, $needle) !== false) {
        $fail($message . ' Unexpected ' . var_export($needle, true));
    }
};

$staff = new class extends Staff {
    public $uid = 2001;
    public $merchant_id = 0;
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

$configuredApps = AppMenuService::applications();
$assertSame([1, 2, 3, 99], array_keys($configuredApps), 'AppMenuService should standardize applications and filter invalid app_id entries.');
$assertSame(3, $configuredApps[3]['app_id'] ?? null, 'Embedded application id should be preserved by AppMenuService.');

$staff->app_ids = '1';
$singleApp = $service->getAvailableApps($staff);
$assertSame(1, count($singleApp), 'Single application branch should return one app.');
$assertSame(1, $singleApp[0]['app_id'] ?? null, 'Single application id mismatch.');
$assertSame('company', $singleApp[0]['module'] ?? null, 'Single application module mismatch.');
$assertSame('Company', $singleApp[0]['label'] ?? null, 'Single application label mismatch.');
$assertSame('/company/inquiry/index', $singleApp[0]['homeUrl'] ?? null, 'Single application homeUrl must point to the protected inquiry backend.');
$assertSame(null, $service->getApp($staff, 3), 'AppMenuService applications must not bypass staff authorization.');

$identity = $service->createIdentity($staff, null, [7], ['company/default/index']);
$assertSame(1, $identity->current_app_id, 'Identity should select the only available app.');
$assertSame(Staff::TYPE_NORMAL, $identity->staff_type, 'Normal staff_type should be written to identity.');
$assertSame([7], $identity->getRoleIds(), 'Identity role ids mismatch.');
$assertSame(['company/default/index'], $identity->getPermissions(), 'Identity permissions mismatch.');
$assertTrue($identity->hasApp(1), 'Identity should expose authorized Company app.');

$staff->app_ids = '1,2,99';
$multiApp = $service->getAvailableApps($staff);
$assertSame(2, count($multiApp), 'Multiple application branch should filter unsupported modules.');
$assertSame([1, 2], array_map(static fn(array $app): int => (int)$app['app_id'], $multiApp), 'Multiple application ids mismatch.');
$assertTrue($service->canAccessApp($staff, 2), 'Staff should access the injected secondary Company app.');
$assertSame('company', $multiApp[1]['module'] ?? null, 'Application id 2 module mismatch.');
$assertSame('Company Reports', $multiApp[1]['label'] ?? null, 'Application id 2 label mismatch.');
$assertSame('/company/reports', $multiApp[1]['homeUrl'] ?? null, 'Application id 2 homeUrl mismatch.');
$assertSame('Company 报表后台', $multiApp[1]['description'] ?? null, 'Application id 2 description mismatch.');
$assertSame(null, $service->getApp($staff, 99), 'Unsupported configured modules must not be accessible.');

$identity = $service->createIdentity($staff, 2);
$assertSame(2, $identity->current_app_id, 'Identity should keep a valid selected app.');
$assertTrue($identity->hasApp(2), 'Identity should expose authorized secondary Company app.');

$staff->app_ids = '3';
$embeddedApp = $service->getAvailableApps($staff);
$assertSame([3], array_map(static fn(array $app): int => (int)$app['app_id'], $embeddedApp), 'ApplicationAccessService should consume standardized AppMenuService app_id values.');
$assertSame('Embedded Company', $embeddedApp[0]['label'] ?? null, 'Standardized application label mismatch.');
$assertSame('/embedded-company', $embeddedApp[0]['homeUrl'] ?? null, 'Standardized application homeUrl mismatch.');

$identity = $service->createIdentity($staff, 2);
$assertSame(3, $identity->current_app_id, 'Identity should fall back to the authorized standardized app.');
$assertTrue($identity->hasApp(3), 'Identity should expose authorized standardized app.');

$staff->app_ids = '1,2,99';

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
$assertTrue($service->canAccessApp($staff, 2), 'Super admin should access explicitly authorized secondary Company app.');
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

$resetResponse = static function (): void {
    Yii::$app->response->statusCode = 200;
    Yii::$app->response->headers->removeAll();
    Yii::$app->response->content = null;
    Yii::$app->response->data = null;
};

$renderApplication = static function (Staff $staff) use ($staffAuth, $resetResponse) {
    $staffAuth->staff = $staff;
    $resetResponse();

    $controller = new DefaultController('default', Yii::$app->getModule('home'));

    return $controller->actionApplication();
};

$renderNavbar = static function (?StaffIdentity $identity) use ($staffAuth, $resetResponse): string {
    $staffAuth->identity = $identity;
    $staffAuth->apps = $identity === null ? [] : $identity->available_apps;
    $resetResponse();

    $view = new yii\web\View();
    $view->title = 'Navbar Smoke';

    return $view->renderFile(Yii::getAlias('@app/views/layouts/module-admin/_navbar.php'), [
        'moduleAdmin' => [
            'label' => '用户中心',
        ],
    ]);
};

$staff->status = RbacDefaults::STATUS_ACTIVE;
$staff->type = Staff::TYPE_NORMAL;
$staff->app_ids = '';
$noAppHtml = $renderApplication($staff);
$assertSame(403, Yii::$app->response->statusCode, 'Application action should return HTTP 403 when no app is authorized.');
$assertTrue(is_string($noAppHtml) && strpos($noAppHtml, '当前账号没有可用应用权限') !== false, 'No-app branch should render the independent forbidden page.');

$staff->app_ids = '1';
$singleAppResponse = $renderApplication($staff);
$assertTrue($singleAppResponse instanceof Response, 'Single application branch should return a redirect response.');
$assertSame(302, $singleAppResponse->statusCode, 'Single application branch should redirect.');
$assertSame('/company/inquiry/index', $singleAppResponse->headers->get('Location'), 'Single application branch should redirect to the authorized protected homeUrl.');

$staff->app_ids = '1,2';
$multiAppHtml = $renderApplication($staff);
$assertSame(200, Yii::$app->response->statusCode, 'Multiple application branch should render successfully.');
$companyBackendHref = Html::encode('/company/inquiry/index');
$assertTrue(is_string($multiAppHtml) && strpos($multiAppHtml, 'href="' . $companyBackendHref . '"') !== false, 'Multiple application branch should render the Company protected backend link.');
$assertTrue(is_string($multiAppHtml) && strpos($multiAppHtml, 'href="/company/reports"') !== false, 'Multiple application branch should render the injected secondary Company direct link.');
$legacyHomeUrl = '/' . 'be' . 'ian';
$assertTrue(is_string($multiAppHtml) && strpos($multiAppHtml, 'href="' . $legacyHomeUrl . '"') === false, 'Multiple application branch should not render the legacy direct link.');

$applicationSwitchHref = Html::encode(Url::to(['/home/default/application']));

$staff->app_ids = '1';
$singleNavbarIdentity = $service->createIdentity($staff);
$singleNavbarHtml = $renderNavbar($singleNavbarIdentity);
$assertStringNotContains('切换应用', $singleNavbarHtml, 'Single application navbar should not show the application switch entry.');
$assertStringNotContains('href="' . $applicationSwitchHref . '"', $singleNavbarHtml, 'Single application navbar should not link to the application switch page.');
$assertStringNotContains('href="' . $companyBackendHref . '"', $singleNavbarHtml, 'Navbar must not render the Company single application direct link.');
$assertStringNotContains('href="/company/reports"', $singleNavbarHtml, 'Navbar must not render the injected secondary Company direct link.');

$staff->app_ids = '1,2';
$multiNavbarIdentity = $service->createIdentity($staff, 2);
$multiNavbarHtml = $renderNavbar($multiNavbarIdentity);
$assertStringContains('切换应用', $multiNavbarHtml, 'Multiple application navbar should show the application switch entry.');
$assertStringContains('href="' . $applicationSwitchHref . '"', $multiNavbarHtml, 'Multiple application navbar should link to the application switch page.');
$assertStringNotContains('href="' . $companyBackendHref . '"', $multiNavbarHtml, 'Multiple application navbar must not render the Company direct link.');
$assertStringNotContains('href="/company/reports"', $multiNavbarHtml, 'Multiple application navbar must not render the injected secondary Company direct link.');

$staff->app_ids = '99';
$invalidNavbarApps = $service->getAvailableApps($staff);
$assertSame([], $invalidNavbarApps, 'Unsupported authorized applications should be filtered before navbar rendering.');
$invalidNavbarIdentity = $service->createIdentity($staff);
$invalidNavbarHtml = $renderNavbar($invalidNavbarIdentity);
$assertStringNotContains('切换应用', $invalidNavbarHtml, 'Invalid application navbar should not show the application switch entry.');
$assertStringNotContains('href="' . $applicationSwitchHref . '"', $invalidNavbarHtml, 'Invalid application navbar should not link to the application switch page.');
$assertStringNotContains('href="' . $companyBackendHref . '"', $invalidNavbarHtml, 'Invalid application navbar must not render the Company direct link.');
$assertStringNotContains('href="/company/reports"', $invalidNavbarHtml, 'Invalid application navbar must not render the injected secondary Company direct link.');

echo "ApplicationAccessSmoke passed\n";
