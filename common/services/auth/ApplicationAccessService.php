<?php

namespace app\common\services\auth;

use app\common\models\rbac\Staff;
use app\common\services\rbac\ModuleAdminContextResolver;
use app\common\services\rbac\RbacDefaults;
use Yii;

class ApplicationAccessService
{
    public function getAvailableApps(Staff $staff): array
    {
        if ((int)$staff->status !== RbacDefaults::STATUS_ACTIVE) {
            return [];
        }

        $allowedIds = $this->getAuthorizedAppIds($staff);
        if ($allowedIds === []) {
            return [];
        }

        $apps = [];
        foreach ($this->getConfiguredApplications() as $appId => $config) {
            if (!isset($allowedIds[$appId])) {
                continue;
            }

            $module = trim((string)($config['module'] ?? ''));
            if ($module === '' || !Yii::$app->hasModule($module)) {
                continue;
            }

            $context = ModuleAdminContextResolver::resolve($module) ?? [];
            $apps[] = [
                'app_id' => $appId,
                'module' => $module,
                'label' => $this->resolveLabel($config, $context, $module),
                'homeUrl' => $this->resolveHomeUrl($config, $module),
                'brand' => $this->resolveBrand($config, $context, $module),
                'description' => $this->resolveDescription($config, $context),
            ];
        }

        return $apps;
    }

    public function canAccessApp(Staff $staff, int $appId): bool
    {
        return $this->getApp($staff, $appId) !== null;
    }

    public function getApp(Staff $staff, int $appId): ?array
    {
        foreach ($this->getAvailableApps($staff) as $app) {
            if ((int)$app['app_id'] === $appId) {
                return $app;
            }
        }

        return null;
    }

    public function createIdentity(Staff $staff, ?int $currentAppId = null, array $roleIds = [], array $permissions = []): StaffIdentity
    {
        $availableApps = $this->getAvailableApps($staff);
        $currentAppId = $this->resolveCurrentAppId($availableApps, $currentAppId);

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
            'available_apps' => $availableApps,
            'role_ids' => $roleIds,
            'permissions' => $permissions,
        ]);
    }

    public function getAuthorizedAppIds(Staff $staff): array
    {
        if ((int)$staff->status !== RbacDefaults::STATUS_ACTIVE) {
            return [];
        }

        $ids = [];
        foreach ($staff->getAuthorizedAppIds() as $appId) {
            $appId = (int)$appId;
            if ($appId > 0) {
                $ids[$appId] = $appId;
            }
        }

        ksort($ids);

        return $ids;
    }

    private function getConfiguredApplications(): array
    {
        $configured = Yii::$app->params['applications'] ?? [];
        if (!is_array($configured)) {
            return [];
        }

        $apps = [];
        foreach ($configured as $key => $config) {
            if (!is_array($config)) {
                continue;
            }

            $appId = (int)($config['app_id'] ?? (is_numeric($key) ? $key : 0));
            if ($appId <= 0) {
                continue;
            }

            $apps[$appId] = $config;
        }

        ksort($apps);

        return $apps;
    }

    private function resolveCurrentAppId(array $availableApps, ?int $currentAppId): int
    {
        if ($currentAppId === 0) {
            return 0;
        }

        if ($currentAppId !== null) {
            foreach ($availableApps as $app) {
                if ((int)$app['app_id'] === $currentAppId) {
                    return $currentAppId;
                }
            }
        }

        return (int)($availableApps[0]['app_id'] ?? 0);
    }

    private function resolveLabel(array $config, array $context, string $module): string
    {
        $label = trim((string)($config['label'] ?? ''));
        if ($label !== '') {
            return $label;
        }

        $label = trim((string)($context['label'] ?? ''));

        return $label !== '' ? $label : ucfirst($module);
    }

    private function resolveHomeUrl(array $config, string $module): string
    {
        $homeUrl = trim((string)($config['homeUrl'] ?? ''));
        if ($homeUrl !== '') {
            return $homeUrl;
        }

        return '/' . trim($module, '/');
    }

    private function resolveBrand(array $config, array $context, string $module): string
    {
        $brand = trim((string)($config['brand'] ?? ''));
        if ($brand !== '') {
            return $brand;
        }

        $contextBrand = $context['brand'] ?? [];
        if (is_array($contextBrand)) {
            $brand = trim((string)($contextBrand['label'] ?? $contextBrand['shortLabel'] ?? ''));
        } else {
            $brand = trim((string)$contextBrand);
        }

        return $brand !== '' ? $brand : ucfirst($module);
    }

    private function resolveDescription(array $config, array $context): string
    {
        $description = trim((string)($config['description'] ?? ''));
        if ($description !== '') {
            return $description;
        }

        return trim((string)($context['description'] ?? ''));
    }
}
