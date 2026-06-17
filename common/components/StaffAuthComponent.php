<?php

namespace app\common\components;

use app\common\models\rbac\Staff;
use app\common\services\auth\StaffAuthService;
use app\common\services\auth\StaffIdentity;
use yii\base\Component;

class StaffAuthComponent extends Component
{
    public array $loginUrl = ['/home/user/login'];
    public array $forbiddenUrl = ['/home/default/forbidden'];
    public array $applicationUrl = ['/home/default/application'];
    public string $authCookieName = 'icp_staff_auth';
    public string $captchaCookieName = 'icp_captcha_id';
    public string $applicationCookieName = 'icp_current_app';
    public string $cookieDomain = '';
    public string $cookieHardcodedSalt = '';
    public int $loginSaltLength = 32;
    public int $tokenExpire = 7200;
    public int $rememberExpire = 1209600;
    public int $captchaExpire = 300;

    private ?StaffAuthService $service = null;

    public function login(string $loginName, string $password, string $captcha, bool $remember = false, ?int $appId = null): array
    {
        return $this->service()->login($loginName, $password, $captcha, $remember, $appId);
    }

    public function loginResolvedStaff(Staff $staff, bool $remember = false, ?int $appId = null): array
    {
        return $this->service()->loginResolvedStaff($staff, $remember, $appId);
    }

    public function logout(): void
    {
        $this->service()->logout();
    }

    public function requireLogin(): bool
    {
        return $this->service()->requireLogin();
    }

    public function getIdentity(): ?StaffIdentity
    {
        return $this->service()->getCurrentIdentity();
    }

    public function getStaff(): ?Staff
    {
        return $this->service()->getCurrentStaff();
    }

    public function getCurrentStaff(): ?Staff
    {
        return $this->getStaff();
    }

    public function getApps(): array
    {
        return $this->service()->getCurrentApps();
    }

    public function getAppId(): int
    {
        return $this->service()->getCurrentAppId();
    }

    public function getRoles(): array
    {
        return $this->service()->getRoleIds();
    }

    public function getRoleIds(): array
    {
        return $this->service()->getRoleIds();
    }

    public function getPermissions(): array
    {
        return $this->service()->getPermissions();
    }

    public function isSuperAdmin(): bool
    {
        return $this->service()->isSuperAdmin();
    }

    public function getIsSuperAdmin(): bool
    {
        return $this->isSuperAdmin();
    }

    public function getIsGuest(): bool
    {
        return $this->getIdentity() === null;
    }

    public function canAccessApp(int $appId): bool
    {
        return $this->service()->canAccessApp($appId);
    }

    public function switchApplication(int $appId, bool $remember = false): array
    {
        return $this->service()->switchApplication($appId, $remember);
    }

    public function getService(): StaffAuthService
    {
        return $this->service();
    }

    private function service(): StaffAuthService
    {
        if ($this->service === null) {
            $this->service = new StaffAuthService([
                'loginUrl' => $this->loginUrl,
                'forbiddenUrl' => $this->forbiddenUrl,
                'applicationUrl' => $this->applicationUrl,
                'authCookieName' => $this->authCookieName,
                'captchaCookieName' => $this->captchaCookieName,
                'applicationCookieName' => $this->applicationCookieName,
                'cookieDomain' => $this->cookieDomain,
                'cookieHardcodedSalt' => $this->cookieHardcodedSalt,
                'loginSaltLength' => $this->loginSaltLength,
                'tokenExpire' => $this->tokenExpire,
                'rememberExpire' => $this->rememberExpire,
                'captchaExpire' => $this->captchaExpire,
            ]);
        }

        return $this->service;
    }
}
