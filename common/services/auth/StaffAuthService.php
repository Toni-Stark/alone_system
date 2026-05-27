<?php

namespace app\common\services\auth;

use app\common\models\rbac\Action;
use app\common\models\rbac\Role;
use app\common\models\rbac\RoleAction;
use app\common\models\rbac\Staff;
use app\common\models\rbac\StaffRole;
use app\common\services\rbac\RbacDefaults;
use RuntimeException;
use Yii;
use yii\base\BaseObject;
use yii\helpers\Url;
use yii\web\Cookie;

class StaffAuthService extends BaseObject
{
    private const COOKIE_VERSION = 1;
    private const TOKEN_ALGO = 'sha256';

    public array $loginUrl = ['/home/user/login'];
    public array $forbiddenUrl = ['/home/default/forbidden'];
    public array $applicationUrl = ['/home/default/application'];
    public string $authCookieName = 'icp_staff_auth';
    public string $captchaCookieName = 'icp_captcha_id';
    public string $applicationCookieName = 'icp_current_app';
    public string $authTokenSalt = '';
    public int $tokenExpire = 7200;
    public int $rememberExpire = 1209600;
    public int $captchaExpire = 300;

    private ?Staff $currentStaff = null;
    private ?StaffIdentity $currentIdentity = null;
    private bool $resolved = false;
    private ?CaptchaService $captchaService = null;
    private ?ApplicationAccessService $applicationAccessService = null;
    private ?StaffOauthBindService $staffOauthBindService = null;

    public function login(string $loginName, string $password, string $captcha, bool $remember = false, ?int $appId = null): array
    {
        $loginName = trim($loginName);
        $password = (string)$password;
        $captcha = trim($captcha);

        if ($loginName === '') {
            return $this->failure('PARAM_LOGIN_NAME_REQUIRED', '请输入账号。');
        }
        if ($password === '') {
            return $this->failure('PARAM_PASSWORD_REQUIRED', '请输入密码。');
        }
        if ($captcha === '') {
            return $this->failure('PARAM_CAPTCHA_REQUIRED', '请输入验证码。', ['refresh_captcha' => true]);
        }
        if (!$this->captchaService()->validate($captcha)) {
            return $this->failure('CAPTCHA_INVALID', '验证码错误或已过期，请重新输入。', ['refresh_captcha' => true]);
        }

        $staff = $this->findStaffByLoginName($loginName);
        if ($staff === null) {
            return $this->failure('STAFF_NOT_FOUND', '账号不存在或不可登录。', ['refresh_captcha' => true]);
        }
        if (!$this->isStaffActive($staff)) {
            $this->clearAuthCookie();

            return $this->failure('STAFF_DISABLED', '账号已禁用。', ['refresh_captcha' => true]);
        }
        if (!$staff->validatePassword($password)) {
            return $this->failure('PASSWORD_INVALID', '账号或密码错误。', ['refresh_captcha' => true]);
        }
        if ($this->staffOauthBindService()->hasActiveWechatOpenBind($staff)) {
            return $this->failure('WECHAT_OPEN_PASSWORD_DISABLED', '已绑定微信，请使用微信扫码登录。', ['refresh_captcha' => true]);
        }

        return $this->loginResolvedStaff($staff, $remember, $appId);
    }

