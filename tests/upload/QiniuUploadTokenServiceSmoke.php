<?php

use app\common\services\upload\QiniuUploadTokenService;

defined('YII_DEBUG') or define('YII_DEBUG', false);
defined('YII_ENV') or define('YII_ENV', 'test');

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';
require $root . '/vendor/yiisoft/yii2/Yii.php';

Yii::setAlias('@app', $root);

if (!class_exists('QiniuUploadTokenSmokeApp')) {
    class QiniuUploadTokenSmokeApp
    {
        public array $params = [];

        public function __construct(array $params = [])
        {
            $this->params = $params;
        }
    }
}

$fail = static function (string $message): void {
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
};

$assertSame = static function ($expected, $actual, string $message) use ($fail): void {
    if ($expected !== $actual) {
        $fail($message . ' Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
};

$assertTrue = static function ($actual, string $message) use ($fail): void {
    if ($actual !== true) {
        $fail($message . ' Expected true, got ' . var_export($actual, true));
    }
};

$assertFalse = static function ($actual, string $message) use ($fail): void {
    if ($actual !== false) {
        $fail($message . ' Expected false, got ' . var_export($actual, true));
    }
};

$assertNotContains = static function (string $needle, string $haystack, string $message) use ($fail): void {
    if ($needle !== '' && strpos($haystack, $needle) !== false) {
        $fail($message . ' Unexpected ' . var_export($needle, true) . ' in ' . var_export($haystack, true));
    }
};

$baseConfig = [
    'default' => [
        'accessKey' => 'default-access-key-smoke',
        'secretKey' => 'default-secret-key-smoke',
        'bucket' => 'default-bucket',
        'domain' => 'https://default-cdn.example.test',
    ],
    'merchants' => [
        'violation' => [
            'accessKey' => 'violation-access-key-smoke',
            'secretKey' => 'violation-secret-key-smoke',
        ],
        'not-record' => [
            'accessKey' => 'not-record-access-key-smoke',
            'secretKey' => 'not-record-secret-key-smoke',
            'bucket' => 'not-record-bucket',
            'domain' => 'https://not-record-cdn.example.test',
        ],
    ],
    'allowedBuckets' => [
        'assets' => 'assets-bucket',
        'logs' => [
            'bucket' => 'logs-bucket',
            'domain' => 'https://logs-cdn.example.test',
        ],
        'direct-bucket',
    ],
    'tokenTtl' => 600,
];

$calls = [];
$serviceFactory = static function (array $config, ?callable $generator = null) use (&$calls): QiniuUploadTokenService {
    Yii::$app = new QiniuUploadTokenSmokeApp(['qiniuUpload' => $config]);
    $calls = [];

    return new QiniuUploadTokenService($generator ?? static function (array $context) use (&$calls): string {
        $calls[] = $context;

        return 'smoke-token-' . count($calls);
    });
};

$service = $serviceFactory($baseConfig);

$result = $service->createToken('violation');
$assertTrue($result['success'], 'violation bucket should generate token.');
$assertSame('smoke-token-1', $result['uptoken'], 'violation token should come from token generator.');
$assertSame('default-bucket', $result['data']['bucket'], 'violation should upload to default bucket.');
$assertSame('https://default-cdn.example.test', $result['data']['domain'], 'violation should use default domain.');
$assertSame('violation-access-key-smoke', $calls[0]['accessKey'], 'violation should use merchant access key.');
$assertSame('violation-secret-key-smoke', $calls[0]['secretKey'], 'violation should use merchant secret key.');
$assertSame('default-bucket', $calls[0]['bucket'], 'violation token scope should use default bucket.');

$result = $service->createToken('not-record');
$assertTrue($result['success'], 'not-record bucket should generate token.');
$assertSame('not-record-bucket', $result['data']['bucket'], 'not-record should prefer merchant bucket.');
$assertSame('https://not-record-cdn.example.test', $result['data']['domain'], 'not-record should prefer merchant domain.');
$assertSame('not-record-access-key-smoke', $calls[1]['accessKey'], 'not-record should use merchant access key.');
$assertSame('not-record-secret-key-smoke', $calls[1]['secretKey'], 'not-record should use merchant secret key.');

$result = $service->createToken('');
$assertTrue($result['success'], 'empty bucket should use default bucket.');
$assertSame('default-bucket', $result['data']['bucket'], 'empty bucket should resolve default bucket.');
$assertSame(600, $result['data']['expires_in'], 'default bucket should keep configured TTL.');
$assertSame('default-access-key-smoke', $calls[2]['accessKey'], 'default bucket should use default access key.');

$result = $service->createToken('default');
$assertTrue($result['success'], 'default bucket alias should generate token.');
$assertSame('default-bucket', $result['data']['bucket'], 'default alias should resolve default bucket.');

$result = $service->createToken('assets');
$assertTrue($result['success'], 'allowedBuckets string mapping should generate token.');
$assertSame('assets-bucket', $result['data']['bucket'], 'allowedBuckets key should resolve mapped bucket.');
$assertSame('default-access-key-smoke', $calls[4]['accessKey'], 'allowedBuckets should use default credential.');

$result = $service->createToken('logs');
$assertTrue($result['success'], 'allowedBuckets array mapping should generate token.');
$assertSame('logs-bucket', $result['data']['bucket'], 'allowedBuckets array should resolve bucket.');
$assertSame('https://logs-cdn.example.test', $result['data']['domain'], 'allowedBuckets array should resolve domain.');

$result = $service->createToken('direct-bucket');
$assertTrue($result['success'], 'allowedBuckets list value should generate token.');
$assertSame('direct-bucket', $result['data']['bucket'], 'allowedBuckets list value should resolve itself.');

Yii::getLogger()->messages = [];
Yii::$app = new QiniuUploadTokenSmokeApp([]);
$missingConfigResult = (new QiniuUploadTokenService())->createToken('default');
$assertFalse($missingConfigResult['success'], 'missing config should fail.');
$assertSame(QiniuUploadTokenService::CODE_CONFIG_INVALID, $missingConfigResult['code'], 'missing config should return config error.');

$service = $serviceFactory($baseConfig);
$invalidBucketResult = $service->createToken('bad/bucket');
$assertFalse($invalidBucketResult['success'], 'invalid bucket format should fail.');
$assertSame(QiniuUploadTokenService::CODE_PARAM_INVALID, $invalidBucketResult['code'], 'invalid bucket format should return param error.');

$notAllowedResult = $service->createToken('unknown');
$assertFalse($notAllowedResult['success'], 'unknown bucket should fail.');
$assertSame(QiniuUploadTokenService::CODE_BUCKET_NOT_ALLOWED, $notAllowedResult['code'], 'unknown bucket should return not allowed error.');

$secretMissingConfig = $baseConfig;
$secretMissingConfig['merchants']['not-record']['secretKey'] = '';
$service = $serviceFactory($secretMissingConfig);
$secretMissingResult = $service->createToken('not-record');
$assertFalse($secretMissingResult['success'], 'missing merchant secret should fail.');
$assertSame(QiniuUploadTokenService::CODE_CONFIG_INVALID, $secretMissingResult['code'], 'missing merchant secret should return config error.');

$service = $serviceFactory($baseConfig, static function (array $context): string {
    throw new RuntimeException('raw generator failure with default-secret-key-smoke');
});
$failedGenerateResult = $service->createToken('default');
$assertFalse($failedGenerateResult['success'], 'token generator failure should fail.');
$assertSame(QiniuUploadTokenService::CODE_TOKEN_FAILED, $failedGenerateResult['code'], 'token generator failure should return token error.');

$sensitiveProbe = json_encode([
    $missingConfigResult,
    $invalidBucketResult,
    $notAllowedResult,
    $secretMissingResult,
    $failedGenerateResult,
    Yii::getLogger()->messages,
], JSON_UNESCAPED_SLASHES);

foreach ([
    'default-access-key-smoke',
    'default-secret-key-smoke',
    'violation-access-key-smoke',
    'violation-secret-key-smoke',
    'not-record-access-key-smoke',
    'not-record-secret-key-smoke',
    'merchants',
    'smoke-token-',
    'raw generator failure',
] as $sensitiveValue) {
    $assertNotContains($sensitiveValue, $sensitiveProbe, 'failure responses and logs must not leak sensitive data.');
}

echo 'Qiniu upload token smoke passed' . PHP_EOL;
