<?php

namespace app\common\services\applog;

use app\common\models\applog\AppAccessLog;
use app\common\models\applog\AppErrLogs;
use app\common\services\auth\StaffIdentity;
use Throwable;
use Yii;
use yii\web\Request;

class AppLogService
{
    private const FILTERED = '[FILTERED]';
    private const MAX_PARAM_ITEMS = 30;
    private const MAX_ARRAY_DEPTH = 5;
    private const MAX_VALUE_LENGTH = 300;

    private const SENSITIVE_KEYWORDS = [
        'password',
        'passwd',
        'pwd',
        'token',
        'access_token',
        'refresh_token',
        'secret',
        'key',
        'raw_body',
        'request_body',
        'auth',
        'cookie',
        'captcha',
        'verify_code',
        'signature',
        'sign',
        'csrf',
        'salt',
    ];

    private const IGNORE_ROUTES = [
        'home/user/login',
        'home/user/captcha',
        'home/user/logout',
        'home/user/wechat-callback',
        'home/default/error',
        'home/default/forbidden',
        'home/default/application',
        'home/default/menu',
        'home/user/profile',
    ];

    private const IGNORE_PATTERNS = [
        '#(^|/)log(/|$)#i',
        '#(^|/)default/menu$#i',
        '#(^|/)captcha$#i',
        '#(^|/)wechat.*callback$#i',
    ];

    public static function addStaffAccessLog(StaffIdentity $identity, int $appId): bool
    {
        try {
            $request = self::request();
            $route = self::currentRoute();
            $path = self::requestPath($request);
            $targetUrl = self::requestUrl($request);

            if (self::shouldIgnore($route, $path !== '' ? $path : $targetUrl)) {
                return true;
            }

            $log = new AppAccessLog();
            $log->merchant_id = $identity->merchant_id;
            $log->app_id = $appId;
            $log->staff_id = $identity->uid;
            $log->staff_name = self::truncate($identity->displayName(), 100);
            $log->referer_url = self::truncate(self::referer($request), 1000);
            $log->target_url = self::truncate($targetUrl, 1000);
            $log->query_params = self::paramsJson($request, 10000);
            $log->ua = self::truncate(self::userAgent($request), 500);
            $log->ip = self::truncate(self::clientIp($request), 64);
            $log->ip_desc = '';
            $log->note = self::stableJson([
                'route' => $route,
                'method' => self::method($request),
            ], 1000);
            $log->created_time = date('Y-m-d H:i:s');

            return (bool)$log->save(false);
        } catch (Throwable $e) {
            return false;
        }
    }

    public static function addErrLog(string $appName, string $content, int $merchantId = 0): bool
    {
        try {
            $request = self::request();
            $log = new AppErrLogs();
            $log->app_name = self::truncate($appName !== '' ? $appName : self::resolveAppName(), 50);
            $log->merchant_id = $merchantId > 0 ? $merchantId : self::currentMerchantId();
            $log->request_uri = self::truncate(self::requestUrl($request), 1000);
            $log->referer = self::truncate(self::referer($request), 1000);
            $log->content = self::truncate(self::formatErrContent($content, $request), 5000);
            $log->ip = self::truncate(self::clientIp($request), 64);
            $log->ua = self::truncate(self::userAgent($request), 1000);
            $log->cookies = self::cookiesJson($request, 1000);
            $log->created_time = date('Y-m-d H:i:s');

            return (bool)$log->save(false);
        } catch (Throwable $e) {
            return false;
        }
    }

    public static function addExceptionLog(?Throwable $exception, string $appName = ''): bool
    {
        try {
            if ($exception === null) {
                return self::addErrLog($appName, 'Unknown exception');
            }

            $content = [
                'type' => get_class($exception),
                'code' => $exception->getCode(),
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ];

            return self::addErrLog($appName, self::stableJson($content, 4000));
        } catch (Throwable $e) {
            return false;
        }
    }

    public static function shouldIgnore(string $route = '', string $path = ''): bool
    {
        $route = self::normalizePath($route);
        $path = self::normalizePath($path);

        foreach (self::IGNORE_ROUTES as $ignoreRoute) {
            if ($route === $ignoreRoute || $path === $ignoreRoute) {
                return true;
            }
        }

        foreach (self::IGNORE_PATTERNS as $pattern) {
            if (($route !== '' && preg_match($pattern, $route) === 1)
                || ($path !== '' && preg_match($pattern, $path) === 1)) {
                return true;
            }
        }

        return false;
    }

