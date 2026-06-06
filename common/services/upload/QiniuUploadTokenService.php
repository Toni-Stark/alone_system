<?php

namespace app\common\services\upload;

use app\common\services\applog\AppLogService;
use Qiniu\Auth;
use Throwable;
use Yii;

class QiniuUploadTokenService
{
    public const CODE_OK = 'OK';
    public const CODE_PARAM_INVALID = 'PARAM_INVALID';
    public const CODE_BUCKET_NOT_ALLOWED = 'BUCKET_NOT_ALLOWED';
    public const CODE_CONFIG_INVALID = 'QINIU_CONFIG_INVALID';
    public const CODE_TOKEN_FAILED = 'QINIU_TOKEN_FAILED';
    public const CODE_SERVER_ERROR = 'SERVER_ERROR';

    private const DEFAULT_TTL_MIN = 1;
    private const BUCKET_PATTERN = '/^[A-Za-z0-9._-]*$/';

    /** @var callable|null */
    private $tokenGenerator;

    public function __construct(?callable $tokenGenerator = null)
    {
        $this->tokenGenerator = $tokenGenerator;
    }

    public function createToken($bucket = null): array
    {
        try {
            $config = $this->config();
            if (!is_array($config)) {
                return $this->failure(self::CODE_CONFIG_INVALID, [
                    'scene' => 'config',
                    'bucket' => $this->safeBucketForLog($bucket),
                ]);
            }

            $input = $this->normalizeBucketInput($bucket);
            if (!$input['success']) {
                return $this->failure($input['code'], [
                    'scene' => 'bucket_input',
                    'bucket' => $this->safeBucketForLog($bucket),
                ]);
            }

            $resolved = $this->resolveBucket($config, $input['bucket']);
            if (!$resolved['success']) {
                return $this->failure($resolved['code'], [
                    'scene' => $resolved['scene'] ?? 'bucket_resolve',
                    'bucket' => $input['bucket'],
                    'resolved_bucket' => $resolved['bucket'] ?? '',
                ]);
            }

            try {
                $uptoken = $this->generateUploadToken($resolved);
            } catch (Throwable $e) {
                return $this->failure(self::CODE_TOKEN_FAILED, [
                    'scene' => 'token_generate',
                    'bucket' => $input['bucket'],
                    'resolved_bucket' => $resolved['bucket'],
                    'exception' => get_class($e),
                ]);
            }

            if ($uptoken === '') {
                return $this->failure(self::CODE_TOKEN_FAILED, [
                    'scene' => 'token_empty',
                    'bucket' => $input['bucket'],
                    'resolved_bucket' => $resolved['bucket'],
                ]);
            }

            return $this->success($uptoken, $resolved['bucket'], $resolved['ttl'], $resolved['domain']);
        } catch (Throwable $e) {
            return $this->failure(self::CODE_SERVER_ERROR, [
                'scene' => 'unexpected',
                'bucket' => $this->safeBucketForLog($bucket),
                'exception' => get_class($e),
            ]);
        }
    }

    public function generate($bucket = null): array
    {
        return $this->createToken($bucket);
    }

    private function config()
    {
        if (Yii::$app === null || !isset(Yii::$app->params)) {
            return null;
        }

        return Yii::$app->params['qiniuUpload'] ?? null;
    }

    private function normalizeBucketInput($bucket): array
    {
        if ($bucket === null) {
            return ['success' => true, 'bucket' => ''];
        }

        if (!is_scalar($bucket)) {
            return ['success' => false, 'code' => self::CODE_PARAM_INVALID];
        }

        $bucket = trim((string)$bucket);
        if (strlen($bucket) > 128 || preg_match(self::BUCKET_PATTERN, $bucket) !== 1) {
            return ['success' => false, 'code' => self::CODE_PARAM_INVALID];
        }

        return ['success' => true, 'bucket' => $bucket];
    }

