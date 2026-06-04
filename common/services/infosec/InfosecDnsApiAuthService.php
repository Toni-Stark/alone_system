<?php

namespace app\common\services\infosec;

use app\common\models\infosec\InfosecApiMerchant;
use app\common\services\applog\AppLogService;
use Throwable;
use Yii;
use yii\web\Request;

class InfosecDnsApiAuthService
{
    private const NONCE_CACHE_PREFIX = 'infosec_api_nonce:';
    private static array $localNonces = [];

    public function authenticate(?Request $request = null, ?string $rawBody = null): array
    {
        $request = $request ?? $this->request();
        $params = $this->requestParams($request);
        $headers = $this->requestHeaders($request);

        $appKey = $this->value($headers, $params, 'app_key', 'x-app-key');
        $timestamp = $this->value($headers, $params, 'timestamp', 'x-timestamp');
        $nonce = $this->value($headers, $params, 'nonce', 'x-nonce');
        $sign = $this->value($headers, $params, 'sign', 'x-sign');

        if ($appKey === '' || $timestamp === '' || $nonce === '' || $sign === '') {
            return $this->failed('AUTH_FAILED', '缺少鉴权参数。', $params);
        }

        if (preg_match('/^\d{10}$/', $timestamp) !== 1) {
            return $this->failed('SIGN_EXPIRED', 'timestamp 格式非法。', $params);
        }

        $window = $this->signatureWindow();
        if (abs(time() - (int)$timestamp) > $window) {
            return $this->failed('SIGN_EXPIRED', 'timestamp 超出允许窗口。', $params);
        }

        if (preg_match('/^[A-Za-z0-9_.:-]{1,128}$/', $nonce) !== 1) {
            return $this->failed('REPLAY_REJECTED', 'nonce 格式非法。', $params);
        }

        $client = $this->client($appKey);
        if ($client === null || empty($client['status'])) {
            return $this->failed('AUTH_FAILED', '客户端不存在或已禁用。', $params);
        }

        $secret = (string)($client['secret'] ?? '');
        $merchantId = (int)($client['merchant_id'] ?? 0);
        if ($secret === '' || $merchantId <= 0) {
            return $this->failed('AUTH_FAILED', '客户端配置不完整。', $params);
        }

        $rawBody = $rawBody ?? $this->rawBody($request);
        $expected = hash_hmac('sha256', $this->baseString($request, $timestamp, $nonce, $rawBody), $secret);
        if (!hash_equals($expected, strtolower($sign))) {
            return $this->failed('AUTH_FAILED', '签名校验失败。', $params);
        }

        if (!$this->storeNonce($appKey, $nonce)) {
            return $this->failed('REPLAY_REJECTED', 'nonce 在有效期内重复。', $params);
        }

        return [
            'success' => true,
            'code' => 'OK',
            'message' => '鉴权通过。',
            'merchant_id' => $merchantId,
            'app_key' => $appKey,
            'allow_fixture_state_fields' => !empty($client['allow_fixture_state_fields']),
        ];
    }

    public function baseString(?Request $request, string $timestamp, string $nonce, string $rawBody): string
    {
        return implode("\n", [
            $this->method($request),
            $this->path($request),
            $timestamp,
            $nonce,
            hash('sha256', $rawBody),
        ]);
    }

    private function failed(string $code, string $message, array $params): array
    {
        AppLogService::addErrLog('infosec_api_auth', AppLogService::stableJson([
            'code' => $code,
            'message' => $message,
            'auth' => AppLogService::filterSensitive($this->authLogParams($params)),
        ], 2000));

        return [
            'success' => false,
            'code' => $code,
            'message' => $message,
            'merchant_id' => 0,
        ];
    }

    private function authLogParams(array $params): array
    {
        $allowed = [];
        foreach (['app_key', 'timestamp', 'nonce', 'sign'] as $key) {
            if (array_key_exists($key, $params)) {
                $allowed[$key] = $params[$key];
            }
        }

        return $allowed;
    }

    private function request(): ?Request
    {
        try {
            if (Yii::$app !== null && Yii::$app->has('request')) {
                $request = Yii::$app->get('request');
                return $request instanceof Request ? $request : null;
            }
        } catch (Throwable $e) {
            return null;
        }

        return null;
    }