    public function loginResolvedStaff(Staff $staff, bool $remember = false, ?int $appId = null): array
    {
        $apps = $this->applicationAccessService()->getAvailableApps($staff);
        if ($apps === []) {
            $this->clearAuthCookie();

            return $this->failure('APP_FORBIDDEN', '当前账号没有可用应用权限。');
        }

        $needsAppSelect = count($apps) > 1 && $appId === null;
        $selectedAppId = $needsAppSelect ? 0 : $this->resolveSelectedAppId($apps, $appId);
        if ($appId !== null && $selectedAppId === 0) {
            return $this->failure('APP_FORBIDDEN', '无权访问该应用。');
        }

        $this->issueAuthCookie($staff, $remember);
        if ($selectedAppId > 0 && (count($apps) === 1 || $appId !== null)) {
            $this->issueApplicationCookie($selectedAppId, $remember);
        } elseif (count($apps) > 1) {
            $this->clearApplicationCookie();
        }

        $this->resetResolvedState();
        $this->currentStaff = $staff;
        $this->currentIdentity = $this->createIdentity($staff, $needsAppSelect ? 0 : ($selectedAppId ?: null));
        $this->resolved = true;

        $code = $needsAppSelect ? 'NEED_APP_SELECT' : 'OK';

        return [
            'success' => true,
            'code' => $code,
            'message' => $code === 'OK' ? '登录成功。' : '请选择要进入的应用。',
            'data' => [
                'redirect_url' => $this->resolveRedirectUrl($apps, $selectedAppId, $code),
                'staff' => $this->currentIdentity->toSafeArray(),
                'apps' => $this->formatApps($apps),
            ],
        ];
    }

    public function logout(): void
    {
        $this->clearAuthCookie();
        $this->clearApplicationCookie();
        $this->captchaService()->clear();
        $this->resetResolvedState();
    }

    public function requireLogin(): bool
    {
        return $this->getCurrentIdentity() !== null;
    }

    public function getCurrentStaff(): ?Staff
    {
        $this->resolveCurrentIdentity();

        return $this->currentStaff;
    }

    public function getCurrentIdentity(): ?StaffIdentity
    {
        $this->resolveCurrentIdentity();

        return $this->currentIdentity;
    }

    public function getCurrentAppId(): int
    {
        $identity = $this->getCurrentIdentity();

        return $identity ? (int)$identity->current_app_id : 0;
    }

    public function getCurrentApps(): array
    {
        $identity = $this->getCurrentIdentity();

        return $identity ? $identity->available_apps : [];
    }

    public function getRoleIds(): array
    {
        $identity = $this->getCurrentIdentity();

        return $identity ? $identity->getRoleIds() : [];
    }

    public function getPermissions(): array
    {
        $identity = $this->getCurrentIdentity();

        return $identity ? $identity->getPermissions() : [];
    }

    public function isSuperAdmin(): bool
    {
        $identity = $this->getCurrentIdentity();
        if ($identity !== null) {
            return $identity->isSuperAdmin();
        }

        $staff = $this->getCurrentStaff();

        return $staff !== null && (int)$staff->type === Staff::TYPE_ADMIN;
    }

    public function canAccessApp(int $appId): bool
    {
        $staff = $this->getCurrentStaff();
        if ($staff === null) {
            return false;
        }

        return $this->applicationAccessService()->canAccessApp($staff, $appId);
    }

    public function switchApplication(int $appId, bool $remember = false): array
    {
        $staff = $this->getCurrentStaff();
        if ($staff === null) {
            return $this->failure('UNAUTHENTICATED', '请先登录。');
        }

        $app = $this->applicationAccessService()->getApp($staff, $appId);
        if ($app === null) {
            return $this->failure('APP_FORBIDDEN', '无权访问该应用。');
        }

        $this->issueApplicationCookie($appId, $remember);
        $this->currentIdentity = $this->createIdentity($staff, $appId);

        return [
            'success' => true,
            'code' => 'OK',
            'message' => '应用切换成功。',
            'data' => [
                'redirect_url' => (string)($app['homeUrl'] ?? '/'),
            ],
        ];
    }

    public function issueAuthCookie(Staff $staff, bool $remember = false): void
    {
        $ttl = $remember ? $this->rememberExpireSeconds() : $this->tokenExpireSeconds();
        $payload = [
            'v' => self::COOKIE_VERSION,
            'uid' => (int)$staff->uid,
            'login_name' => (string)$staff->login_name,
            'merchant_id' => (int)$staff->merchant_id,
            'issued_at' => time(),
            'expires_at' => time() + $ttl,
        ];
        $cookieValue = $this->encodeCookieValue($payload, $this->generateAuthToken($staff, $payload));

        Yii::$app->response->cookies->add(new Cookie([
            'name' => $this->authCookieName(),
            'value' => $cookieValue,
            'expire' => (int)$payload['expires_at'],
            'path' => '/',
            'httpOnly' => true,
            'secure' => $this->isSecureRequest(),
            'sameSite' => Cookie::SAME_SITE_LAX,
        ]));
    }

