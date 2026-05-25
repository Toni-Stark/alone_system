<?php

namespace app\modules\icp\components;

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
    public static function resolve(array $items, $route = null, $pathInfo = null)
    {
        $context = [
            'route' => self::normalizeRoute($route ?? Yii::$app->controller->route ?? ''),
            'pathInfo' => self::normalizeRoute($pathInfo ?? Yii::$app->request->pathInfo ?? ''),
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
}
