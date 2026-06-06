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
    public const CODE_SERVER_ERROR = 'SERVER_ERROR';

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

        $bucket = trim((string)($bucket ?? self::DEFAULT_BUCKET));
        $bucket = $bucket === '' ? self::DEFAULT_BUCKET : $bucket;
        $merchantId = $this->defaultMerchantId();

        if ($bucket === self::VIOLATION_BUCKET) {
            $merchantId = $this->violationMerchantId();
            $bucket = self::DEFAULT_BUCKET;
        }

        if ($bucket === self::NOT_RECORD_BUCKET) {
            $merchantId = $this->violationMerchantId();
        }

        try {
            $result = $this->getUploadKey($merchantId, null, $bucket);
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

    public function generate($bucket = self::DEFAULT_BUCKET): array
    {
        return $this->createToken($bucket);
    }

    private function getUploadKey(int $merchantId, ?string $key, string $bucket)
    {
        $config = $this->merchantConfig($merchantId);
        if ($config === [] || !isset($config['bucket'][$bucket])) {
            return false;
        }

        $realBucket = trim((string)$config['bucket'][$bucket]);
        $ak = trim((string)($config['ak'] ?? ''));
        $sk = trim((string)($config['sk'] ?? ''));
        if ($ak === '' || $sk === '' || $realBucket === '') {
            return false;
        }

        $expires = $this->expires();
        $auth = new Auth($ak, $sk);

        return [
            'uptoken' => (string)$auth->uploadToken($realBucket, $key, $expires),
            'bucket' => $realBucket,
            'expires' => $expires,
        ];
    }

    private function merchantConfig(int $merchantId): array
    {
        $configs = $this->qiniuConfig()['configs'] ?? [];
        if (!is_array($configs)) {
            return [];
        }

        $config = $configs[$merchantId] ?? $configs[(string)$merchantId] ?? [];

        return is_array($config) ? $config : [];
    }

    private function qiniuConfig(): array
    {
        if (Yii::$app === null || !isset(Yii::$app->params['qiniuUpload']) || !is_array(Yii::$app->params['qiniuUpload'])) {
            return [];
        }

        return Yii::$app->params['qiniuUpload'];
    }

    private function defaultMerchantId(): int
    {
        return max(0, (int)($this->qiniuConfig()['defaultMerchantId'] ?? 0));
    }

    private function violationMerchantId(): int
    {
        return max(0, (int)($this->qiniuConfig()['violationMerchantId'] ?? self::DEFAULT_VIOLATION_MERCHANT_ID));
    }

    private function expires(): int
    {
        $expires = (int)($this->qiniuConfig()['expires'] ?? self::DEFAULT_EXPIRES);

        return $expires > 0 ? $expires : self::DEFAULT_EXPIRES;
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
            self::CODE_SERVER_ERROR => '服务暂时不可用。',
        ];

        return $messages[$code] ?? '服务暂时不可用。';
    }
}
