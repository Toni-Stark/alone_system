<?php

namespace app\common\services\rbac;

use app\assets\ModuleAdminAsset;
use app\common\services\menu\AppMenuService;
use Yii;

class ModuleAdminContextResolver
{
    private static array $contextCache = [];

    public static function canResolve(?string $moduleName): bool
    {
        return self::resolve($moduleName) !== null;
    }

    public static function resolve(?string $moduleName): ?array
    {
        $moduleName = self::normalizeModuleName($moduleName);
        if ($moduleName === '' || !Yii::$app->hasModule($moduleName)) {
            return null;
        }

        if (array_key_exists($moduleName, self::$contextCache)) {
            return self::$contextCache[$moduleName];
        }

        $config = AppMenuService::module($moduleName);
        if ($config === []) {
            $config = self::fallbackModuleConfig($moduleName);
        }
        if ($config === []) {
            return self::$contextCache[$moduleName] = null;
        }

        $moduleContext = self::moduleContext($moduleName, $config);
        $menu = ModuleMenuResolver::resolve($moduleName);
        if ($menu === [] && !self::canUseEmptyMenu($moduleName)) {
            return self::$contextCache[$moduleName] = null;
        }

        $label = self::stringValue($moduleContext['label'] ?? null)
            ?: self::stringValue($config['label'] ?? null)
            ?: ucfirst($moduleName);
        $defaultRoute = self::defaultRoute($moduleName, $moduleContext, $menu);
        $brand = self::brand($moduleName, $label, $defaultRoute, $moduleContext);
        $navbarLabel = self::stringValue($moduleContext['navbarLabel'] ?? null)
            ?: self::stringValue($config['navbarLabel'] ?? null)
            ?: self::stringValue($brand['label'] ?? null)
            ?: $label . ' 管理后台';

        return self::$contextCache[$moduleName] = [
            'moduleName' => $moduleName,
            'module_name' => $moduleName,
            'label' => $label,
            'navbarLabel' => $navbarLabel,
            'layout' => self::stringValue($moduleContext['layout'] ?? null) ?: '@app/views/layouts/module-admin',
            'menu' => $menu,
            'menuItems' => $menu,
            'defaultRoute' => $defaultRoute,
            'homeLabel' => self::stringValue($moduleContext['homeLabel'] ?? null) ?: $label,
            'brand' => $brand,
            'breadcrumbs' => self::breadcrumbs($moduleContext, $brand, $defaultRoute),
            'bodyClass' => self::stringValue($moduleContext['bodyClass'] ?? null) ?: 'module-admin-' . $moduleName,
            'assetClass' => self::stringValue($moduleContext['assetClass'] ?? null) ?: ModuleAdminAsset::class,
            'footerText' => self::stringValue($moduleContext['footerText'] ?? null),
            'footerRight' => self::stringValue($moduleContext['footerRight'] ?? null),
        ];
    }

    private static function moduleContext(string $moduleName, array $config): array
    {
        $context = array_filter([
            'moduleName' => $config['moduleName'] ?? $moduleName,
            'label' => $config['label'] ?? null,
            'navbarLabel' => $config['navbarLabel'] ?? null,
            'defaultRoute' => $config['defaultRoute'] ?? null,
            'layout' => $config['layout'] ?? null,
            'homeLabel' => $config['homeLabel'] ?? null,
            'brand' => $config['brand'] ?? null,
            'breadcrumbs' => $config['breadcrumbs'] ?? null,
            'bodyClass' => $config['bodyClass'] ?? null,
            'assetClass' => $config['assetClass'] ?? null,
            'footerText' => $config['footerText'] ?? null,
            'footerRight' => $config['footerRight'] ?? null,
        ], static fn($value): bool => $value !== null);

        return array_replace(ModuleMenuResolver::context($moduleName), $context);
    }

    private static function fallbackModuleConfig(string $moduleName): array
    {
        if ($moduleName !== 'company') {
            return [];
        }

        return [
            'moduleName' => 'company',
            'label' => 'Company',
            'navbarLabel' => 'Company',
            'defaultRoute' => ['/company/inquiry/index'],
            'layout' => '@app/views/layouts/module-admin',
            'homeLabel' => 'Company',
            'bodyClass' => 'module-admin-company',
            'brand' => [
                'label' => 'Company',
                'shortLabel' => 'Company',
                'url' => ['/company/inquiry/index'],
                'footer' => 'Company',
                'title' => 'Company',
            ],
            'footerText' => 'Company',
        ];
    }

    private static function canUseEmptyMenu(string $moduleName): bool
    {
        return $moduleName === 'company';
    }

    private static function defaultRoute(string $moduleName, array $moduleContext, array $menu): array
    {
        $route = $moduleContext['defaultRoute'] ?? self::firstRoute($menu);

        if (is_array($route) && $route !== []) {
            return $route;
        }

        return ['/' . $moduleName . '/default/index'];
    }

    private static function firstRoute(array $items): ?array
    {
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            foreach (['route', 'url'] as $key) {
                if (isset($item[$key]) && is_array($item[$key]) && $item[$key] !== []) {
                    return $item[$key];
                }
            }

            if (!empty($item['items']) && is_array($item['items'])) {
                $route = self::firstRoute($item['items']);
                if ($route !== null) {
                    return $route;
                }
            }
        }

        return null;
    }

    private static function brand(string $moduleName, string $label, array $defaultRoute, array $moduleContext): array
    {
        $brand = $moduleContext['brand'] ?? [];
        $brand = is_array($brand) ? $brand : ['label' => (string)$brand];

        return array_replace([
            'label' => $label . ' 管理后台',
            'shortLabel' => $label,
            'url' => $defaultRoute,
            'footer' => Yii::$app->name ?: $label,
        ], $brand, [
            'moduleName' => $moduleName,
        ]);
    }

    private static function breadcrumbs(array $moduleContext, array $brand, array $defaultRoute): array
    {
        if (!empty($moduleContext['breadcrumbs']) && is_array($moduleContext['breadcrumbs'])) {
            return $moduleContext['breadcrumbs'];
        }

        return [
            [
                'label' => $brand['shortLabel'] ?? $brand['label'] ?? '首页',
                'url' => $defaultRoute,
            ],
        ];
    }

    private static function stringValue($value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    private static function normalizeModuleName($moduleName): string
    {
        return trim((string)$moduleName, "/ \t\n\r\0\x0B");
    }
}