    public function clearAuthCookie(): void
    {
        Yii::$app->response->cookies->remove(new Cookie([
            'name' => $this->authCookieName(),
            'path' => '/',
            'httpOnly' => true,
            'secure' => $this->isSecureRequest(),
            'sameSite' => Cookie::SAME_SITE_LAX,
        ]));
        $this->clearApplicationCookie();
        $this->resetResolvedState();
    }

    private function resolveCurrentIdentity(): void
    {
        if ($this->resolved) {
            return;
        }

        $this->resolved = true;
        $cookieValue = trim((string)Yii::$app->request->cookies->getValue($this->authCookieName(), ''));
        if ($cookieValue === '') {
            return;
        }

        $parsed = $this->decodeCookieValue($cookieValue);
        if ($parsed === null) {
            $this->clearInvalidAuthState();

            return;
        }

        [$payload, $token] = $parsed;
        $uid = (int)($payload['uid'] ?? 0);
        $loginName = (string)($payload['login_name'] ?? '');
        $merchantId = (int)($payload['merchant_id'] ?? 0);
        $expiresAt = (int)($payload['expires_at'] ?? 0);

        if ($uid <= 0 || $loginName === '' || $expiresAt <= time()) {
            $this->clearInvalidAuthState();

            return;
        }

        $staff = Staff::findOne(['uid' => $uid]);
        if ($staff === null || !$this->isStaffActive($staff)) {
            $this->clearInvalidAuthState();

            return;
        }

        if ((string)$staff->login_name !== $loginName || (int)$staff->merchant_id !== $merchantId) {
            $this->clearInvalidAuthState();

            return;
        }

        $expectedToken = $this->generateAuthToken($staff, $payload);
        if (!hash_equals($expectedToken, $token)) {
            $this->clearInvalidAuthState();

            return;
        }

        $appId = $this->resolveCurrentAppId($staff);
        if ($appId <= 0) {
            return;
        }

        $this->currentStaff = $staff;
        $this->currentIdentity = $this->createIdentity($staff, $appId > 0 ? $appId : null);
    }

    private function generateAuthToken(Staff $staff, array $payload): string
    {
        $message = implode('|', [
            (int)$staff->uid,
            (string)$staff->login_name,
            (string)$staff->login_pwd,
            (string)$staff->login_salt,
            (int)$staff->status,
            (int)$staff->merchant_id,
            (int)($payload['v'] ?? self::COOKIE_VERSION),
            (int)($payload['issued_at'] ?? 0),
            (int)($payload['expires_at'] ?? 0),
        ]);

        return hash_hmac(self::TOKEN_ALGO, $message, $this->tokenSalt());
    }

    protected function createIdentity(Staff $staff, ?int $appId): StaffIdentity
    {
        $roleIds = $appId ? $this->queryRoleIds($staff, $appId) : [];
        $permissions = $roleIds === [] ? [] : $this->queryPermissions($roleIds, $staff, (int)$appId);

        return $this->applicationAccessService()->createIdentity($staff, $appId, $roleIds, $permissions);
    }

    private function resolveCurrentAppId(Staff $staff): int
    {
        $apps = $this->applicationAccessService()->getAvailableApps($staff);
        if ($apps === []) {
            $this->clearInvalidAuthState();

            return 0;
        }

        $cookieAppId = $this->readApplicationCookie();
        if ($cookieAppId > 0 && $this->resolveSelectedAppId($apps, $cookieAppId) > 0) {
            return $cookieAppId;
        }

        if ($cookieAppId > 0) {
            $this->clearApplicationCookie();
        }

        return (int)$apps[0]['app_id'];
    }

    private function resolveSelectedAppId(array $apps, ?int $appId): int
    {
        if ($appId === null || $appId <= 0) {
            return (int)($apps[0]['app_id'] ?? 0);
        }

        foreach ($apps as $app) {
            if ((int)($app['app_id'] ?? 0) === $appId) {
                return $appId;
            }
        }

        return 0;
    }

