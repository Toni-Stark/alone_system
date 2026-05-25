<?php

namespace app\common\services\rbac;

use Yii;

class ModuleMenuResolver
{
    private static array $menuCache = [];
    private static array $configCache = [];

    public static function resolve(string $moduleName): array
    {
        return self::resolveItems(self::load($moduleName), $moduleName);
    }

    public static function config(string $moduleName): array
    {
        $moduleName = self::normalizeModuleName($moduleName);
        if ($moduleName === '') {
            return [];
        }

        if (array_key_exists($moduleName, self::$configCache)) {
            return self::$configCache[$moduleName];
        }

        $path = Yii::getAlias('@app/modules/' . $moduleName . '/config/menu.php', false);
        if (!is_string($path) || !is_file($path)) {
            return self::$configCache[$moduleName] = [];
        }

        $config = require $path;

        return self::$configCache[$moduleName] = is_array($config) ? $config : [];
    }

    public static function context(string $moduleName): array
    {
        $config = self::config($moduleName);

        return array_filter([
            'moduleName' => $config['moduleName'] ?? $moduleName,
            'label' => $config['label'] ?? null,
            'defaultRoute' => $config['defaultRoute'] ?? null,
            'brand' => $config['brand'] ?? null,
            'breadcrumbs' => $config['breadcrumbs'] ?? null,
        ], static fn($value): bool => $value !== null);
    }

    public static function load(string $moduleName): array
    {
        $moduleName = self::normalizeModuleName($moduleName);
        if ($moduleName === '') {
            return [];
        }

        if (array_key_exists($moduleName, self::$menuCache)) {
            return self::$menuCache[$moduleName];
        }

        $menu = self::config($moduleName);
        if (is_array($menu) && isset($menu['items']) && is_array($menu['items'])) {
            return self::$menuCache[$moduleName] = $menu['items'];
        }

        return self::$menuCache[$moduleName] = is_array($menu) ? $menu : [];
    }

    public static function resolveItems(array $items, string $moduleName): array
    {
        $moduleName = self::normalizeModuleName($moduleName);
        if ($moduleName === '') {
            return $items;
        }

        $resolved = [];
        foreach ($items as $item) {
            $resolved[] = is_array($item)
                ? self::resolveItem($item, $moduleName)
                : $item;
        }

        return $resolved;
    }

    private static function resolveItem(array $item, string $moduleName): array
    {
        if (($item['group'] ?? null) === RbacMenuGroup::GROUP_RBAC) {
            return self::resolveRbacGroup($item, $moduleName);
        }

        return self::injectModuleName($item, $moduleName);
    }

    private static function resolveRbacGroup(array $item, string $moduleName): array
    {
        $extraItems = [];
        if (!empty($item['items']) && is_array($item['items'])) {
            $extraItems = self::resolveItems($item['items'], $moduleName);
        }

        unset($item['group']);
        $item['activeRoutes'] = self::expandActiveRoutes($item['activeRoutes'] ?? RbacMenuGroup::activeRoutes(), $moduleName);
        $item['items'] = array_merge(
            self::resolveItems(RbacMenuGroup::rbac(), $moduleName),
            $extraItems
        );

        return $item;
    }

    private static function injectModuleName(array $item, string $moduleName): array
    {
        if (isset($item['route'])) {
            $item['route'] = self::injectRouteModuleName($item['route'], $moduleName);
        }

        if (isset($item['url']) && is_array($item['url'])) {
            $item['url'] = self::injectRouteModuleName($item['url'], $moduleName);
        }

        if (!empty($item['activeRoutes']) && is_array($item['activeRoutes'])) {
            $item['activeRoutes'] = self::expandActiveRoutes($item['activeRoutes'], $moduleName);
        }

        if (!empty($item['items']) && is_array($item['items'])) {
            $item['items'] = self::resolveItems($item['items'], $moduleName);
        }

        return $item;
    }

    private static function injectRouteModuleName($route, string $moduleName)
    {
        if (!is_array($route) || !$route) {
            return $route;
        }

        $routeName = reset($route);
        if (!is_string($routeName) || !self::isRbacRouteName($routeName)) {
            return $route;
        }

        $route['module_name'] = $route['module_name'] ?? $moduleName;

        return $route;
    }

    private static function expandActiveRoutes(array $activeRoutes, string $moduleName): array
    {
        $resolved = [];
        foreach ($activeRoutes as $activeRoute) {
            $resolved[] = self::expandActiveRoute((string)$activeRoute, $moduleName);
        }

        return $resolved;
    }

    private static function expandActiveRoute(string $activeRoute, string $moduleName): string
    {
        $activeRoute = trim(str_replace('{module}', $moduleName, $activeRoute), '/');

        if (strpos($activeRoute, 'rbac/') === 0) {
            return 'home/' . $moduleName . '/' . $activeRoute;
        }

        if (strpos($activeRoute, 'home/rbac/') === 0) {
            return 'home/' . $moduleName . '/rbac/' . substr($activeRoute, strlen('home/rbac/'));
        }

        return $activeRoute;
    }

    private static function isRbacRouteName(string $routeName): bool
    {
        return strpos('/' . trim($routeName, '/'), '/home/rbac/') === 0;
    }

    private static function normalizeModuleName(string $moduleName): string
    {
        return trim($moduleName, "/ \t\n\r\0\x0B");
    }
}
