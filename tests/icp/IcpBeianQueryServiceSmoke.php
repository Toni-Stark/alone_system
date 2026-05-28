<?php

use app\common\services\icp\IcpBeianQueryService;
use app\common\services\icp\WccOpenApiClient;

defined('YII_DEBUG') or define('YII_DEBUG', false);
defined('YII_ENV') or define('YII_ENV', 'test');

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';
require $root . '/vendor/yiisoft/yii2/Yii.php';
require $root . '/common/services/icp/WccOpenApiClient.php';
require $root . '/common/services/icp/IcpBeianQueryService.php';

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

$assertHasKey = static function (array $array, string $key, string $message) use ($fail): void {
    if (!array_key_exists($key, $array)) {
        $fail($message . ' Missing key ' . $key . '.');
    }
};

$assertResponseStructure = static function (array $response, string $message) use ($assertHasKey, $assertTrue): void {
    foreach (['success', 'code', 'message', 'data'] as $key) {
        $assertHasKey($response, $key, $message);
    }
    $assertTrue(is_array($response['data']), $message . ' data must be an array.');
    $assertHasKey($response['data'], 'items', $message);
    $assertTrue(is_array($response['data']['items']), $message . ' data.items must be an array.');
};

$assertItemStructure = static function (array $item, string $message) use ($assertHasKey): void {
    foreach (['input', 'domain', 'beianNo', 'error'] as $key) {
        $assertHasKey($item, $key, $message);
    }
};

class IcpBeianQuerySmokeClient extends WccOpenApiClient
{
    public bool $available = true;
    public int $availabilityChecks = 0;
    public array $queries = [];
    public array $responses = [];

    public function availability(): array
    {
        $this->availabilityChecks++;
        if (!$this->available) {
            return [
                'success' => false,
                'code' => 'CONFIG_MISSING',
                'message' => 'WCC OpenAPI 配置缺失。',
                'data' => [],
            ];
        }

        return [
            'success' => true,
            'code' => 'OK',
            'message' => 'OK',
            'data' => [],
        ];
    }

    public function queryBeianStatus(string $domain): array
    {
        $this->queries[] = $domain;
        if ($domain === 'explode.test') {
            throw new RuntimeException('network down');
        }

        return $this->responses[$domain] ?? [
            'success' => false,
            'code' => 'BEIAN_NO_NOT_FOUND',
            'message' => '未查询到备案号。',
            'data' => [
                'beianNo' => '',
            ],
        ];
    }
}

$emptyClient = new IcpBeianQuerySmokeClient();
$service = new IcpBeianQueryService([
    'client' => $emptyClient,
]);

$empty = $service->query(" \n\t\n");
$assertResponseStructure($empty, 'Empty input response structure mismatch.');
$assertFalse($empty['success'], 'Empty input should fail.');
$assertSame('EMPTY_DOMAIN', $empty['code'], 'Empty input error code mismatch.');
$assertSame([], $empty['data']['items'], 'Empty input should not return items.');
$assertSame(0, count($emptyClient->queries), 'Empty lines must not be submitted to WCC/OpenAPI.');

$missingClient = new IcpBeianQuerySmokeClient();
$missingClient->available = false;
$missingConfig = (new IcpBeianQueryService([
    'client' => $missingClient,
]))->query('example.com');
$assertResponseStructure($missingConfig, 'Missing config response structure mismatch.');
$assertFalse($missingConfig['success'], 'Missing config should fail.');
$assertSame('CONFIG_MISSING', $missingConfig['code'], 'CONFIG_MISSING code mismatch.');
$assertSame(1, $missingClient->availabilityChecks, 'Availability should be checked once.');
$assertSame([], $missingClient->queries, 'Missing config must short-circuit before querying.');

$client = new IcpBeianQuerySmokeClient();
$client->responses = [
    'example.com' => [
        'success' => true,
        'code' => 'OK',
        'message' => 'OK',
        'data' => [
            'beianNo' => '京ICP备00000000号-1',
        ],
    ],
    '192.0.2.8' => [
        'success' => true,
        'code' => 'OK',
        'message' => 'OK',
        'data' => [
            'beianNo' => 'IP-ICP-8',
        ],
    ],
    'x.y.gov.cn' => [
        'success' => true,
        'code' => 'OK',
        'message' => 'OK',
        'data' => [
            'beianNo' => '政务备案号',
        ],
    ],
];

$result = (new IcpBeianQueryService([
    'client' => $client,
]))->query([
    " https://www.example.com:8443/path?q=1 \n",
    '',
    '192.0.2.8',
    'x.y.gov.cn/path',
    'missing.example.net',
    'explode.test',
]);

$assertTrue($result['success'], 'Mixed batch should complete.');
$assertSame('OK', $result['code'], 'Mixed batch code mismatch.');
$assertResponseStructure($result, 'Mixed batch response structure mismatch.');
$items = $result['data']['items'] ?? null;
$assertSame(5, count($items), 'Cleaned non-empty item count mismatch.');
foreach ($items as $index => $item) {
    $assertItemStructure($item, 'Mixed batch item #' . $index . ' structure mismatch.');
}
$assertSame(
    ['example.com', '192.0.2.8', 'x.y.gov.cn', 'example.net', 'explode.test'],
    $client->queries,
    'Submitted domains must be normalized, non-empty, and ordered.'
);

$assertSame('https://www.example.com:8443/path?q=1', $items[0]['input'], 'First input should preserve cleaned original line.');
$assertSame('example.com', $items[0]['domain'], 'Common domain should normalize to root domain.');
$assertSame('京ICP备00000000号-1', $items[0]['beianNo'], 'Successful beian number mismatch.');
$assertSame('', $items[0]['error'], 'Successful item should not have error.');

$assertSame('192.0.2.8', $items[1]['domain'], 'IP input should keep original IP value.');
$assertSame('x.y.gov.cn', $items[2]['domain'], '.gov.cn subdomain should be preserved.');
$assertSame('example.net', $items[3]['domain'], 'Ordinary subdomain should normalize to root domain.');
$assertSame('未查询到备案号。', $items[3]['error'], 'Per-item failure should be recorded.');
$assertSame('查询失败。', $items[4]['error'], 'Per-item exception should not interrupt the batch.');

$limited = (new IcpBeianQueryService([
    'client' => $client,
    'maxDomains' => 2,
]))->query(['a.test', 'b.test', 'c.test']);
$assertFalse($limited['success'], 'Over limit input should fail.');
$assertSame('REQUEST_INVALID', $limited['code'], 'Over limit code mismatch.');

echo "ICP beian query service smoke check passed.\n";