    private function requestParams(?Request $request): array
    {
        try {
            if ($request !== null) {
                return array_merge((array)$request->getQueryParams(), (array)$request->getBodyParams());
            }
        } catch (Throwable $e) {
            return [];
        }

        return array_merge($_GET, $_POST);
    }

    private function requestHeaders(?Request $request): array
    {
        $headers = [];
        try {
            if ($request !== null) {
                foreach ($request->headers as $name => $values) {
                    $headers[strtolower((string)$name)] = is_array($values) ? implode(',', $values) : (string)$values;
                }
                return $headers;
            }
        } catch (Throwable $e) {
            return [];
        }

        foreach ($_SERVER as $key => $value) {
            if (strpos($key, 'HTTP_') === 0) {
                $headers[strtolower(str_replace('_', '-', substr($key, 5)))] = (string)$value;
            }
        }

        return $headers;
    }

    private function value(array $headers, array $params, string $paramKey, string $headerKey): string
    {
        if (isset($headers[$headerKey])) {
            return trim((string)$headers[$headerKey]);
        }

        if (isset($params[$paramKey])) {
            return trim((string)$params[$paramKey]);
        }

        return '';
    }

    private function client(string $appKey): ?array
    {
        $merchantClient = $this->merchantClient($appKey);
        if ($merchantClient !== null) {
            return $merchantClient;
        }

        return $this->configuredClient($appKey);
    }

    private function merchantClient(string $appKey): ?array
    {
        try {
            $merchant = InfosecApiMerchant::findByAppKey($appKey)->one();
        } catch (Throwable $e) {
            return null;
        }

        return $merchant instanceof InfosecApiMerchant ? $merchant->toAuthClient() : null;
    }

    private function configuredClient(string $appKey): ?array
    {
        try {
            $clients = Yii::$app->params['infosecApi']['clients'] ?? [];
            return isset($clients[$appKey]) && is_array($clients[$appKey]) ? $clients[$appKey] : null;
        } catch (Throwable $e) {
            return null;
        }
    }

    private function signatureWindow(): int
    {
        try {
            return max(1, (int)(Yii::$app->params['infosecApi']['signatureWindow'] ?? 300));
        } catch (Throwable $e) {
            return 300;
        }
    }

    private function nonceTtl(): int
    {
        try {
            return max(1, (int)(Yii::$app->params['infosecApi']['nonceTtl'] ?? $this->signatureWindow()));
        } catch (Throwable $e) {
            return 300;
        }
    }

    private function storeNonce(string $appKey, string $nonce): bool
    {
        $key = self::NONCE_CACHE_PREFIX . hash('sha256', $appKey . ':' . $nonce);
        $ttl = $this->nonceTtl();

        try {
            if (Yii::$app !== null && Yii::$app->has('cache')) {
                return (bool)Yii::$app->cache->add($key, 1, $ttl);
            }
        } catch (Throwable $e) {
            // Fallback below is only for CLI/static smoke checks without a cache component.
        }

        $now = time();
        foreach (self::$localNonces as $nonceKey => $expiresAt) {
            if ($expiresAt <= $now) {
                unset(self::$localNonces[$nonceKey]);
            }
        }

        if (isset(self::$localNonces[$key])) {
            return false;
        }

        self::$localNonces[$key] = $now + $ttl;

        return true;
    }

    private function rawBody(?Request $request): string
    {
        try {
            return $request !== null ? (string)$request->getRawBody() : (string)file_get_contents('php://input');
        } catch (Throwable $e) {
            return '';
        }
    }

    private function method(?Request $request): string
    {
        try {
            return $request !== null ? strtoupper((string)$request->method) : strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? ''));
        } catch (Throwable $e) {
            return '';
        }
    }

    private function path(?Request $request): string
    {
        try {
            if ($request !== null) {
                return '/' . trim((string)$request->pathInfo, '/');
            }
        } catch (Throwable $e) {
            return '';
        }

        $path = parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);

        return '/' . trim(is_string($path) ? $path : '', '/');
    }
}
