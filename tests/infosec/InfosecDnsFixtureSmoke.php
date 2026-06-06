<?php

use app\commands\InfosecDnsFixtureController;
use app\common\services\infosec\fixture\InfosecDnsFixtureDatasetService;
use app\common\services\infosec\fixture\InfosecDnsFixtureHttpClient;
use app\common\services\infosec\fixture\InfosecDnsFixtureReportService;
use app\common\services\infosec\InfosecDnsApiAuthService;
use app\common\services\infosec\InfosecDnsStatus;
use yii\base\Module;
use yii\console\Application;

defined('YII_DEBUG') or define('YII_DEBUG', false);
defined('YII_ENV') or define('YII_ENV', 'test');

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';
require $root . '/vendor/yiisoft/yii2/Yii.php';

Yii::setAlias('@app', $root);
Yii::$app = null;

require $root . '/common/services/infosec/InfosecDnsApiAuthService.php';
require $root . '/common/services/infosec/InfosecDnsStatus.php';
require $root . '/common/services/infosec/fixture/InfosecDnsFixtureDatasetService.php';
require $root . '/common/services/infosec/fixture/InfosecDnsFixtureHttpClient.php';
require $root . '/common/services/infosec/fixture/InfosecDnsFixtureReportService.php';
require $root . '/commands/InfosecDnsFixtureController.php';

