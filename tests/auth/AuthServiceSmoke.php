<?php

use app\common\models\rbac\Staff;
use app\common\services\auth\ApplicationAccessService;
use app\common\services\auth\CaptchaService;
use app\common\services\auth\StaffIdentity;
use app\common\services\auth\StaffAuthService;
use app\common\services\auth\StaffOauthBindService;
use app\common\services\auth\StaffPasswordService;
use app\common\services\rbac\RbacDefaults;

defined('YII_DEBUG') or define('YII_DEBUG', false);
defined('YII_ENV') or define('YII_ENV', 'test');

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';
require $root . '/vendor/yiisoft/yii2/Yii.php';

$_COOKIE['auth_smoke_captcha'] = str_repeat('a', 32);

new yii\web\Application([
    'id' => 'auth-service-smoke',
    'basePath' => $root,
    'aliases' => [
        '@bower' => '@vendor/yidas/yii2-bower-asset/bower',
    ],
    'components' => [
        'request' => [
            'cookieValidationKey' => 'auth-smoke-cookie-key',
            'enableCookieValidation' => false,
            'scriptFile' => $root . '/web/index.php',
            'scriptUrl' => '/index.php',
        ],
        'response' => [
            'class' => yii\web\Response::class,
        ],
        'cache' => [
            'class' => yii\caching\ArrayCache::class,
        ],
    ],
    'params' => [
        'auth' => [
            'authTokenSalt' => 'auth-smoke-token-salt',
            'captchaHashKey' => 'auth-smoke-captcha-key',
            'captchaCookieName' => 'auth_smoke_captcha',
            'captchaExpire' => 120,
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

$assertSame = static function ($expected, $actual, string $message) use ($fail): void {
    if ($expected !== $actual) {
        $fail($message . ' Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
};

$assertNotSame = static function ($expectedNot, $actual, string $message) use ($fail): void {
    if ($expectedNot === $actual) {
        $fail($message);
    }
};

class AuthServiceSmokeCaptchaService extends CaptchaService
{
    public bool $valid = true;

    public function validate(string $input): bool
    {
        return $this->valid;
    }
}

class AuthServiceSmokeApplicationAccessService extends ApplicationAccessService
{
    public array $apps = [];

    public function getAvailableApps(Staff $staff): array
    {
        return $this->apps;
    }

    public function createIdentity(Staff $staff, ?int $currentAppId = null, array $roleIds = [], array $permissions = []): StaffIdentity
    {
        if ($currentAppId === null) {
            $currentAppId = (int)($this->apps[0]['app_id'] ?? 0);
        }

        return new StaffIdentity([
            'uid' => (int)$staff->uid,
            'merchant_id' => (int)$staff->merchant_id,
            'current_app_id' => $currentAppId,
            'staff_type' => (int)$staff->type,
            'login_name' => (string)$staff->login_name,
            'nickname' => (string)$staff->nickname,
            'mobile' => (string)$staff->mobile,
            'email' => (string)$staff->email,
            'avatar' => (string)$staff->avatar,
            'available_apps' => $this->apps,
            'role_ids' => $roleIds,
            'permissions' => $permissions,
        ]);
    }
}

class AuthServiceSmokeStaffOauthBindService extends StaffOauthBindService
{
    public bool $bound = false;
    public int $checks = 0;

    public function hasActiveWechatOpenBind(Staff $staff): bool
    {
        $this->checks++;

        return $this->bound;
    }
}

class AuthServiceSmokeStaffAuthService extends StaffAuthService
{
    public ?Staff $staff = null;
    public AuthServiceSmokeCaptchaService $captcha;
    public AuthServiceSmokeApplicationAccessService $apps;
    public AuthServiceSmokeStaffOauthBindService $binds;

    protected function findStaffByLoginName(string $loginName): ?Staff
    {
        return $this->staff !== null && (string)$this->staff->login_name === $loginName ? $this->staff : null;
    }

    protected function captchaService(): CaptchaService
    {
        return $this->captcha;
    }

    protected function applicationAccessService(): ApplicationAccessService
    {
        return $this->apps;
    }

    protected function staffOauthBindService(): StaffOauthBindService
    {
        return $this->binds;
    }

    protected function createIdentity(Staff $staff, ?int $appId): StaffIdentity
    {
        return $this->applicationAccessService()->createIdentity($staff, $appId);
    }
}

$staff = new class extends Staff {
    public $uid = 1001;
    public $login_name = 'smoke_user';
    public $login_pwd = '';
    public $login_salt = '';
    public $status = RbacDefaults::STATUS_ACTIVE;
    public $merchant_id = 9;
};

$plainPassword = 'SmokePass-7815';
$staff->login_salt = 'smoke-salt-7815';
$staff->login_pwd = md5($plainPassword . md5($staff->login_salt));
$assertTrue(StaffPasswordService::validateStaffPassword($staff, $plainPassword), 'Staff password hash should validate.');
$assertFalse(StaffPasswordService::validateStaffPassword($staff, 'wrong-password'), 'Wrong staff password should be rejected.');

$legacySalt = 'legacy-salt-7815';
$legacyHash = md5($plainPassword . md5($legacySalt));
$assertTrue(StaffPasswordService::validateHash($plainPassword, $legacyHash, $legacySalt), 'Legacy cms_v2 password hash should validate.');
$assertFalse(StaffPasswordService::validateHash('wrong-password', $legacyHash, $legacySalt), 'Wrong legacy password should be rejected.');

$authService = new StaffAuthService([
    'cookieHardcodedSalt' => 'auth-smoke-token-salt',
]);
$tokenMethod = new ReflectionMethod($authService, 'generateAuthToken');
$tokenMethod->setAccessible(true);

$payload = [
    'v' => 1,
    'uid' => $staff->uid,
    'login_name' => $staff->login_name,
    'merchant_id' => $staff->merchant_id,
    'issued_at' => time() - 10,
    'expires_at' => time() + 120,
];

$token = $tokenMethod->invoke($authService, $staff, $payload);
$staff->status = RbacDefaults::STATUS_INACTIVE;
$invalidatedByStatus = $tokenMethod->invoke($authService, $staff, $payload);
$assertNotSame($token, $invalidatedByStatus, 'Auth token should change when staff status changes.');

$staff->status = RbacDefaults::STATUS_ACTIVE;
$staff->login_pwd = md5(($plainPassword . '-rotated') . md5($staff->login_salt));
$invalidatedByPassword = $tokenMethod->invoke($authService, $staff, $payload);
$assertNotSame($token, $invalidatedByPassword, 'Auth token should change when password hash changes.');

$makeLoginStaff = static function (string $loginName, string $password): Staff {
    $staff = new class extends Staff {
        public $uid = 2001;
        public $login_name = '';
        public $login_pwd = '';
        public $login_salt = '';
        public $status = RbacDefaults::STATUS_ACTIVE;
        public $merchant_id = 9;
        public $app_ids = '1';
        public $type = Staff::TYPE_NORMAL;
        public $nickname = 'Smoke Login User';
        public $mobile = '';
        public $email = '';
        public $avatar = '';
    };
    $staff->login_name = $loginName;
    $staff->login_salt = 'login-salt-' . substr(md5($loginName), 0, 12);
    $staff->login_pwd = md5($password . md5($staff->login_salt));

    return $staff;
};

$makeLoginService = static function (Staff $staff, bool $bound): AuthServiceSmokeStaffAuthService {
    $service = new AuthServiceSmokeStaffAuthService([
        'cookieHardcodedSalt' => 'auth-smoke-token-salt',
    ]);
    $service->staff = $staff;
    $service->captcha = new AuthServiceSmokeCaptchaService();
    $service->apps = new AuthServiceSmokeApplicationAccessService();
    $service->apps->apps = [[
        'app_id' => 1,
        'module' => 'company',
        'label' => 'Company',
        'homeUrl' => '/company/inquiry/index',
        'brand' => 'Company',
    ]];
    $service->binds = new AuthServiceSmokeStaffOauthBindService();
    $service->binds->bound = $bound;

    return $service;
};

$resetResponse = static function (): void {
    Yii::$app->set('response', [
        'class' => yii\web\Response::class,
    ]);
};

$loginPassword = 'LoginPass-7815';
$unboundLoginService = $makeLoginService($makeLoginStaff('unbound_user', $loginPassword), false);
$resetResponse();
$unboundResult = $unboundLoginService->login('unbound_user', $loginPassword, 'K7P2', false);
$assertTrue($unboundResult['success'], 'Unbound staff password login should keep the original success path.');
$assertSame('OK', $unboundResult['code'], 'Unbound staff password login should return OK for one app.');
$assertSame('/company/inquiry/index', $unboundResult['data']['redirect_url'] ?? null, 'Single Company app login should redirect to the protected Company backend.');
$assertSame(1, $unboundResult['data']['staff']['current_app_id'] ?? null, 'Single Company app login should select app id 1.');
$assertSame(1, $unboundResult['data']['apps'][0]['app_id'] ?? null, 'Single Company app should be exposed in login data.');
$assertSame('company', $unboundResult['data']['apps'][0]['module'] ?? null, 'Single Company app module mismatch.');
$assertSame('Company', $unboundResult['data']['apps'][0]['label'] ?? null, 'Single Company app label mismatch.');
$assertSame('/company/inquiry/index', $unboundResult['data']['apps'][0]['homeUrl'] ?? null, 'Single Company app homeUrl should point to the protected backend.');
$assertSame('/company/inquiry/index', $unboundResult['data']['apps'][0]['home_url'] ?? null, 'Single Company app home_url should point to the protected backend.');
$assertSame(1, $unboundLoginService->binds->checks, 'Wechat bind check should run after password validation.');
$assertTrue(Yii::$app->response->cookies->has('icp_staff_auth'), 'Unbound password login should issue staff auth cookie.');
$assertTrue(Yii::$app->response->cookies->has('icp_current_app'), 'Unbound password login should issue current app cookie.');
$assertSame('1', (string)Yii::$app->response->cookies->get('icp_current_app')->value, 'Unbound password login should issue the Company app cookie.');

$forbiddenLoginService = $makeLoginService($makeLoginStaff('forbidden_user', $loginPassword), false);
$forbiddenLoginService->apps->apps = [];
$resetResponse();
$forbiddenResult = $forbiddenLoginService->login('forbidden_user', $loginPassword, 'K7P2', false);
$assertFalse($forbiddenResult['success'], 'Staff without Company app authorization should be rejected.');
$assertSame('APP_FORBIDDEN', $forbiddenResult['code'], 'Staff without Company app authorization should receive the app forbidden code.');
$assertFalse(Yii::$app->response->cookies->has('icp_staff_auth'), 'Forbidden app login must not issue staff auth cookie.');
$assertFalse(Yii::$app->response->cookies->has('icp_current_app'), 'Forbidden app login must not issue current app cookie.');

$multiAppLoginService = $makeLoginService($makeLoginStaff('multi_app_user', $loginPassword), false);
$multiAppLoginService->apps->apps[] = [
    'app_id' => 2,
    'module' => 'company',
    'label' => 'Company Reports',
    'homeUrl' => '/company/reports',
    'brand' => 'Company Reports',
];
$resetResponse();
$multiAppResult = $multiAppLoginService->login('multi_app_user', $loginPassword, 'K7P2', false);
$assertTrue($multiAppResult['success'], 'Injected multi-app login should authenticate before app selection.');
$assertSame('NEED_APP_SELECT', $multiAppResult['code'], 'Injected multi-app login should require application selection.');
$assertSame(\yii\helpers\Url::to(['/home/default/application']), $multiAppResult['data']['redirect_url'] ?? null, 'Injected multi-app login should redirect to the application selector.');
$assertSame(0, $multiAppResult['data']['staff']['current_app_id'] ?? null, 'Injected multi-app login should not select an app before choice.');
$assertSame([1, 2], array_map(static fn(array $app): int => (int)$app['app_id'], $multiAppResult['data']['apps'] ?? []), 'Injected multi-app login should expose both available apps.');

$boundLoginService = $makeLoginService($makeLoginStaff('bound_user', $loginPassword), true);
$resetResponse();
$boundResult = $boundLoginService->login('bound_user', $loginPassword, 'K7P2', false);
$assertFalse($boundResult['success'], 'Wechat-bound staff password login should be rejected.');
$assertSame('WECHAT_OPEN_PASSWORD_DISABLED', $boundResult['code'], 'Wechat-bound staff should receive the password disabled code.');
$assertSame(1, $boundLoginService->binds->checks, 'Wechat bind check should run for a valid password.');
$assertFalse(Yii::$app->response->cookies->has('icp_staff_auth'), 'Wechat-bound rejected password login must not issue staff auth cookie.');
$assertFalse(Yii::$app->response->cookies->has('icp_current_app'), 'Wechat-bound rejected password login must not issue current app cookie.');

$boundLoginService->binds->bound = false;
$resetResponse();
$unboundAgainResult = $boundLoginService->login('bound_user', $loginPassword, 'K7P2', false);
$assertTrue($unboundAgainResult['success'], 'Password login should recover after the wechat bind is removed.');
$assertSame('OK', $unboundAgainResult['code'], 'Unbound-again staff password login should return OK for one app.');
$assertSame('/company/inquiry/index', $unboundAgainResult['data']['redirect_url'] ?? null, 'Unbound-again staff password login should redirect to the protected Company backend.');
$assertSame(2, $boundLoginService->binds->checks, 'Wechat bind check should run again after unbind.');
$assertTrue(Yii::$app->response->cookies->has('icp_staff_auth'), 'Unbound-again password login should issue staff auth cookie.');
$assertTrue(Yii::$app->response->cookies->has('icp_current_app'), 'Unbound-again password login should issue current app cookie.');

$wrongPasswordService = $makeLoginService($makeLoginStaff('wrong_password_user', $loginPassword), true);
$resetResponse();
$wrongPasswordResult = $wrongPasswordService->login('wrong_password_user', 'wrong-password', 'K7P2', false);
$assertFalse($wrongPasswordResult['success'], 'Wrong password should still be rejected normally.');
$assertSame('PASSWORD_INVALID', $wrongPasswordResult['code'], 'Wrong password must not reveal wechat binding state.');
$assertSame(0, $wrongPasswordService->binds->checks, 'Wechat bind check must not run before password validation succeeds.');

$captcha = new CaptchaService();
$hashMethod = new ReflectionMethod($captcha, 'hashCode');
$hashMethod->setAccessible(true);
$cacheKeyMethod = new ReflectionMethod($captcha, 'cacheKey');
$cacheKeyMethod->setAccessible(true);

$captchaId = str_repeat('a', 32);
$captchaInput = 'K7P2';
$cacheKey = $cacheKeyMethod->invoke($captcha, $captchaId);
Yii::$app->cache->set($cacheKey, [
    'hash' => $hashMethod->invoke($captcha, $captchaInput),
    'expiresAt' => time() + 120,
], 120);

$assertTrue($captcha->validate($captchaInput), 'Captcha should validate with the cached digest.');
$assertFalse($captcha->validate($captchaInput), 'Captcha should be one-time and fail after first validation.');

echo "AuthServiceSmoke passed\n";
