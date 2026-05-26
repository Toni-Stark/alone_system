<?php

namespace app\common\helpers\rbac;

use app\common\services\rbac\ModuleAdminContextResolver;
use Yii;
use yii\base\InvalidArgumentException;
use yii\web\NotFoundHttpException;
use yii\web\Request;

final class RouteContextHelper
{
    public const MODULE_PARAM = 'module_name';

    private const CONTEXT_PATH_PATTERN = '~^home/([^/]+)/rbac(?:/|$)~';
    private const LEGACY_PATH_PATTERN = '~^home/rbac(?:/|$)~';
    private const RBAC_ROUTE_PREFIX = '/home/rbac/';

    public static function context(?string $moduleName = null): ?array
    {
        return ModuleAdminContextResolver::resolve($moduleName);
    }

    public static function isValidModuleName(?string $moduleName): bool
    {
        $moduleName = self::normalizeModuleName($moduleName);

        return $moduleName !== ''
            && Yii::$app->hasModule($moduleName)
            && ModuleAdminContextResolver::canResolve($moduleName);
    }

    public static function resolveModuleName(?string $moduleName = null, ?Request $request = null): ?string
    {
        $moduleName = self::normalizeModuleName($moduleName);

        if ($moduleName === '') {
            $request = $request ?: self::request();
            if ($request !== null) {
                $moduleName = self::normalizeModuleName($request->get(self::MODULE_PARAM));
            }
        }

        if ($moduleName === '') {
            $request = $request ?: self::request();
            if ($request !== null) {
                $moduleName = self::extractModuleNameFromPath($request->pathInfo);
            }
        }

        return self::isValidModuleName($moduleName) ? $moduleName : null;
    }

    /**
     * @throws NotFoundHttpException when the current RBAC module context is missing or unsupported.
     */
    public static function requireModuleName(?string $moduleName = null, ?Request $request = null): string
    {
        $resolved = self::resolveModuleName($moduleName, $request);

        if ($resolved === null) {
            throw new NotFoundHttpException('RBAC module context is not supported.');
        }

        return $resolved;
    }

    public static function rbacRoute($route, ?string $moduleName = null, array $params = []): array
    {
        if (is_array($route)) {
            $routeName = array_shift($route);
            $params = array_replace($route, $params);
        } else {
            $routeName = $route;
        }

        if (!is_string($routeName) || trim($routeName) === '') {
            throw new InvalidArgumentException('RBAC route must be a non-empty string.');
        }

        $routeName = self::normalizeRbacRoute($routeName);
        $params[self::MODULE_PARAM] = self::requireModuleName($moduleName);

        return array_replace([$routeName], $params);
    }

    public static function extractModuleNameFromPath(?string $pathInfo): ?string
    {
        $pathInfo = trim((string)$pathInfo, '/');

        if (preg_match(self::CONTEXT_PATH_PATTERN, $pathInfo, $matches) !== 1) {
            return null;
        }

        return self::normalizeModuleName($matches[1] ?? null);
    }

    public static function isContextRbacPath(?string $pathInfo): bool
    {
        return self::extractModuleNameFromPath($pathInfo) !== null;
    }

    public static function isLegacyRbacPath(?string $pathInfo): bool
    {
        return preg_match(self::LEGACY_PATH_PATTERN, trim((string)$pathInfo, '/')) === 1;
    }

    public static function normalizePermissionRoute(string $route): string
    {
        $route = trim($route, "/ \t\n\r\0\x0B");

        if (preg_match('~^home/([^/]+)/rbac/(.+)$~', $route, $matches) === 1) {
            return 'home/rbac/' . trim((string)($matches[2] ?? ''), '/');
        }

        return $route;
    }

    private static function normalizeRbacRoute(string $route): string
    {
        $route = '/' . trim($route, '/');

        if (strpos($route, self::RBAC_ROUTE_PREFIX) !== 0) {
            throw new InvalidArgumentException('RBAC route must start with /home/rbac/.');
        }

        return $route;
    }

    private static function normalizeModuleName($moduleName): string
    {
        return trim((string)$moduleName, "/ \t\n\r\0\x0B");
    }

    private static function request(): ?Request
    {
        return Yii::$app->has('request') && Yii::$app->request instanceof Request ? Yii::$app->request : null;
    }
}