$fail = static function (string $message): void {
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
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

$assertSame = static function ($expected, $actual, string $message) use ($fail): void {
    if ($expected !== $actual) {
        $fail($message . ' Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
};

$assertGreaterThan = static function (int $min, int $actual, string $message) use ($fail): void {
    if ($actual <= $min) {
        $fail($message . ' Expected greater than ' . $min . ', got ' . $actual);
    }
};

$assertContains = static function ($needle, array $haystack, string $message) use ($fail): void {
    if (!in_array($needle, $haystack, true)) {
        $fail($message . ' Missing ' . var_export($needle, true) . ' in ' . var_export($haystack, true));
    }
};

$assertNotArrayHasKey = static function (string $key, array $array, string $message) use ($fail): void {
    if (array_key_exists($key, $array)) {
        $fail($message . ' Unexpected key ' . var_export($key, true));
    }
};

$assertArrayHasKey = static function (string $key, array $array, string $message) use ($fail): void {
    if (!array_key_exists($key, $array)) {
        $fail($message . ' Missing key ' . var_export($key, true));
    }
};

if (!class_exists('InfosecDnsFixtureSmokeIspMerchant')) {
    class InfosecDnsFixtureSmokeIspMerchant
    {
        public static array $clients = [];

        private array $client;

        public function __construct(array $client)
        {
            $this->client = $client;
        }

        public static function findByAppKey(string $appKey): InfosecDnsFixtureSmokeIspMerchantQuery
        {
            return new InfosecDnsFixtureSmokeIspMerchantQuery($appKey);
        }

        public function toAuthClient(): array
        {
            return [
                'merchant_id' => (int)($this->client['merchant_id'] ?? 0),
                'secret' => (string)($this->client['secret'] ?? ''),
                'status' => !empty($this->client['status']),
                'allow_fixture_state_fields' => !empty($this->client['allow_fixture_state_fields']),
                'source' => 'isp_merchant',
            ];
        }
    }
}

if (!class_exists('InfosecDnsFixtureSmokeIspMerchantQuery')) {
    class InfosecDnsFixtureSmokeIspMerchantQuery
    {
        private string $appKey;

        public function __construct(string $appKey)
        {
            $this->appKey = $appKey;
        }

        public function one(): ?InfosecDnsFixtureSmokeIspMerchant
        {
            $client = InfosecDnsFixtureSmokeIspMerchant::$clients[$this->appKey] ?? null;

            return is_array($client) ? new InfosecDnsFixtureSmokeIspMerchant($client) : null;
        }
    }
}

if (!class_exists('app\common\models\isp\IspMerchant', false)) {
    class_alias('InfosecDnsFixtureSmokeIspMerchant', 'app\common\models\isp\IspMerchant');
}

$controllerMethod = static function (InfosecDnsFixtureController $controller, string $method, array $arguments = []) {
    $reflection = new ReflectionClass($controller);
    $reflectedMethod = $reflection->getMethod($method);
    $reflectedMethod->setAccessible(true);

    return $reflectedMethod->invokeArgs($controller, $arguments);
};

$setControllerDataset = static function (InfosecDnsFixtureController $controller, InfosecDnsFixtureDatasetService $dataset): void {
    $reflection = new ReflectionClass($controller);
    $property = $reflection->getProperty('datasetService');
    $property->setAccessible(true);
    $property->setValue($controller, $dataset);
};

$setConsoleApp = static function (array $params = []) use ($root): void {
    Yii::$app = new Application([
        'id' => 'fixture-smoke',
        'basePath' => $root,
        'params' => $params,
    ]);
};

$fixtureController = static function (): InfosecDnsFixtureController {
    return new InfosecDnsFixtureController('infosec-dns-fixture', new Module('fixture-smoke'));
};

$service = new InfosecDnsFixtureDatasetService();
$samples = $service->getSamples();
$groups = $service->groupByMerchant();
$payloads = $service->payloads();
$payloadsByMerchant = $service->payloadsByMerchant();
$summary = $service->coverageSummary();

$assertSame(8, count($samples), 'Base fixture sample count should stay deterministic.');
$assertSame(2, count($groups), 'Base fixture should cover two merchants.');
$assertSame(2, $summary['merchant_count'], 'Matrix summary should report two merchants.');
$assertTrue($summary['third_id_unique_by_merchant'], 'third_id must be unique within each merchant.');

foreach ($groups as $merchantId => $merchantSamples) {
    $seen = [];
    foreach ($merchantSamples as $sample) {
        $thirdId = (int)$sample['third_id'];
        if (isset($seen[$thirdId])) {
            $fail('Duplicate third_id ' . $thirdId . ' for merchant ' . $merchantId);
        }
        $seen[$thirdId] = true;
    }
}

$assertContains(25000001, array_column($groups[25001], 'third_id'), 'Merchant A should use fixed third_id interval.');
$assertContains(25010001, array_column($groups[25002], 'third_id'), 'Merchant B should use fixed third_id interval.');
$assertContains(InfosecDnsStatus::IP_TYPE_UNKNOWN, $summary['ip_type'], 'Matrix should cover unknown IP type.');
$assertContains(InfosecDnsStatus::IP_TYPE_V4, $summary['ip_type'], 'Matrix should cover IPv4.');
$assertContains(InfosecDnsStatus::IP_TYPE_V6, $summary['ip_type'], 'Matrix should cover IPv6.');
$assertContains(InfosecDnsStatus::EXPORT_NO, $summary['export_status'], 'Matrix should cover not exported status.');
$assertContains(InfosecDnsStatus::EXPORT_YES, $summary['export_status'], 'Matrix should cover exported status.');
$assertContains(InfosecDnsStatus::STATUS_NORMAL, $summary['business_status'], 'Matrix should cover normal business status.');
$assertContains(InfosecDnsStatus::STATUS_DISCARDED, $summary['business_status'], 'Matrix should cover discarded business status.');
$assertContains(InfosecDnsStatus::STATUS_DELETED, $summary['business_status'], 'Matrix should cover deleted business status.');
$assertContains(InfosecDnsStatus::FILTER_PENDING, $summary['filter_status'], 'Matrix should cover pending filter status.');
$assertContains(InfosecDnsStatus::FILTER_ROBOT_PENDING, $summary['filter_status'], 'Matrix should cover robot pending filter status.');
$assertContains(InfosecDnsStatus::FILTER_FAILED, $summary['filter_status'], 'Matrix should cover failed filter status.');
$assertContains(InfosecDnsStatus::FILTER_HANDLED, $summary['filter_status'], 'Matrix should cover handled filter status.');

$assertTrue($summary['batch']['has_empty'], 'Matrix should include empty batch.');
$assertGreaterThan(1, count($summary['batch']['values']), 'Matrix should include multiple normal batches.');
$assertGreaterThan(0, $summary['ports']['empty'], 'Matrix should include empty ports.');
$assertGreaterThan(0, $summary['ports']['single'], 'Matrix should include single port.');
$assertGreaterThan(0, $summary['ports']['multiple'], 'Matrix should include multiple ports.');
$assertGreaterThan(0, $summary['domains']['none'], 'Matrix should include no-domain sample.');
$assertGreaterThan(0, $summary['domains']['single'], 'Matrix should include single-domain sample.');
$assertGreaterThan(0, $summary['domains']['multiple'], 'Matrix should include multi-domain sample.');
$assertGreaterThan(0, $summary['domains']['without_protocol'], 'Matrix should include domain without protocol.');
$assertGreaterThan(0, $summary['domains']['http'], 'Matrix should include http URL.');
$assertGreaterThan(0, $summary['domains']['https'], 'Matrix should include https URL.');
$assertGreaterThan(0, $summary['domains']['unsafe_protocol'], 'Matrix should include unsafe protocol URL.');
$assertGreaterThan(0, $summary['domains']['invalid_url'], 'Matrix should include invalid URL.');

$assertGreaterThan(0, $summary['date_window']['inside'], 'Matrix should include default date window samples.');
$assertGreaterThan(0, $summary['date_window']['outside'], 'Matrix should include outside default date window samples.');
$assertGreaterThan(0, $summary['date_window']['null_check_date'], 'Matrix should include null check_date sample.');

foreach ($payloads as $payload) {
    $assertNotArrayHasKey('purpose', $payload, 'Payload must drop purpose.');
    $assertNotArrayHasKey('merchant_id', $payload, 'Payload must not carry merchant_id from fixture metadata.');
}

foreach ($payloadsByMerchant as $merchantId => $merchantPayloads) {
    $assertSame(count($groups[$merchantId]), count($merchantPayloads), 'Payload grouping should keep merchant sample counts.');
}

$controllerConfig = [
    'baseUrl' => 'https://icp-fixture.example.test',
    'receivePath' => InfosecDnsFixtureHttpClient::DEFAULT_RECEIVE_PATH,
    'batchLimit' => 4,
    'clients' => [
        ['merchant_id' => 25001, 'app_key' => 'merchant-a-key', 'secret' => 'merchant-a-secret'],
        ['merchant_id' => 25002, 'app_key' => 'merchant-b-key', 'secret' => 'merchant-b-secret'],
    ],
];

$setConsoleApp([
    'infosecApi' => [
        'receiveBatchLimit' => 2,
    ],
]);
$controller = $fixtureController();
$effectiveBatchLimit = $controllerMethod($controller, 'effectiveBatchLimit', [$controllerConfig]);
$assertSame(2, $effectiveBatchLimit, 'Command batchLimit must not exceed infosecApi receiveBatchLimit.');

$syntheticSamples = [];
for ($i = 0; $i < 5; $i++) {
    $syntheticSamples[] = array_merge($samples[0], [
        'merchant_id' => 25001,
        'third_id' => 25000001 + $i,
        'batch_no' => 'V25-LC-BATCH-LIMIT',
        'dns_index' => 'V25-LC-LIMIT-' . ($i + 1),
    ]);
}
$syntheticDataset = new class($syntheticSamples) extends InfosecDnsFixtureDatasetService {
    private array $samples;

    public function __construct(array $samples)
    {
        $this->samples = $samples;
    }

    public function getSamples(string $profile = self::PROFILE_BASE): array
    {
        return $this->samples;
    }
};
$setControllerDataset($controller, $syntheticDataset);
$limitedConfig = array_merge($controllerConfig, ['batchLimit' => $effectiveBatchLimit]);
$limitedBatches = $controllerMethod($controller, 'allBatches', [InfosecDnsFixtureDatasetService::PROFILE_BASE, $limitedConfig]);
$assertSame(3, count($limitedBatches), 'Command should split five same-batch samples into three chunks at receiveBatchLimit=2.');
foreach ($limitedBatches as $batch) {
    if (count($batch['payloads']) > $effectiveBatchLimit) {
        $fail('Command batch payload count exceeded receiveBatchLimit: ' . count($batch['payloads']));
    }
    if (count($batch['payloads']) > (int)$controllerConfig['batchLimit']) {
        $fail('Command batch payload count exceeded fixture batchLimit: ' . count($batch['payloads']));
    }
}

$setConsoleApp([
    'infosecApi' => [
        'receiveBatchLimit' => 10,
    ],
]);
$fixtureLimitController = $fixtureController();
$fixtureConfigLimit = $controllerMethod($fixtureLimitController, 'effectiveBatchLimit', [$controllerConfig]);
$assertSame(4, $fixtureConfigLimit, 'Command batchLimit should use fixture config when receiveBatchLimit is higher.');

$duplicateController = $fixtureController();
$duplicateBatches = $controllerMethod($duplicateController, 'duplicateBatches', [
    InfosecDnsFixtureDatasetService::PROFILE_BASE,
    array_merge($controllerConfig, ['batchLimit' => 10]),
]);
$datasetThirdIds = array_map('intval', array_column($samples, 'third_id'));
$duplicateThirdIds = [];
foreach ($duplicateBatches as $batch) {
    foreach ($batch['payloads'] as $payload) {
        $duplicateThirdIds[] = (int)$payload['third_id'];
        $assertContains((int)$payload['third_id'], $datasetThirdIds, 'Duplicate fixture sample must belong to fixed dataset.');
    }
}
sort($duplicateThirdIds);
$assertSame([25000001, 25010001], $duplicateThirdIds, 'Duplicate command should replay only fixed third_id samples.');
Yii::$app = null;

$httpClient = new InfosecDnsFixtureHttpClient();
$fixtureConfig = [
    'baseUrl' => 'https://icp-fixture.example.test',
    'receivePath' => InfosecDnsFixtureHttpClient::DEFAULT_RECEIVE_PATH,
    'timeout' => 3,
];
$fixtureClient = [
    'app_key' => 'fixture-app-key',
    'secret' => 'fixture-app-secret',
];
$signedRequest = $httpClient->buildSignedRequest(
    [$payloads[0]],
    $fixtureConfig,
    $fixtureClient,
    '1760000000',
    'nonce-for-base-string-check'
);

$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['REQUEST_URI'] = InfosecDnsFixtureHttpClient::DEFAULT_RECEIVE_PATH . '?ignored=1';
$authBaseString = (new InfosecDnsApiAuthService())->baseString(
    null,
    '1760000000',
    'nonce-for-base-string-check',
    $signedRequest['raw_body']
);
$assertSame($authBaseString, $signedRequest['base_string'], 'Fixture HTTP signature base string should match auth service semantics.');
$assertSame(
    hash_hmac('sha256', $signedRequest['base_string'], $fixtureClient['secret']),
    $signedRequest['headers']['X-Sign'],
    'Fixture HTTP signature should use HMAC-SHA256.'
);
$assertArrayHasKey('X-App-Key', $signedRequest['headers'], 'Signed request should include app key header.');
$assertArrayHasKey('X-Timestamp', $signedRequest['headers'], 'Signed request should include timestamp header.');
$assertArrayHasKey('X-Nonce', $signedRequest['headers'], 'Signed request should include nonce header.');
$assertArrayHasKey('X-Sign', $signedRequest['headers'], 'Signed request should include signature header.');

InfosecDnsFixtureSmokeIspMerchant::$clients = [
    'fixture-app-key' => [
        'merchant_id' => 25001,
        'secret' => 'fixture-app-secret',
        'status' => true,
        'allow_fixture_state_fields' => true,
    ],
];
$authTimestamp = (string)time();
$authNonce = 'nonce-auth-smoke-1';
$authRequest = $httpClient->buildSignedRequest(
    [
        [
            'merchant_id' => 99999,
            'third_id' => 25000001,
            'domain_list' => 'fixture-auth.example.com',
        ],
    ],
    $fixtureConfig,
    $fixtureClient,
    $authTimestamp,
    $authNonce
);
$_SERVER['REQUEST_METHOD'] = $authRequest['method'];
$_SERVER['REQUEST_URI'] = $authRequest['path'];
$_SERVER['HTTP_X_APP_KEY'] = $authRequest['headers']['X-App-Key'];
$_SERVER['HTTP_X_TIMESTAMP'] = $authRequest['headers']['X-Timestamp'];
$_SERVER['HTTP_X_NONCE'] = $authRequest['headers']['X-Nonce'];
$_SERVER['HTTP_X_SIGN'] = $authRequest['headers']['X-Sign'];
$_POST = ['merchant_id' => 99999];
$authResult = (new InfosecDnsApiAuthService())->authenticate(null, $authRequest['raw_body']);
$assertTrue($authResult['success'], 'Auth service should accept mocked isp_merchant credentials.');
$assertSame(25001, $authResult['merchant_id'], 'Auth service must trust isp_merchant merchant_id instead of request body merchant_id.');
$assertTrue($authResult['allow_fixture_state_fields'], 'Auth service should expose fixture capability from isp_merchant.');
$_POST = [];

$nonceA = $httpClient->buildSignedRequest([$payloads[0]], $fixtureConfig, $fixtureClient)['nonce'];
$nonceB = $httpClient->buildSignedRequest([$payloads[0]], $fixtureConfig, $fixtureClient)['nonce'];
if ($nonceA === $nonceB) {
    $fail('Fixture HTTP client must generate a fresh nonce per request.');
}

$legacyRequest = $httpClient->buildSignedRequest(
    [$payloads[0]],
    [
        'baseUrl' => 'https://icp-fixture.example.test',
        'receivePath' => InfosecDnsFixtureHttpClient::LEGACY_RECEIVE_PATH,
    ],
    $fixtureClient
);
$assertSame(InfosecDnsFixtureHttpClient::LEGACY_RECEIVE_PATH, $legacyRequest['path'], 'Fixture HTTP client should support legacy receive path.');

$reportService = new InfosecDnsFixtureReportService();
$report = $reportService->summarize([
    [
        'merchant_id' => 25001,
        'path' => InfosecDnsFixtureHttpClient::DEFAULT_RECEIVE_PATH,
        'payloads' => [$payloadsByMerchant[25001][0], $payloadsByMerchant[25001][1]],
        'result' => [
            'success' => true,
            'code' => 'OK',
            'message' => '批量接收成功。',
            'response' => [
                'success' => true,
                'code' => 'OK',
                'data' => [
                    'items' => [
                        [
                            'success' => true,
                            'code' => 'OK',
                            'message' => '接收成功。',
                            'data' => ['index' => 0, 'id' => 101, 'third_id' => 25000001],
                        ],
                        [
                            'success' => true,
                            'code' => 'DUPLICATE',
                            'message' => '当前记录已经入库，无需再次入库。',
                            'data' => ['index' => 1, 'id' => 102, 'third_id' => 25000002],
                        ],
                    ],
                ],
            ],
        ],
    ],
    [
        'merchant_id' => 25002,
        'path' => InfosecDnsFixtureHttpClient::LEGACY_RECEIVE_PATH,
        'payloads' => [$payloadsByMerchant[25002][0], $payloadsByMerchant[25002][1]],
        'result' => [
            'success' => true,
            'code' => 'PARTIAL_FAILED',
            'message' => '部分接收失败。',
            'response' => [
                'success' => true,
                'code' => 'PARTIAL_FAILED',
                'data' => [
                    'items' => [
                        [
                            'success' => false,
                            'code' => 'PARAM_INVALID',
                            'message' => 'ip 和 domain_list 不能同时为空。',
                            'data' => ['index' => 0, 'third_id' => 25010001],
                        ],
                        [
                            'success' => true,
                            'code' => 'OK',
                            'message' => '接收成功。',
                            'data' => ['index' => 1, 'id' => 201, 'third_id' => 25010002],
                        ],
                    ],
                ],
            ],
        ],
    ],
    [
        'merchant_id' => 25001,
        'path' => InfosecDnsFixtureHttpClient::DEFAULT_RECEIVE_PATH,
        'payloads' => [$payloadsByMerchant[25001][2]],
        'result' => [
            'success' => false,
            'code' => 'JSON_INVALID',
            'message' => 'Response is not valid JSON.',
            'request' => [
                'path' => InfosecDnsFixtureHttpClient::DEFAULT_RECEIVE_PATH,
                'app_key' => 'fixture-app-key',
                'nonce' => 'safe-to-report-nonce',
            ],
        ],
    ],
], $summary);

$assertSame(3, $report['batch_count'], 'Report should count request batches.');
$assertSame(5, $report['sent_count'], 'Report should count sent payloads.');
$assertSame(3, $report['merchant_counts'][25001], 'Report should aggregate merchant impact count.');
$assertSame(2, $report['merchant_counts'][25002], 'Report should aggregate second merchant impact count.');
$assertSame(2, $report['ok_count'], 'Report should aggregate OK items.');
$assertSame(1, $report['duplicate_count'], 'Report should aggregate DUPLICATE items.');
$assertSame(2, $report['failed_count'], 'Report should aggregate item and HTTP/JSON failures.');
$assertContains(101, $report['ids'], 'Report should collect OK returned IDs.');
$assertContains(102, $report['ids'], 'Report should collect duplicate returned IDs.');
$assertContains(201, $report['ids'], 'Report should collect later returned IDs.');
$assertSame('PARAM_INVALID', $report['failures'][0]['code'], 'Report should keep failure code.');
$assertSame(0, $report['failures'][0]['index'], 'Report should keep failure index.');
$assertSame(25010001, $report['failures'][0]['third_id'], 'Report should keep failure third_id.');
$assertSame('JSON_INVALID', $report['failures'][1]['code'], 'Report should classify JSON failures.');
$assertSame($summary['sample_count'], $report['coverage']['sample_count'], 'Report should include coverage matrix summary.');
$assertFalse($report['all_success_or_duplicate'], 'Report should flag non-OK failure summary.');

echo 'InfosecDnsFixture smoke passed. merchants=' . $summary['merchant_count']
    . ' samples=' . $summary['sample_count']
    . ' matrix=' . json_encode([
        'ip_type' => $summary['ip_type'],
        'batch_empty' => $summary['batch']['has_empty'],
        'ports' => $summary['ports'],
        'domains' => $summary['domains'],
        'date_window' => $summary['date_window'],
        'third_id_unique_by_merchant' => $summary['third_id_unique_by_merchant'],
    ], JSON_UNESCAPED_UNICODE)
    . PHP_EOL;
