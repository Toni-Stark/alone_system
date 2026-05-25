<?php

namespace app\modules\icp\components;

use app\common\services\rbac\ModuleMenuResolver;
use Yii;
use yii\helpers\Url;

class MenuHelper
{
    /**
     * Builds sidebar state from a structured menu config.
     *
     * @param array $items
     * @param string|null $route
     * @param string|null $pathInfo
     * @return array{items: array, current: array|null, parents: array}
     */
    public static function resolve(array $items, $route = null, $pathInfo = null, $moduleName = null)
    {
        $route = $route ?? Yii::$app->controller->route ?? '';
        $pathInfo = $pathInfo ?? Yii::$app->request->pathInfo ?? '';
        $moduleName = $moduleName ?? self::detectModuleName($route, $pathInfo);
        if ($moduleName !== null) {
            $items = ModuleMenuResolver::resolveItems($items, $moduleName);
        }

        $context = [
            'route' => self::normalizeRoute($route),
            'pathInfo' => self::normalizeRoute($pathInfo),
        ];
        $parents = [];
        $current = null;

        $items = self::resolveItems($items, $context, [], $current, $parents);

        return [
            'items' => $items,
            'current' => $current,
            'parents' => $parents,
        ];
    }

    private static function resolveItems(array $items, array $context, array $parentLabels, ?array &$current, array &$parents)
    {
        $resolved = [];

        foreach ($items as $item) {
            $children = [];
            if (!empty($item['items']) && is_array($item['items'])) {
                $children = self::resolveItems(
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

    private static function isItemActive(array $item, array $context)
    {
        $patterns = [];
        if (isset($item['route'])) {
            $patterns[] = self::normalizeRoute($item['route']);
        }
        if (!empty($item['activeRoutes']) && is_array($item['activeRoutes'])) {
            foreach ($item['activeRoutes'] as $activeRoute) {
                $patterns[] = self::normalizeRoute($activeRoute);
            }
        }

        foreach (array_filter($patterns) as $pattern) {
            if (self::matchesRoute($context['route'], $pattern) || self::matchesRoute($context['pathInfo'], $pattern)) {
                return true;
            }
        }

        return false;
    }

    private static function matchesRoute($current, $pattern)
    {
        $current = self::normalizeRoute($current);
        $pattern = self::normalizeRoute($pattern);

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

    private static function resolveUrl(array $item)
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

    private static function hasActiveChild(array $items)
    {
        foreach ($items as $item) {
            if (!empty($item['active'])) {
                return true;
            }
        }

        return false;
    }

    private static function exportCurrentItem(array $item)
    {
        return [
            'label' => $item['label'] ?? '',
            'route' => $item['route'] ?? null,
            'url' => $item['url'] ?? '#',
            'placeholder' => !empty($item['placeholder']),
        ];
    }

    private static function normalizeRoute($route)
    {
        if (is_array($route)) {
            $routeName = reset($route);
            $moduleName = $route['module_name'] ?? null;

            if ($moduleName !== null && strpos('/' . trim((string)$routeName, '/'), '/home/rbac/') === 0) {
                return 'home/' . trim((string)$moduleName, '/') . '/rbac/' . substr(trim((string)$routeName, '/'), strlen('home/rbac/'));
            }

            $route = $routeName;
        }

        return trim((string)$route, '/');
    }

    private static function detectModuleName($route, $pathInfo): ?string
    {
        if (is_array($route) && !empty($route['module_name'])) {
            return trim((string)$route['module_name'], '/');
        }

        $pathModule = self::detectRbacPathModule($pathInfo);
        if ($pathModule !== null) {
            return $pathModule;
        }

        $requestModule = Yii::$app->request->get('module_name');
        if (is_string($requestModule) && trim($requestModule, '/') !== '') {
            return trim($requestModule, '/');
        }

        $routeName = is_array($route) ? reset($route) : $route;
        $routeName = trim((string)$routeName, '/');
        $firstSegment = strtok($routeName, '/');
        if (is_string($firstSegment) && $firstSegment !== '' && $firstSegment !== 'home') {
            return $firstSegment;
        }

        $controllerModule = Yii::$app->controller->module->id ?? null;
        if (is_string($controllerModule) && $controllerModule !== '' && $controllerModule !== Yii::$app->id) {
            return $controllerModule;
        }

        return null;
    }

    private static function detectRbacPathModule($pathInfo): ?string
    {
        $pathInfo = trim((string)$pathInfo, '/');
        if (preg_match('#^home/([^/]+)/rbac(?:/|$)#', $pathInfo, $matches)) {
            return $matches[1];
        }

        return null;
    }
}