    private function resolveBucket(array $config, string $bucket): array
    {
        $ttl = $this->positiveInt($config['tokenTtl'] ?? null);
        $default = $this->normalizeCredentialConfig($config['default'] ?? null);
        if ($ttl < self::DEFAULT_TTL_MIN || !$this->hasRequiredDefault($default)) {
            return $this->resolveFailure(self::CODE_CONFIG_INVALID, 'default_config');
        }

        if ($bucket === '' || $bucket === 'default') {
            return $this->resolveSuccess($default, $default['bucket'], $ttl, 'default');
        }

        if ($bucket === 'violation') {
            $merchant = $this->normalizeCredentialConfig($config['merchants']['violation'] ?? null);
            if (!$this->hasRequiredCredential($merchant)) {
                return $this->resolveFailure(self::CODE_CONFIG_INVALID, 'violation_config', $default['bucket']);
            }

            return $this->resolveSuccess($merchant, $default['bucket'], $ttl, 'violation', $default['domain']);
        }

        if ($bucket === 'not-record') {
            $merchant = $this->normalizeCredentialConfig($config['merchants']['not-record'] ?? null);
            if (!$this->hasRequiredCredential($merchant)) {
                return $this->resolveFailure(self::CODE_CONFIG_INVALID, 'not_record_config', $default['bucket']);
            }

            $resolvedBucket = $merchant['bucket'] !== '' ? $merchant['bucket'] : $default['bucket'];

            return $this->resolveSuccess($merchant, $resolvedBucket, $ttl, 'not-record', $default['domain']);
        }

        $allowed = $this->resolveAllowedBucket($config['allowedBuckets'] ?? [], $bucket);
        if (!$allowed['success']) {
            return $this->resolveFailure($allowed['code'], $allowed['scene']);
        }

        $credential = $default;
        if ($allowed['domain'] !== '') {
            $credential['domain'] = $allowed['domain'];
        }

        return $this->resolveSuccess($credential, $allowed['bucket'], $ttl, 'allowed', $default['domain']);
    }

    private function normalizeCredentialConfig($config): array
    {
        if (!is_array($config)) {
            return [
                'accessKey' => '',
                'secretKey' => '',
                'bucket' => '',
                'domain' => '',
            ];
        }

        return [
            'accessKey' => trim((string)($config['accessKey'] ?? $config['ak'] ?? '')),
            'secretKey' => trim((string)($config['secretKey'] ?? $config['sk'] ?? '')),
            'bucket' => trim((string)($config['bucket'] ?? '')),
            'domain' => trim((string)($config['domain'] ?? '')),
        ];
    }

    private function hasRequiredDefault(array $config): bool
    {
        return $this->hasRequiredCredential($config) && $config['bucket'] !== '';
    }

    private function hasRequiredCredential(array $config): bool
    {
        return $config['accessKey'] !== '' && $config['secretKey'] !== '';
    }

    private function resolveAllowedBucket($allowedBuckets, string $bucket): array
    {
        if (!is_array($allowedBuckets)) {
            return ['success' => false, 'code' => self::CODE_CONFIG_INVALID, 'scene' => 'allowed_config'];
        }

        foreach ($allowedBuckets as $key => $value) {
            $candidateName = is_int($key) ? (string)$value : (string)$key;
            if ($candidateName !== $bucket) {
                continue;
            }

            if (is_array($value)) {
                $resolvedBucket = trim((string)($value['bucket'] ?? ''));
                $domain = trim((string)($value['domain'] ?? ''));
            } else {
                $resolvedBucket = is_int($key) ? trim((string)$value) : trim((string)$value);
                $domain = '';
            }

            if ($resolvedBucket === '') {
                return ['success' => false, 'code' => self::CODE_BUCKET_NOT_ALLOWED, 'scene' => 'allowed_bucket_empty'];
            }

            return [
                'success' => true,
                'bucket' => $resolvedBucket,
                'domain' => $domain,
            ];
        }

        return ['success' => false, 'code' => self::CODE_BUCKET_NOT_ALLOWED, 'scene' => 'bucket_not_allowed'];
    }

