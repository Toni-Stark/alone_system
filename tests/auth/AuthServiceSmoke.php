<?php

use app\common\models\rbac\Staff;
use app\common\services\auth\CaptchaService;
use app\common\services\auth\StaffAuthService;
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

$assertNotSame = static function ($expectedNot, $actual, string $message) use ($fail): void {
    if ($expectedNot === $actual) {
        $fail($message);
    }
};

$staff = new class extends Staff {
    public $uid = 1001;
    public $login_name = 'smoke_user';
    public $login_pwd = '';
    public $login_salt = '';
    public $status = RbacDefaults::STATUS_ACTIVE;
    public $merchant_id = 9;
};

$plainPassword = 'SmokePass-7815';
$staff->login_pwd = Yii::$app->security->generatePasswordHash($plainPassword);
$assertTrue(StaffPasswordService::validateStaffPassword($staff, $plainPassword), 'Yii password hash should validate.');
$assertFalse(StaffPasswordService::validateStaffPassword($staff, 'wrong-password'), 'Wrong Yii password should be rejected.');

$legacySalt = 'legacy-salt-7815';
$legacyHash = md5($plainPassword . md5($legacySalt));
$assertTrue(StaffPasswordService::validateHash($plainPassword, $legacyHash, $legacySalt), 'Legacy cms_v2 password hash should validate.');
$assertFalse(StaffPasswordService::validateHash('wrong-password', $legacyHash, $legacySalt), 'Wrong legacy password should be rejected.');

$authService = new StaffAuthService([
    'authTokenSalt' => 'auth-smoke-token-salt',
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
$staff->login_pwd = Yii::$app->security->generatePasswordHash($plainPassword . '-rotated');
$invalidatedByPassword = $tokenMethod->invoke($authService, $staff, $payload);
$assertNotSame($token, $invalidatedByPassword, 'Auth token should change when password hash changes.');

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

echo "AuthService smoke passed.\n";
