<?php

namespace app\common\services\auth;

use Yii;
use yii\base\BaseObject;

class WechatOpenStateService extends BaseObject
{
    public const SCENE_LOGIN = WechatOpenLoginConfig::SCENE_LOGIN;
    public const SCENE_BIND = WechatOpenLoginConfig::SCENE_BIND;

    private const STATE_PATTERN = '/^[A-Za-z0-9_-]{24,128}$/';

    private ?WechatOpenLoginConfig $config = null;

    public function createLoginState(string $redirect = ''): string
    {
        return $this->createState(self::SCENE_LOGIN, [
            'redirect' => $this->normalizeRedirect($redirect),
        ]);
    }

    public function createBindState(int $staffId, int $merchantId): string
    {
        return $this->createState(self::SCENE_BIND, [
            'staff_id' => max(0, $staffId),
            'merchant_id' => max(0, $merchantId),
        ]);
    }

    public function createState(string $scene, array $payload = [], ?int $ttl = null): string
    {
        $scene = $this->config()->normalizeScene($scene);
        if ($scene === '') {
            return '';
        }

        $ttl = max(60, (int)($ttl ?? $this->config()->stateTtl));
        $state = $this->generateState();
        $payload = array_merge($payload, [
            'scene' => $scene,
            'created_at' => time(),
            'expires_at' => time() + $ttl,
        ]);

        Yii::$app->cache->set($this->cacheKey($scene, $state), $payload, $ttl);

        return $state;
    }

    public function consumeLoginState(string $state): array
    {
        return $this->consumeState(self::SCENE_LOGIN, $state);
    }

    public function consumeBindState(string $state, int $staffId, int $merchantId): array
    {
        return $this->consumeState(self::SCENE_BIND, $state, [
            'staff_id' => max(0, $staffId),
            'merchant_id' => max(0, $merchantId),
        ]);
    }

    public function consumeState(string $scene, string $state, array $expected = []): array
    {
        $scene = $this->config()->normalizeScene($scene);
        $state = trim($state);
        if ($scene === '' || $state === '' || !preg_match(self::STATE_PATTERN, $state)) {
            return $this->failure('WECHAT_OPEN_STATE_INVALID', '微信扫码状态无效或已过期。');
        }

        $key = $this->cacheKey($scene, $state);
        $payload = Yii::$app->cache->get($key);
        if (!is_array($payload)) {
            return $this->failure('WECHAT_OPEN_STATE_INVALID', '微信扫码状态无效或已过期。');
        }

        Yii::$app->cache->delete($key);

        if ((string)($payload['scene'] ?? '') !== $scene || (int)($payload['expires_at'] ?? 0) < time()) {
            return $this->failure('WECHAT_OPEN_STATE_INVALID', '微信扫码状态无效或已过期。');
        }

        foreach (['staff_id', 'merchant_id'] as $field) {
            if (array_key_exists($field, $expected) && (int)($payload[$field] ?? 0) !== (int)$expected[$field]) {
                return $this->failure('WECHAT_OPEN_STATE_INVALID', '微信扫码状态无效或已过期。');
            }
        }

        return [
            'success' => true,
            'code' => 'OK',
            'message' => 'OK',
            'data' => $this->safePayload($payload),
        ];
    }

    private function cacheKey(string $scene, string $state): string
    {
        // Key pattern: wechat_open:<scene>:<state>
        return 'wechat_open:' . $scene . ':' . $state;
    }

    private function generateState(): string
    {
        return rtrim(strtr(base64_encode(Yii::$app->security->generateRandomKey(32)), '+/', '-_'), '=');
    }

    private function normalizeRedirect(string $redirect): string
    {
        $redirect = trim($redirect);
        if ($redirect === '' || $redirect[0] !== '/' || str_starts_with($redirect, '//')) {
            return '';
        }

        return $redirect;
    }

    private function safePayload(array $payload): array
    {
        return [
            'scene' => (string)($payload['scene'] ?? ''),
            'redirect' => (string)($payload['redirect'] ?? ''),
            'staff_id' => (int)($payload['staff_id'] ?? 0),
            'merchant_id' => (int)($payload['merchant_id'] ?? 0),
            'created_at' => (int)($payload['created_at'] ?? 0),
            'expires_at' => (int)($payload['expires_at'] ?? 0),
        ];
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