    private function queryRoleIds(Staff $staff, int $appId): array
    {
        $roleIds = StaffRole::find()
            ->alias('sr')
            ->select('sr.role_id')
            ->innerJoin(['r' => Role::tableName()], 'r.id = sr.role_id')
            ->andWhere([
                'sr.staff_id' => (int)$staff->uid,
                'sr.app_id' => $appId,
                'sr.status' => RbacDefaults::STATUS_ACTIVE,
                'r.merchant_id' => (int)$staff->merchant_id,
                'r.app_id' => $appId,
                'r.status' => RbacDefaults::STATUS_ACTIVE,
            ])
            ->distinct()
            ->column();

        return $this->normalizeIntList($roleIds);
    }

    private function queryPermissions(array $roleIds, Staff $staff, int $appId): array
    {
        $rows = Action::find()
            ->alias('a')
            ->select(['a.url'])
            ->innerJoin(['ra' => RoleAction::tableName()], 'ra.action_id = a.id')
            ->innerJoin(['r' => Role::tableName()], 'r.id = ra.role_id')
            ->andWhere([
                'ra.status' => RbacDefaults::STATUS_ACTIVE,
                'ra.role_id' => $roleIds,
                'r.merchant_id' => (int)$staff->merchant_id,
                'r.app_id' => $appId,
                'r.status' => RbacDefaults::STATUS_ACTIVE,
                'a.merchant_id' => (int)$staff->merchant_id,
                'a.app_id' => $appId,
                'a.status' => RbacDefaults::STATUS_ACTIVE,
            ])
            ->distinct()
            ->asArray()
            ->all();

        $permissions = [];
        foreach ($rows as $row) {
            foreach (preg_split('/\r\n|\r|\n/', (string)($row['url'] ?? '')) as $url) {
                $url = trim($url);
                if ($url !== '') {
                    $permissions[$url] = $url;
                }
            }
        }

        ksort($permissions);

        return array_values($permissions);
    }

    protected function findStaffByLoginName(string $loginName): ?Staff
    {
        return Staff::find()
            ->andWhere(['login_name' => $loginName])
            ->one();
    }

    protected function isStaffActive(Staff $staff): bool
    {
        return (int)$staff->status === RbacDefaults::STATUS_ACTIVE;
    }

    private function issueApplicationCookie(int $appId, bool $remember = false): void
    {
        Yii::$app->response->cookies->add(new Cookie([
            'name' => $this->applicationCookieName(),
            'value' => (string)$appId,
            'expire' => time() + ($remember ? $this->rememberExpireSeconds() : $this->tokenExpireSeconds()),
            'path' => '/',
            'httpOnly' => true,
            'secure' => $this->isSecureRequest(),
            'sameSite' => Cookie::SAME_SITE_LAX,
        ]));
    }

    private function clearApplicationCookie(): void
    {
        Yii::$app->response->cookies->remove(new Cookie([
            'name' => $this->applicationCookieName(),
            'path' => '/',
            'httpOnly' => true,
            'secure' => $this->isSecureRequest(),
            'sameSite' => Cookie::SAME_SITE_LAX,
        ]));
    }

    private function readApplicationCookie(): int
    {
        $value = trim((string)Yii::$app->request->cookies->getValue($this->applicationCookieName(), ''));

        return preg_match('/^\d+$/', $value) ? (int)$value : 0;
    }

    private function encodeCookieValue(array $payload, string $token): string
    {
        return $this->base64UrlEncode(json_encode($payload, JSON_UNESCAPED_SLASHES)) . '.' . $token;
    }