    public static function filterSensitive($value, int $depth = 0)
    {
        if ($depth > self::MAX_ARRAY_DEPTH) {
            return self::truncateScalar($value);
        }

        if (!is_array($value)) {
            return self::truncateScalar($value);
        }

        $filtered = [];
        $index = 0;
        foreach ($value as $key => $item) {
            if ($index >= self::MAX_PARAM_ITEMS) {
                $filtered['__truncated__'] = true;
                break;
            }

            $normalizedKey = is_int($key) ? $key : (string)$key;
            if (self::isSensitiveKey((string)$normalizedKey)) {
                $filtered[$normalizedKey] = self::FILTERED;
            } else {
                $filtered[$normalizedKey] = self::filterSensitive($item, $depth + 1);
            }
            $index++;
        }

        return $filtered;
    }

    public static function stableJson($value, int $maxLength = 10000): string
    {
        try {
            $normalized = self::sortForJson($value);
            $json = json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($json === false) {
                $json = json_encode(self::stringifyForJson($normalized), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }

            return self::truncate((string)$json, $maxLength);
        } catch (Throwable $e) {
            return '';
        }
    }

    public static function truncate($value, int $maxLength): string
    {
        $value = (string)$value;
        if ($maxLength <= 0) {
            return '';
        }

        if (function_exists('mb_strlen') && function_exists('mb_substr')) {
            return mb_strlen($value, 'UTF-8') > $maxLength
                ? mb_substr($value, 0, $maxLength, 'UTF-8')
                : $value;
        }

        return strlen($value) > $maxLength ? substr($value, 0, $maxLength) : $value;
    }

    private static function paramsJson(?Request $request, int $maxLength): string
    {
        $params = array_merge(self::queryParams($request), self::bodyParams($request));

        return self::stableJson(self::filterSensitive($params), $maxLength);
    }

    private static function cookiesJson(?Request $request, int $maxLength): string
    {
        $cookies = [];
        if ($request !== null) {
            foreach ($request->cookies as $cookie) {
                $cookies[$cookie->name] = self::FILTERED;
            }
        } else {
            foreach ($_COOKIE as $name => $value) {
                $cookies[$name] = self::FILTERED;
            }
        }

        return self::stableJson($cookies, $maxLength);
    }

    private static function formatErrContent(string $content, ?Request $request): string
    {
        $data = [
            'content' => self::filterSensitive(['message' => $content])['message'] ?? '',
            'route' => self::currentRoute(),
            'method' => self::method($request),
            'params' => self::filterSensitive(array_merge(self::queryParams($request), self::bodyParams($request))),
        ];

        return self::stableJson($data, 5000);
    }

    private static function request(): ?Request
    {
        try {
            if (Yii::$app !== null && Yii::$app->has('request')) {
                $request = Yii::$app->get('request');
                if ($request instanceof Request) {
                    return $request;
                }
            }
        } catch (Throwable $e) {
            return null;
        }

        return null;
    }

    private static function queryParams(?Request $request): array
    {
        try {
            return $request !== null ? (array)$request->getQueryParams() : $_GET;
        } catch (Throwable $e) {
            return [];
        }
    }

    private static function bodyParams(?Request $request): array
    {
        try {
            return $request !== null ? (array)$request->getBodyParams() : $_POST;
        } catch (Throwable $e) {
            return [];
        }
    }

    private static function requestUrl(?Request $request): string
    {
        try {
            if ($request !== null) {
                $url = (string)$request->url;
                if ($url !== '') {
                    return $url;
                }
            }
        } catch (Throwable $e) {
            return '';
        }

        return (string)($_SERVER['REQUEST_URI'] ?? '');
    }

    private static function requestPath(?Request $request): string
    {
        try {
            return $request !== null ? (string)$request->pathInfo : trim((string)($_SERVER['REQUEST_URI'] ?? ''), '/');
        } catch (Throwable $e) {
            return '';
        }
    }

    private static function referer(?Request $request): string
    {
        try {
            if ($request !== null) {
                return (string)$request->getReferrer();
            }
        } catch (Throwable $e) {
            return '';
        }

        return (string)($_SERVER['HTTP_REFERER'] ?? '');
    }

    private static function userAgent(?Request $request): string
    {
        try {
            if ($request !== null) {
                return (string)$request->getUserAgent();
            }
        } catch (Throwable $e) {
            return '';
        }

        return (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    }

    private static function clientIp(?Request $request): string
    {
        try {
            if ($request !== null) {
                return (string)$request->userIP;
            }
        } catch (Throwable $e) {
            return '';
        }

        return (string)($_SERVER['REMOTE_ADDR'] ?? '');
    }

    private static function method(?Request $request): string
    {
        try {
            if ($request !== null) {
                return strtoupper((string)$request->method);
            }
        } catch (Throwable $e) {
            return '';
        }

        return strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? ''));
    }

