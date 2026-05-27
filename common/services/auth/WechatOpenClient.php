<?php

namespace app\common\services\auth;

use Yii;
use yii\base\BaseObject;

class WechatOpenClient extends BaseObject
{
    private const ACCESS_TOKEN_URL = 'https://api.weixin.qq.com/sns/oauth2/access_token';

    private ?WechatOpenLoginConfig $config = null;

    public function exchangeCode(string $code, string $scene = WechatOpenLoginConfig::SCENE_LOGIN): array
    {
        $code = trim($code);
        if ($code === '') {
            return $this->failure('WECHAT_OPEN_CODE_REQUIRED', '微信扫码登录失败，请重新扫码。');
        }

        $available = $this->config()->availability($scene);
        if (!$available['success']) {
            return $this->failure('WECHAT_OPEN_UNAVAILABLE', '微信扫码登录暂不可用。');
        }

        $params = [
            'appid' => $this->config()->appId,
            'secret' => $this->config()->appSecret,
            'grant_type' => 'authorization_code',
            'code' => $code,
        ];
        $response = $this->getJson(self::ACCESS_TOKEN_URL, $params);
        if (!$response['success']) {
            return $response;
        }

        $body = $response['data'];
        $errcode = (int)($body['errcode'] ?? 0);
        if ($errcode !== 0) {
            Yii::warning([
                'event' => 'wechat_open_api_failed',
                'errcode' => $errcode,
            ], __METHOD__);

            return $this->failure('WECHAT_OPEN_API_FAILED', '微信扫码登录失败，请重新扫码。');
        }

        $openid = trim((string)($body['openid'] ?? ''));
        $unionid = trim((string)($body['unionid'] ?? ''));
        if ($openid === '' || $unionid === '') {
            Yii::warning([
                'event' => 'wechat_open_identity_invalid',
                'has_openid' => $openid !== '',
                'has_unionid' => $unionid !== '',
            ], __METHOD__);

            return $this->failure('WECHAT_OPEN_IDENTITY_INVALID', '微信身份不可用，请联系管理员。');
        }

        $identity = new WechatOpenIdentity($openid, $unionid);

        return [
            'success' => true,
            'code' => 'OK',
            'message' => 'OK',
            'data' => [
                'identity' => $identity,
                'masked_identity' => $identity->toSafeArray(),
            ],
        ];
    }

    private function getJson(string $url, array $params): array
    {
        $requestUrl = $url . '?' . http_build_query($params);
        $timeout = $this->config()->httpTimeout;
        $body = false;
        $statusCode = 0;

        if (function_exists('curl_init')) {
            $curl = curl_init($requestUrl);
            curl_setopt_array($curl, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => $timeout,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);
            $body = curl_exec($curl);
            $statusCode = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
            $errno = curl_errno($curl);
            curl_close($curl);

            if ($errno !== 0) {
                Yii::warning([
                    'event' => 'wechat_open_http_failed',
                    'errno' => $errno,
                ], __METHOD__);

                return $this->failure('WECHAT_OPEN_API_FAILED', '微信扫码登录失败，请重新扫码。');
            }
        } else {
            $context = stream_context_create([
                'http' => [
                    'method' => 'GET',
                    'timeout' => $timeout,
                    'ignore_errors' => true,
                ],
                'ssl' => [
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                ],
            ]);
            $body = @file_get_contents($requestUrl, false, $context);
            $statusCode = $this->statusCodeFromHeaders($http_response_header ?? []);
        }

        if (!is_string($body) || $body === '' || $statusCode < 200 || $statusCode >= 300) {
            Yii::warning([
                'event' => 'wechat_open_http_unexpected',
                'status' => $statusCode,
            ], __METHOD__);

            return $this->failure('WECHAT_OPEN_API_FAILED', '微信扫码登录失败，请重新扫码。');
        }

        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            Yii::warning([
                'event' => 'wechat_open_json_invalid',
            ], __METHOD__);

            return $this->failure('WECHAT_OPEN_API_FAILED', '微信扫码登录失败，请重新扫码。');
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

    private function config(): WechatOpenLoginConfig
    {
        if ($this->config === null) {
            $this->config = WechatOpenLoginConfig::fromAppParams();
        }

        return $this->config;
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

final class WechatOpenIdentity
{
    private string $openid;
    private string $unionid;

    public function __construct(string $openid, string $unionid)
    {
        $this->openid = $openid;
        $this->unionid = $unionid;
    }

    public function getOpenid(): string
    {
        return $this->openid;
    }

    public function getUnionid(): string
    {
        return $this->unionid;
    }

    public function toSafeArray(): array
    {
        return [
            'openid' => $this->mask($this->openid),
            'unionid' => $this->mask($this->unionid),
        ];
    }

    private function mask(string $value): string
    {
        $length = strlen($value);
        if ($length <= 8) {
            return $value === '' ? '' : str_repeat('*', $length);
        }

        return substr($value, 0, 4) . str_repeat('*', max(4, $length - 8)) . substr($value, -4);
    }
}