    private function decodeCookieValue(string $cookieValue): ?array
    {
        $parts = explode('.', $cookieValue, 2);
        if (count($parts) !== 2 || !preg_match('/^[a-f0-9]{64}$/i', $parts[1])) {
            return null;
        }

        $json = $this->base64UrlDecode($parts[0]);
        if ($json === false) {
            return null;
        }

        $payload = json_decode($json, true);
        if (!is_array($payload)) {
            return null;
        }

        return [$payload, strtolower($parts[1])];
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $value)
    {
        $padding = strlen($value) % 4;
        if ($padding > 0) {
            $value .= str_repeat('=', 4 - $padding);
        }

        return base64_decode(strtr($value, '-_', '+/'), true);
    }

    private function tokenSalt(): string
    {
        $salt = trim($this->authTokenSalt);
        if ($salt !== '') {
            return $salt;
        }

        $params = Yii::$app->params['auth'] ?? [];
        $salt = trim((string)($params['authTokenSalt'] ?? ''));
        if ($salt !== '') {
            return $salt;
        }

        $salt = trim((string)(Yii::$app->request->cookieValidationKey ?? ''));
        if ($salt !== '') {
            return $salt;
        }

        if (defined('YII_ENV_DEV') && YII_ENV_DEV) {
            return 'icp-platform-development-auth-token-salt';
        }

        throw new RuntimeException('Staff auth token salt is not configured.');
    }

    private function resolveRedirectUrl(array $apps, int $selectedAppId, string $code): string
    {
        if ($code === 'NEED_APP_SELECT') {
            return Url::to($this->applicationUrl);
        }

        foreach ($apps as $app) {
            if ((int)$app['app_id'] === $selectedAppId) {
                return (string)($app['homeUrl'] ?? '/');
            }
        }

        return Url::to($this->applicationUrl);
    }

    private function formatApps(array $apps): array
    {
        return array_map(static function (array $app): array {
            $homeUrl = (string)($app['homeUrl'] ?? '');

            return [
                'app_id' => (int)($app['app_id'] ?? 0),
                'module' => (string)($app['module'] ?? ''),
                'label' => (string)($app['label'] ?? ''),
                'homeUrl' => $homeUrl,
                'home_url' => $homeUrl,
                'brand' => (string)($app['brand'] ?? ''),
            ];
        }, $apps);
    }

    protected function captchaService(): CaptchaService
    {
        if ($this->captchaService === null) {
            $this->captchaService = new CaptchaService();
        }

        return $this->captchaService;
    }

    protected function applicationAccessService(): ApplicationAccessService
    {
        if ($this->applicationAccessService === null) {
            $this->applicationAccessService = new ApplicationAccessService();
        }

        return $this->applicationAccessService;
    }

    protected function staffOauthBindService(): StaffOauthBindService
    {
        if ($this->staffOauthBindService === null) {
            $this->staffOauthBindService = new StaffOauthBindService();
        }

        return $this->staffOauthBindService;
    }

    private function failure(string $code, string $message, array $data = []): array
    {
        return [
            'success' => false,
            'code' => $code,
            'message' => $message,
            'data' => $data,
        ];
    }

    private function normalizeIntList(array $items): array
    {
        $values = [];
        foreach ($items as $item) {
            $item = (int)$item;
            if ($item > 0) {
                $values[$item] = $item;
            }
        }

        ksort($values);

        return array_values($values);
    }

    private function tokenExpireSeconds(): int
    {
        return max(60, (int)$this->tokenExpire);
    }

    private function rememberExpireSeconds(): int
    {
        return max($this->tokenExpireSeconds(), (int)$this->rememberExpire);
    }

    private function authCookieName(): string
    {
        return trim($this->authCookieName) !== '' ? trim($this->authCookieName) : 'icp_staff_auth';
    }

    private function applicationCookieName(): string
    {
        return trim($this->applicationCookieName) !== '' ? trim($this->applicationCookieName) : 'icp_current_app';
    }

    private function isSecureRequest(): bool
    {
        return method_exists(Yii::$app->request, 'getIsSecureConnection')
            && Yii::$app->request->getIsSecureConnection();
    }

    private function clearInvalidAuthState(): void
    {
        $this->clearAuthCookie();
        $this->resolved = true;
    }

    private function resetResolvedState(): void
    {
        $this->currentStaff = null;
        $this->currentIdentity = null;
        $this->resolved = false;
    }
}