    private static function currentRoute(): string
    {
        try {
            if (Yii::$app !== null && Yii::$app->controller !== null) {
                return self::normalizePath((string)Yii::$app->controller->route);
            }
        } catch (Throwable $e) {
            return '';
        }

        return '';
    }

    private static function resolveAppName(): string
    {
        try {
            if (Yii::$app !== null && Yii::$app->controller !== null && Yii::$app->controller->module !== null) {
                return self::truncate((string)Yii::$app->controller->module->id, 50);
            }
        } catch (Throwable $e) {
            return '';
        }

        try {
            return Yii::$app !== null ? self::truncate((string)Yii::$app->id, 50) : '';
        } catch (Throwable $e) {
            return '';
        }
    }

    private static function currentMerchantId(): int
    {
        try {
            if (Yii::$app !== null && Yii::$app->has('staffAuth')) {
                $identity = Yii::$app->staffAuth->getIdentity();
                return $identity instanceof StaffIdentity ? $identity->merchant_id : 0;
            }
        } catch (Throwable $e) {
            return 0;
        }

        return 0;
    }

    private static function isSensitiveKey(string $key): bool
    {
        $key = strtolower($key);
        foreach (self::SENSITIVE_KEYWORDS as $keyword) {
            if ($key === $keyword || strpos($key, $keyword) !== false) {
                return true;
            }
        }

        return false;
    }

    private static function truncateScalar($value): string
    {
        if ($value instanceof Throwable) {
            $value = $value->getMessage();
        } elseif (is_object($value)) {
            $value = method_exists($value, '__toString') ? (string)$value : get_class($value);
        } elseif (is_bool($value)) {
            $value = $value ? 'true' : 'false';
        } elseif ($value === null) {
            $value = '';
        }

        return self::truncate(self::filterSensitiveText((string)$value), self::MAX_VALUE_LENGTH);
    }

    private static function filterSensitiveText(string $value): string
    {
        $patterns = [
            '/((?:password|passwd|pwd|token|access_token|refresh_token|secret|auth|cookie|captcha|verify_code|signature|sign|csrf|salt)\s*[=:]\s*)([^&\s,;]+)/iu',
            '/((?:password|passwd|pwd|token|access_token|refresh_token|secret|auth|cookie|captcha|verify_code|signature|sign|csrf|salt)%5B?[^=]*=\s*)([^&\s,;]+)/iu',
        ];

        foreach ($patterns as $pattern) {
            $value = (string)preg_replace($pattern, '$1' . self::FILTERED, $value);
        }

        return $value;
    }

    private static function sortForJson($value)
    {
        if (!is_array($value)) {
            return $value;
        }

        $isList = array_keys($value) === range(0, count($value) - 1);
        if (!$isList) {
            ksort($value);
        }

        foreach ($value as $key => $item) {
            $value[$key] = self::sortForJson($item);
        }

        return $value;
    }

    private static function stringifyForJson($value)
    {
        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = self::stringifyForJson($item);
            }
            return $value;
        }

        if (is_scalar($value) || $value === null) {
            return $value;
        }

        if ($value instanceof Throwable) {
            return $value->getMessage();
        }

        return is_object($value) ? get_class($value) : gettype($value);
    }

    private static function normalizePath(string $path): string
    {
        $path = parse_url($path, PHP_URL_PATH);
        if (!is_string($path)) {
            return '';
        }

        return trim(strtolower($path), '/');
    }
}
