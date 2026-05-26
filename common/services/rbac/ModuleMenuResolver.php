<?php

namespace app\common\services\rbac;

use app\common\models\rbac\Staff;
use Yii;
use yii\helpers\Url;

class ModuleMenuResolver
{
    public const GROUP_RBAC = 'rbac';

    private static array $menuCache = [];
    private static array $configCache = [];
    private static ?array $adminMenuConfig = null;

    public static function resolve(string $moduleName): array
    {
        return self::resolveItems(self::load($moduleName), $moduleName);
    }

    public static function resolveState(array $items, $route = null, $pathInfo = null, ?string $moduleName = null): array
    {
        if ($moduleName !== null) {
            $items = self::resolveItems($items, $moduleName);
        }

        $context = [
            'route' => self::normalizeRouteValue($route),
            'pathInfo' => self::normalizeRouteValue($pathInfo),
        ];
        $parents = [];
        $current = null;

        return [
            'items' => self::resolveActiveItems($items, $context, [], $current, $parents),
            'current' => $current,
            'parents' => $parents,
        ];
    }

    public static function filter(array $items, $identity): array
    {
        $permissions = self::identityPermissions($identity);
        $isSuperAdmin = self::identityIsSuperAdmin($identity);

        return self::filterItems($items, $permissions, $isSuperAdmin);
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

        $menus = self::adminMenuConfig();
        $config = $menus['modules'][$moduleName] ?? [];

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
        if (!empty($item['group']) && is_string($item['group'])) {
            return self::resolveGroup($item, $moduleName);
        }

        return self::injectModuleName($item, $moduleName);
    }

    private static function resolveGroup(array $item, string $moduleName): array
    {
        $groupName = (string)$item['group'];
        $group = self::group($groupName);
        $extraItems = [];
        if (!empty($item['items']) && is_array($item['items'])) {
            $extraItems = self::resolveItems($item['items'], $moduleName);
        }

        unset($item['group']);
        $item['activeRoutes'] = self::expandActiveRoutes($item['activeRoutes'] ?? ($group['activeRoutes'] ?? []), $moduleName);
        $item['items'] = array_merge(
            self::resolveItems($group['items'] ?? [], $moduleName),
            $extraItems
        );

        return $item;
    }

    private static function group(string $groupName): array
    {
        $menus = self::adminMenuConfig();
        $group = $menus['groups'][$groupName] ?? [];

        return is_array($group) ? $group : [];
    }

    private static function adminMenuConfig(): array
    {
        if (self::$adminMenuConfig !== null) {
            return self::$adminMenuConfig;
        }

        $path = Yii::getAlias('@app/config/admin-menu.php', false);
        if (!is_string($path) || !is_file($path)) {
            return self::$adminMenuConfig = [];
        }

        $config = require $path;

        return self::$adminMenuConfig = is_array($config) ? $config : [];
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

    private static function resolveActiveItems(array $items, array $context, array $parentLabels, ?array &$current, array &$parents): array
    {
        $resolved = [];

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $children = [];
            if (!empty($item['items']) && is_array($item['items'])) {
                $children = self::resolveActiveItems(
                    $item['items'],
                    $context,
                    array_merge($parentLabels, [$item['label'] ?? '']),
                    $current,
                    $parents
                );
            }

            $selfActive = self::isItemActive($item, $context);
            $childActive = self::hasActiveChild($children);
            $item['items'] = $children;
            $item['url'] = self::resolveUrl($item);
            $item['active'] = $selfActive || $childActive;
            $item['open'] = !empty($children) && $item['active'];
            $item['placeholder'] = !empty($item['placeholder']);

            if ($selfActive && $current === null) {
                $current = self::exportCurrentItem($item);
                $parents = $parentLabels;
            }

            $resolved[] = $item;
        }

        return $resolved;
    }

    private static function filterItems(array $items, array $permissions, bool $isSuperAdmin): array
    {
        $filtered = [];

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $children = !empty($item['items']) && is_array($item['items'])
                ? self::filterItems($item['items'], $permissions, $isSuperAdmin)
                : [];
            $item['items'] = $children;

            $isPlaceholder = !empty($item['placeholder']);
            if ($isPlaceholder) {
                $item['placeholder'] = true;
                $filtered[] = $item;
                continue;
            }

            $hasChildren = $children !== [];
            $permissionRoute = self::permissionRoute($item);
            $canAccess = $permissionRoute !== null
                && ($isSuperAdmin || self::canAccess($permissions, $permissionRoute));

            if (!$canAccess && !$hasChildren) {
                continue;
            }

            if (!$canAccess && $hasChildren) {
                unset($item['route'], $item['url']);
            }

            $filtered[] = $item;
        }

