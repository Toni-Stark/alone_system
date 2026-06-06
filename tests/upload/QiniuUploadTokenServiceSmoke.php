<?php

use app\common\services\upload\QiniuUploadTokenService;

defined('YII_DEBUG') or define('YII_DEBUG', false);
defined('YII_ENV') or define('YII_ENV', 'test');

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';
require $root . '/vendor/yiisoft/yii2/Yii.php';

Yii::setAlias('@app', $root);

if (!class_exists('Qiniu\Auth')) {
    eval('namespace Qiniu; class Auth { public function __construct($ak, $sk) {} public function uploadToken($bucket, $key = null, $expires = 3600) { return "stub-token:" . $bucket . ":" . (string)$expires; } }');
}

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

Yii::$app = new QiniuUploadTokenSmokeApp([
    'qiniuUpload' => [
        'defaultMerchantId' => 1001,
        'violationMerchantId' => 99,
        'expires' => 600,
        'configs' => [
            1001 => [
                'ak' => 'default-access-key-smoke',
                'sk' => 'default-secret-key-smoke',
                'bucket' => [
                    'default' => 'default-bucket',
                ],
            ],
            99 => [
                'ak' => 'violation-access-key-smoke',
                'sk' => 'violation-secret-key-smoke',
                'bucket' => [
                    'default' => 'violation-default-bucket',
                    'not-record' => 'not-record-bucket',
                ],
            ],
        ],
    ],
]);

$service = new QiniuUploadTokenService();

$result = $service->createToken('default');
$assertTrue($result['success'], 'default bucket should generate token.');
$assertSame('default-bucket', $result['data']['bucket'], 'default bucket should use default merchant bucket.');
$assertSame(600, $result['data']['expires_in'], 'default bucket should keep configured expires.');
$assertTrue($result['uptoken'] !== '', 'default bucket should return uptoken.');

$result = $service->createToken('');
$assertTrue($result['success'], 'empty bucket should use default bucket.');
$assertSame('default-bucket', $result['data']['bucket'], 'empty bucket should resolve default bucket.');

$result = $service->createToken('violation');
$assertTrue($result['success'], 'violation bucket should generate token.');
$assertSame('violation-default-bucket', $result['data']['bucket'], 'violation should use merchant 99 default bucket.');

$result = $service->createToken('not-record');
$assertTrue($result['success'], 'not-record bucket should generate token.');
$assertSame('not-record-bucket', $result['data']['bucket'], 'not-record should use merchant 99 not-record bucket.');

$missingBucketResult = $service->createToken('unknown');
$assertFalse($missingBucketResult['success'], 'unknown bucket should fail.');
$assertSame(QiniuUploadTokenService::CODE_CONFIG_INVALID, $missingBucketResult['code'], 'unknown bucket should return config error.');
$assertSame('', $missingBucketResult['uptoken'], 'failure should not include uptoken.');

Yii::$app = new QiniuUploadTokenSmokeApp(['qiniuUpload' => []]);
$missingConfigResult = (new QiniuUploadTokenService())->createToken('default');
$assertFalse($missingConfigResult['success'], 'missing config should fail.');
$assertSame(QiniuUploadTokenService::CODE_CONFIG_INVALID, $missingConfigResult['code'], 'missing config should return config error.');

$paramInvalidResult = (new QiniuUploadTokenService())->createToken(['bad']);
$assertFalse($paramInvalidResult['success'], 'non scalar bucket should fail.');
$assertSame(QiniuUploadTokenService::CODE_PARAM_INVALID, $paramInvalidResult['code'], 'non scalar bucket should return param error.');

echo 'Qiniu upload token smoke passed' . PHP_EOL;
