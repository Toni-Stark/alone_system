<?php

namespace app\modules\icp\components;

use app\common\services\rbac\ModuleMenuResolver;
use Yii;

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

        return ModuleMenuResolver::resolveState($items, $route, $pathInfo, $moduleName);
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
