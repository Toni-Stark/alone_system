<?php

namespace app\common\services\upload;

use Qiniu\Auth;
use Throwable;
use Yii;

class QiniuUploadTokenService
{
    public const CODE_OK = 'OK';
    public const CODE_PARAM_INVALID = 'PARAM_INVALID';
    public const CODE_CONFIG_INVALID = 'QINIU_CONFIG_INVALID';
    public const CODE_TOKEN_FAILED = 'QINIU_TOKEN_FAILED';

    private const DEFAULT_BUCKET = 'default';
    private const VIOLATION_BUCKET = 'violation';
    private const NOT_RECORD_BUCKET = 'not-record';
    private const DEFAULT_EXPIRES = 3600;
    private const DEFAULT_VIOLATION_MERCHANT_ID = 99;

    public function createToken($bucket = self::DEFAULT_BUCKET): array
    {
        if (!is_scalar($bucket) && $bucket !== null) {
            return $this->failure(self::CODE_PARAM_INVALID);
        }

        $config = Yii::$app->params['qiniuUpload'] ?? [];
        if (!is_array($config)) {
            return $this->failure(self::CODE_CONFIG_INVALID);
        }

        $bucket = trim((string)($bucket ?? self::DEFAULT_BUCKET));
        $bucket = $bucket === '' ? self::DEFAULT_BUCKET : $bucket;
        $merchantId = max(0, (int)($config['defaultMerchantId'] ?? 0));

        if ($bucket === self::VIOLATION_BUCKET) {
            $merchantId = max(0, (int)($config['violationMerchantId'] ?? self::DEFAULT_VIOLATION_MERCHANT_ID));
            $bucket = self::DEFAULT_BUCKET;
        }

        if ($bucket === self::NOT_RECORD_BUCKET) {
            $merchantId = max(0, (int)($config['violationMerchantId'] ?? self::DEFAULT_VIOLATION_MERCHANT_ID));
        }

        try {
            $result = $this->getUploadKey($config, $merchantId, null, $bucket);
        } catch (Throwable $e) {
            Yii::error([
                'code' => self::CODE_TOKEN_FAILED,
                'merchant_id' => $merchantId,
                'bucket' => $bucket,
                'exception' => get_class($e),
            ], 'qiniuUpload');

            return $this->failure(self::CODE_TOKEN_FAILED);
        }

        if ($result === false || (string)$result['uptoken'] === '') {
            return $this->failure(self::CODE_CONFIG_INVALID);
        }

        return [
            'success' => true,
            'code' => self::CODE_OK,
            'message' => '上传令牌生成成功。',
            'uptoken' => (string)$result['uptoken'],
            'data' => [
                'uptoken' => (string)$result['uptoken'],
                'bucket' => (string)$result['bucket'],
                'expires_in' => (int)$result['expires'],
            ],
        ];
    }

    private function getUploadKey(array $qiniuConfig, int $merchantId, ?string $key, string $bucket)
    {
        $configs = $qiniuConfig['configs'] ?? [];
        if (!is_array($configs)) {
            return false;
        }

        $config = $configs[$merchantId] ?? $configs[(string)$merchantId] ?? [];
        if ($config === [] || !isset($config['bucket'][$bucket])) {
            return false;
        }

        $realBucket = trim((string)$config['bucket'][$bucket]);
        $ak = trim((string)($config['ak'] ?? ''));
        $sk = trim((string)($config['sk'] ?? ''));
        if ($ak === '' || $sk === '' || $realBucket === '') {
            return false;
        }

        $expires = (int)($qiniuConfig['expires'] ?? self::DEFAULT_EXPIRES);
        $expires = $expires > 0 ? $expires : self::DEFAULT_EXPIRES;
        $auth = new Auth($ak, $sk);

        return [
            'uptoken' => (string)$auth->uploadToken($realBucket, $key, $expires),
            'bucket' => $realBucket,
            'expires' => $expires,
        ];
    }

    private function failure(string $code): array
    {
        return [
            'success' => false,
            'code' => $code,
            'message' => $this->message($code),
            'uptoken' => '',
            'data' => [],
        ];
    }

    private function message(string $code): string
    {
        $messages = [
            self::CODE_PARAM_INVALID => 'bucket 参数非法。',
            self::CODE_CONFIG_INVALID => '七牛上传配置不可用。',
            self::CODE_TOKEN_FAILED => '七牛上传令牌生成失败。',
        ];

        return $messages[$code] ?? '服务暂时不可用。';
    }
}