        return $filtered;
    }

    private static function identityIsSuperAdmin($identity): bool
    {
        if (is_object($identity)) {
            if (method_exists($identity, 'isSuperAdmin')) {
                return (bool)$identity->isSuperAdmin();
            }
            if (method_exists($identity, 'getStaffType')) {
                return (int)$identity->getStaffType() === Staff::TYPE_ADMIN;
            }
            if (isset($identity->staff_type)) {
                return (int)$identity->staff_type === Staff::TYPE_ADMIN;
            }
        }

        if (is_array($identity)) {
            if (array_key_exists('isSuperAdmin', $identity)) {
                return (bool)$identity['isSuperAdmin'];
            }
            if (array_key_exists('staff_type', $identity)) {
                return (int)$identity['staff_type'] === Staff::TYPE_ADMIN;
            }
        }

        return false;
    }

    private static function canAccess(array $permissions, string $route): bool
    {
        $route = (new RbacService())->normalizePermissionRoute($route);

        return $route !== '' && isset($permissions[$route]);
    }

    private static function permissionRoute(array $item): ?string
    {
        if (isset($item['route'])) {
            return self::normalizeRouteValue($item['route']);
        }

        if (isset($item['url']) && is_array($item['url'])) {
            return self::normalizeRouteValue($item['url']);
        }

        return null;
    }

    private static function identityPermissions($identity): array
    {
        if ($identity === null) {
            return [];
        }

        $permissions = [];
        if (is_object($identity) && method_exists($identity, 'getPermissions')) {
            $permissions = $identity->getPermissions();
        } elseif (is_array($identity) && isset($identity['permissions']) && is_array($identity['permissions'])) {
            $permissions = $identity['permissions'];
        } elseif (is_object($identity) && isset($identity->permissions) && is_array($identity->permissions)) {
            $permissions = $identity->permissions;
        }

        $normalized = [];
        $rbac = new RbacService();
        foreach ($permissions as $permission) {
            $permission = $rbac->normalizePermissionRoute((string)$permission);
            if ($permission !== '') {
                $normalized[$permission] = true;
            }
        }

        return $normalized;
    }

    private static function isItemActive(array $item, array $context): bool
    {
        $patterns = [];
        if (isset($item['route'])) {
            $patterns[] = self::normalizeRouteValue($item['route']);
        }
        if (!empty($item['activeRoutes']) && is_array($item['activeRoutes'])) {
            foreach ($item['activeRoutes'] as $activeRoute) {
                $patterns[] = self::normalizeRouteValue($activeRoute);
            }
        }

        foreach (array_filter($patterns) as $pattern) {
            if (self::matchesRoute($context['route'], $pattern) || self::matchesRoute($context['pathInfo'], $pattern)) {
                return true;
            }
        }

        return false;
    }

    private static function matchesRoute(string $current, string $pattern): bool
    {
        $current = self::normalizeRouteValue($current);
        $pattern = self::normalizeRouteValue($pattern);

        if ($current === '' || $pattern === '') {
            return $current === $pattern;
        }

        if (substr($pattern, -2) === '/*') {
            $prefix = substr($pattern, 0, -2);

            return $current === $prefix || strpos($current, $prefix . '/') === 0;
        }

        if (substr($pattern, -1) === '*') {
            return strpos($current, rtrim($pattern, '*')) === 0;
        }

        return $current === $pattern;
    }

    private static function resolveUrl(array $item): string
    {
        if (!empty($item['placeholder'])) {
            return '#';
        }

        if (isset($item['url'])) {
            return is_array($item['url']) ? Url::to($item['url']) : (string)$item['url'];
        }

        if (isset($item['route'])) {
            return Url::to($item['route']);
        }

        return '#';
    }

    private static function hasActiveChild(array $items): bool
    {
        foreach ($items as $item) {
            if (!empty($item['active'])) {
                return true;
            }
        }

        return false;
    }

    private static function exportCurrentItem(array $item): array
    {
        return [
            'label' => $item['label'] ?? '',
            'route' => $item['route'] ?? null,
            'url' => $item['url'] ?? '#',
            'placeholder' => !empty($item['placeholder']),
        ];
    }

    private static function normalizeRouteValue($route): string
    {
        if (is_array($route)) {
            $routeName = reset($route);
            $moduleName = $route['module_name'] ?? null;

            if ($moduleName !== null && is_string($routeName) && self::isRbacRouteName($routeName)) {
                return 'home/' . trim((string)$moduleName, '/') . '/rbac/' . substr(trim($routeName, '/'), strlen('home/rbac/'));
            }

            $route = $routeName;
        }

        return trim((string)$route, '/');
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
