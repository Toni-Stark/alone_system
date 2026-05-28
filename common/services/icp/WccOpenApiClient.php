<?php

namespace app\common\services\icp;

use Yii;
use yii\base\BaseObject;

class WccOpenApiClient extends BaseObject
{
    private const ACTION_PATHS = [
        'query_beian_no' => '/beian/status',
    ];

    public string $baseUrl = '';
    public string $appId = '';
    public string $appKey = '';
    public int $timeout = 5;

    public static function fromAppParams(): self
    {
        $params = Yii::$app->params['wccOpenApi'] ?? [];

        return new self([
            'baseUrl' => rtrim(trim((string)($params['baseUrl'] ?? '')), '/'),
            'appId' => trim((string)($params['appId'] ?? '')),
            'appKey' => trim((string)($params['appKey'] ?? '')),
            'timeout' => max(1, min(30, (int)($params['timeout'] ?? 5))),
        ]);
    }

    public function queryBeianStatus(string $domain): array
    {
        $domain = trim($domain);
        if ($domain === '') {
            return $this->failure('REQUEST_INVALID', '查询域名不能为空。');
        }

        $response = $this->request('query_beian_no', [
            'domain' => $domain,
        ]);
        if (!$response['success']) {
            return $response;
        }

        $beianNo = $this->extractBeianNo($response['data']['result'] ?? []);
        if ($beianNo === '') {
            return [
                'success' => false,
                'code' => 'BEIAN_NO_NOT_FOUND',
                'message' => '未查询到备案号。',
                'data' => [
                    'beianNo' => '',
                    'result' => $response['data']['result'],
                ],
            ];
        }

        return [
            'success' => true,
            'code' => 'OK',
            'message' => 'OK',
            'data' => [
                'beianNo' => $beianNo,
                'result' => $response['data']['result'],
            ],
        ];
    }

    public function request(string $action, array $params): array
    {
        if (!isset(self::ACTION_PATHS[$action])) {
            return $this->failure('ACTION_NOT_SUPPORTED', '不支持的 OpenAPI 操作。');
        }

        $available = $this->availability();
        if (!$available['success']) {
            return $available;
        }

        $payload = $this->buildSignedPayload($params);
        $response = $this->postJson($this->baseUrl . self::ACTION_PATHS[$action], $payload);
        if (!$response['success']) {
            return $response;
        }

        return [
            'success' => true,
            'code' => 'OK',
            'message' => 'OK',
            'data' => [
                'action' => $action,
                'path' => self::ACTION_PATHS[$action],
                'result' => $response['data'],
            ],
        ];
    }

    public function availability(): array
    {
        if ($this->baseUrl === '') {
            $this->logConfigMissing('base_url');

            return $this->failure('CONFIG_MISSING', 'WCC OpenAPI 配置缺失。');
        }
        if ($this->appId === '') {
            $this->logConfigMissing('app_id');

            return $this->failure('CONFIG_MISSING', 'WCC OpenAPI 配置缺失。');
        }
        if ($this->appKey === '') {
            $this->logConfigMissing('app_key');

            return $this->failure('CONFIG_MISSING', 'WCC OpenAPI 配置缺失。');
        }

        return [
            'success' => true,
            'code' => 'OK',
            'message' => 'OK',
            'data' => [],
        ];
    }

    private function buildSignedPayload(array $params): array
    {
        $payload = $this->normalizeParams($params);
        $payload['app_id'] = $this->appId;
        $payload['timestamp'] = (string)time();

        $signParams = $payload;
        $signParams['app_key'] = $this->appKey;
        ksort($signParams);

        $payload['sign'] = md5(http_build_query($signParams));

        return $payload;
    }

    private function normalizeParams(array $params): array
    {
        $normalized = [];
        foreach ($params as $key => $value) {
            if (!is_string($key) || $key === '' || $key === 'app_key' || $key === 'sign') {
                continue;
            }
            if (is_scalar($value) || $value === null) {
                $normalized[$key] = trim((string)$value);
            }
        }

        return $normalized;
    }

    private function postJson(string $url, array $payload): array
    {
        $body = false;
        $statusCode = 0;

        if (function_exists('curl_init')) {
            $curl = curl_init($url);
            curl_setopt_array($curl, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => http_build_query($payload),
                CURLOPT_CONNECTTIMEOUT => $this->timeout,
                CURLOPT_TIMEOUT => $this->timeout,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/x-www-form-urlencoded',
                    'Accept: application/json',
                ],
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);
            $body = curl_exec($curl);
            $statusCode = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
            $errno = curl_errno($curl);
            curl_close($curl);

            if ($errno !== 0) {
                Yii::warning([
                    'event' => 'wcc_openapi_http_failed',
                    'errno' => $errno,
                ], __METHOD__);

                return $this->failure('OPENAPI_HTTP_FAILED', 'WCC OpenAPI 请求失败。');
            }
        } else {
            $context = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => implode("\r\n", [
                        'Content-Type: application/x-www-form-urlencoded',
                        'Accept: application/json',
                    ]),
                    'content' => http_build_query($payload),
                    'timeout' => $this->timeout,
                    'ignore_errors' => true,
                ],
                'ssl' => [
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                ],
            ]);
            $body = @file_get_contents($url, false, $context);
            $statusCode = $this->statusCodeFromHeaders($http_response_header ?? []);
        }

        if (!is_string($body) || $body === '' || $statusCode < 200 || $statusCode >= 300) {
            Yii::warning([
                'event' => 'wcc_openapi_http_unexpected',
                'status' => $statusCode,
            ], __METHOD__);

            return $this->failure('OPENAPI_HTTP_FAILED', 'WCC OpenAPI 请求失败。');
        }

        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            Yii::warning([
                'event' => 'wcc_openapi_json_invalid',
                'status' => $statusCode,
            ], __METHOD__);

            return $this->failure('OPENAPI_JSON_INVALID', 'WCC OpenAPI 响应格式异常。');
        }

        return [
            'success' => true,
            'code' => 'OK',
            'message' => 'OK',
            'data' => $decoded,
        ];
    }

    private function statusCodeFromHeaders(array $headers): int
    {
        foreach ($headers as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})\b/', (string)$header, $matches)) {
                return (int)$matches[1];
            }
        }

        return 0;
    }

    private function extractBeianNo(array $result): string
    {
        foreach (['phylicnum', 'beian_no', 'beianNo', 'license'] as $field) {
            $value = trim((string)($result[$field] ?? ''));
            if ($value !== '') {
                return $value;
            }
        }

        foreach (['data', 'result'] as $container) {
            if (isset($result[$container]) && is_array($result[$container])) {
                $value = $this->extractBeianNo($result[$container]);
                if ($value !== '') {
                    return $value;
                }
            }
        }

        return '';
    }

    private function logConfigMissing(string $field): void
    {
        Yii::warning([
            'event' => 'wcc_openapi_config_missing',
            'field' => $field,
        ], __METHOD__);
    }

    private function failure(string $code, string $message): array
    {
        return [
            'success' => false,
            'code' => $code,
            'message' => $message,
            'data' => [],
        ];
    }
}
