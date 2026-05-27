<?php

namespace app\common\services\auth;

use Yii;
use yii\base\BaseObject;

class WechatOpenLoginConfig extends BaseObject
{
    public const SCENE_LOGIN = 'login';
    public const SCENE_BIND = 'bind';
    public const SCOPE = 'snsapi_login';

    public bool $enabled = false;
    public string $appId = '';
    public string $appSecret = '';
    public string $loginRedirectUri = '';
    public string $bindRedirectUri = '';
    public int $stateTtl = 300;
    public int $httpTimeout = 5;

    public static function fromAppParams(): self
    {
        $params = Yii::$app->params['auth']['wechatOpenLogin'] ?? [];

        return new self([
            'enabled' => (bool)($params['enabled'] ?? false),
            'appId' => trim((string)($params['appId'] ?? '')),
            'appSecret' => trim((string)($params['appSecret'] ?? '')),
            'loginRedirectUri' => trim((string)($params['loginRedirectUri'] ?? '')),
            'bindRedirectUri' => trim((string)($params['bindRedirectUri'] ?? '')),
            'stateTtl' => max(60, (int)($params['stateTtl'] ?? 300)),
            'httpTimeout' => max(1, min(30, (int)($params['httpTimeout'] ?? 5))),
        ]);
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function isAvailable(string $scene): bool
    {
        return $this->availability($scene)['success'];
    }

    public function availability(string $scene): array
    {
        $scene = $this->normalizeScene($scene);
        if ($scene === '') {
            return $this->failure('WECHAT_OPEN_SCENE_INVALID', '微信扫码登录暂不可用。');
        }
        if (!$this->enabled) {
            return $this->failure('WECHAT_OPEN_DISABLED', '微信扫码登录暂不可用。');
        }
        if ($this->appId === '') {
            $this->logUnavailable('missing_app_id', $scene);

            return $this->failure('WECHAT_OPEN_CONFIG_INVALID', '微信扫码登录暂不可用。');
        }
        if ($this->appSecret === '') {
            $this->logUnavailable('missing_app_secret', $scene);

            return $this->failure('WECHAT_OPEN_CONFIG_INVALID', '微信扫码登录暂不可用。');
        }
        if ($this->redirectUri($scene) === '') {
            $this->logUnavailable('missing_redirect_uri', $scene);

            return $this->failure('WECHAT_OPEN_CONFIG_INVALID', '微信扫码登录暂不可用。');
        }

        return [
            'success' => true,
            'code' => 'OK',
            'message' => 'OK',
            'data' => [],
        ];
    }

    public function redirectUri(string $scene): string
    {
        $scene = $this->normalizeScene($scene);
        if ($scene === self::SCENE_LOGIN) {
            return $this->loginRedirectUri;
        }
        if ($scene === self::SCENE_BIND) {
            return $this->bindRedirectUri;
        }

        return '';
    }

    public function toWxLoginConfig(string $scene, string $state): array
    {
        $available = $this->availability($scene);
        if (!$available['success']) {
            return [
                'success' => false,
                'code' => 'WECHAT_OPEN_UNAVAILABLE',
                'message' => '微信扫码登录暂不可用。',
                'data' => [],
            ];
        }

        return [
            'success' => true,
            'code' => 'OK',
            'message' => 'OK',
            'data' => [
                'enabled' => true,
                'appId' => $this->appId,
                'scope' => self::SCOPE,
                'redirectUri' => $this->redirectUri($scene),
                'state' => $state,
                'stateTtl' => $this->stateTtl,
            ],
        ];
    }

    public function normalizeScene(string $scene): string
    {
        $scene = trim($scene);
        if (in_array($scene, [self::SCENE_LOGIN, self::SCENE_BIND], true)) {
            return $scene;
        }

        return '';
    }

    private function logUnavailable(string $reason, string $scene): void
    {
        Yii::warning([
            'event' => 'wechat_open_config_unavailable',
            'reason' => $reason,
            'scene' => $scene,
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
