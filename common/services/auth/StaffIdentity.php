<?php

namespace app\common\services\auth;

use app\common\models\rbac\Staff;
use JsonSerializable;

class StaffIdentity implements JsonSerializable
{
    public int $uid;
    public int $merchant_id;
    public int $current_app_id;
    public int $staff_type;
    public string $login_name;
    public string $nickname;
    public string $mobile;
    public string $email;
    public string $avatar;
    public array $available_apps;
    private array $role_ids;
    private array $permissions;

    public function __construct(array $data)
    {
        $this->uid = (int)($data['uid'] ?? 0);
        $this->merchant_id = (int)($data['merchant_id'] ?? 0);
        $this->current_app_id = (int)($data['current_app_id'] ?? 0);
        $this->staff_type = self::normalizeStaffType($data['staff_type'] ?? Staff::TYPE_NORMAL);
        $this->login_name = trim((string)($data['login_name'] ?? ''));
        $this->nickname = trim((string)($data['nickname'] ?? ''));
        $this->mobile = trim((string)($data['mobile'] ?? ''));
        $this->email = trim((string)($data['email'] ?? ''));
        $this->avatar = trim((string)($data['avatar'] ?? ''));
        $this->available_apps = self::normalizeApps($data['available_apps'] ?? []);
        $this->role_ids = self::normalizeIntList($data['role_ids'] ?? []);
        $this->permissions = self::normalizeStringList($data['permissions'] ?? []);
    }

    public static function fromArray(array $data): self
    {
        return new self($data);
    }

    public function displayName(): string
    {
        if ($this->nickname !== '') {
            return $this->nickname;
        }

        if ($this->login_name !== '') {
            return $this->login_name;
        }

        return 'Staff #' . $this->uid;
    }

    public function getRoleIds(): array
    {
        return $this->role_ids;
    }

    public function getPermissions(): array
    {
        return $this->permissions;
    }

    public function getStaffType(): int
    {
        return $this->staff_type;
    }

    public function isSuperAdmin(): bool
    {
        return $this->staff_type === Staff::TYPE_ADMIN;
    }

    public function canSelectMerchant(): bool
    {
        return $this->isSuperAdmin();
    }

    public function hasApp(int $appId): bool
    {
        foreach ($this->available_apps as $app) {
            if ((int)$app['app_id'] === $appId) {
                return true;
            }
        }

        return false;
    }

    public function toSafeArray(): array
    {
        return [
            'uid' => $this->uid,
            'merchant_id' => $this->merchant_id,
            'current_app_id' => $this->current_app_id,
            'staff_type' => $this->staff_type,
            'login_name' => $this->login_name,
            'nickname' => $this->nickname,
            'display_name' => $this->displayName(),
            'mobile' => $this->mobile,
            'email' => $this->email,
            'avatar' => $this->avatar,
            'available_apps' => $this->available_apps,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toSafeArray();
    }

    private static function normalizeApps($apps): array
    {
        if (!is_array($apps)) {
            return [];
        }

        $normalized = [];
        foreach ($apps as $app) {
            if (!is_array($app)) {
                continue;
            }

            $appId = (int)($app['app_id'] ?? 0);
            $module = trim((string)($app['module'] ?? ''));
            if ($appId <= 0 || $module === '') {
                continue;
            }

            $normalized[] = [
                'app_id' => $appId,
                'module' => $module,
                'label' => trim((string)($app['label'] ?? $module)),
                'homeUrl' => trim((string)($app['homeUrl'] ?? '')),
                'brand' => trim((string)($app['brand'] ?? '')),
            ];
        }

        return $normalized;
    }

    private static function normalizeStaffType($staffType): int
    {
        return (int)$staffType === Staff::TYPE_ADMIN ? Staff::TYPE_ADMIN : Staff::TYPE_NORMAL;
    }

    private static function normalizeIntList($items): array
    {
        if (!is_array($items)) {
            return [];
        }

        $values = [];
        foreach ($items as $item) {
            $item = (int)$item;
            if ($item > 0) {
                $values[$item] = $item;
            }
        }

        return array_values($values);
    }

    private static function normalizeStringList($items): array
    {
        if (!is_array($items)) {
            return [];
        }

        $values = [];
        foreach ($items as $item) {
            $item = trim((string)$item);
            if ($item !== '') {
                $values[$item] = $item;
            }
        }

        return array_values($values);
    }
}