    private function resolveSuccess(array $credential, string $bucket, int $ttl, string $scene, string $domainFallback = ''): array
    {
        return [
            'success' => true,
            'scene' => $scene,
            'accessKey' => $credential['accessKey'],
            'secretKey' => $credential['secretKey'],
            'bucket' => $bucket,
            'ttl' => $ttl,
            'domain' => $credential['domain'] !== '' ? $credential['domain'] : $domainFallback,
        ];
    }

    private function resolveFailure(string $code, string $scene, string $bucket = ''): array
    {
        return [
            'success' => false,
            'code' => $code,
            'scene' => $scene,
            'bucket' => $bucket,
        ];
    }

    private function generateUploadToken(array $resolved): string
    {
        if ($this->tokenGenerator !== null) {
            return trim((string)call_user_func($this->tokenGenerator, [
                'accessKey' => $resolved['accessKey'],
                'secretKey' => $resolved['secretKey'],
                'bucket' => $resolved['bucket'],
                'expires' => $resolved['ttl'],
                'scene' => $resolved['scene'],
            ]));
        }

        if (class_exists(Auth::class)) {
            $auth = new Auth($resolved['accessKey'], $resolved['secretKey']);

            return trim((string)$auth->uploadToken($resolved['bucket'], null, $resolved['ttl']));
        }

        return $this->generateCompatibleUploadToken(
            $resolved['accessKey'],
            $resolved['secretKey'],
            $resolved['bucket'],
            $resolved['ttl']
        );
    }

    private function generateCompatibleUploadToken(string $accessKey, string $secretKey, string $bucket, int $ttl): string
    {
        $policy = [
            'scope' => $bucket,
            'deadline' => time() + $ttl,
        ];
        $encodedPolicy = $this->urlSafeBase64(json_encode($policy, JSON_UNESCAPED_SLASHES));
        $signature = hash_hmac('sha1', $encodedPolicy, $secretKey, true);

        return $accessKey . ':' . $this->urlSafeBase64($signature) . ':' . $encodedPolicy;
    }

    private function urlSafeBase64(string $value): string
    {
        return str_replace(['+', '/'], ['-', '_'], base64_encode($value));
    }

    private function success(string $uptoken, string $bucket, int $ttl, string $domain): array
    {
        return [
            'success' => true,
            'code' => self::CODE_OK,
            'message' => '上传令牌生成成功。',
            'uptoken' => $uptoken,
            'data' => [
                'uptoken' => $uptoken,
                'bucket' => $bucket,
                'expires_in' => $ttl,
                'domain' => $domain,
            ],
        ];
    }

    private function failure(string $code, array $context): array
    {
        $this->logFailure($code, $context);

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
            self::CODE_BUCKET_NOT_ALLOWED => 'bucket 未配置或不允许上传。',
            self::CODE_CONFIG_INVALID => '七牛上传配置不可用。',
            self::CODE_TOKEN_FAILED => '七牛上传令牌生成失败。',
            self::CODE_SERVER_ERROR => '服务暂时不可用。',
        ];

        return $messages[$code] ?? '服务暂时不可用。';
    }

    private function logFailure(string $code, array $context): void
    {
        try {
            $payload = AppLogService::filterSensitive([
                'code' => $code,
                'scene' => $context['scene'] ?? '',
                'bucket' => $context['bucket'] ?? '',
                'resolved_bucket' => $context['resolved_bucket'] ?? '',
                'exception' => $context['exception'] ?? '',
            ]);
            Yii::error(AppLogService::stableJson($payload, 1000), 'qiniuUpload');
        } catch (Throwable $e) {
        }
    }

    private function positiveInt($value): int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && preg_match('/^[1-9][0-9]*$/', $value) === 1) {
            return (int)$value;
        }

        return 0;
    }

    private function safeBucketForLog($bucket): string
    {
        if (!is_scalar($bucket)) {
            return '';
        }

        return substr(trim((string)$bucket), 0, 128);
    }
}
