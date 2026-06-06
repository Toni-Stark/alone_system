<?php

use app\common\models\infosec\InfosecDns;
use app\common\services\infosec\InfosecDnsStatus;
use app\common\services\plugin\ChromePlugService;

defined('YII_DEBUG') or define('YII_DEBUG', false);
defined('YII_ENV') or define('YII_ENV', 'test');

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';
require $root . '/vendor/yiisoft/yii2/Yii.php';

Yii::setAlias('@app', $root);
Yii::$app = null;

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

$assertArrayHasKey = static function (string $key, array $array, string $message) use ($fail): void {
    if (!array_key_exists($key, $array)) {
        $fail($message . ' Missing key ' . var_export($key, true));
    }
};

$assertContains = static function (string $needle, string $haystack, string $message) use ($fail): void {
    if (strpos($haystack, $needle) === false) {
        $fail($message . ' Missing ' . var_export($needle, true) . ' in ' . var_export($haystack, true));
    }
};

$assertNotContains = static function (string $needle, string $haystack, string $message) use ($fail): void {
    if ($needle !== '' && strpos($haystack, $needle) !== false) {
        $fail($message . ' Unexpected ' . var_export($needle, true) . ' in ' . var_export($haystack, true));
    }
};

if (!class_exists('ChromePlugSmokeCache')) {
    class ChromePlugSmokeCache
    {
        public array $values = [];

        public function set($key, $value, $duration = 0): bool
        {
            $this->values[(string)$key] = [
                'value' => $value,
                'duration' => (int)$duration,
                'expires_at' => (int)$duration > 0 ? time() + (int)$duration : 0,
            ];

            return true;
        }

        public function get($key)
        {
            $key = (string)$key;
            if (!array_key_exists($key, $this->values)) {
                return false;
            }

            $expiresAt = (int)($this->values[$key]['expires_at'] ?? 0);
            if ($expiresAt > 0 && $expiresAt < time()) {
                unset($this->values[$key]);

                return false;
            }

            return $this->values[$key]['value'];
        }

        public function add($key, $value, $duration = 0): bool
        {
            $key = (string)$key;
            if (array_key_exists($key, $this->values)) {
                return false;
            }

            $this->values[$key] = [
                'value' => $value,
                'duration' => (int)$duration,
                'expires_at' => (int)$duration > 0 ? time() + (int)$duration : 0,
            ];

            return true;
        }
    }
}

if (!class_exists('ChromePlugSmokeApp')) {
    class ChromePlugSmokeApp
    {
        public ChromePlugSmokeCache $cache;

        public function __construct()
        {
            $this->cache = new ChromePlugSmokeCache();
        }

        public function has($id): bool
        {
            return (string)$id === 'cache';
        }
    }
}

if (!class_exists('ChromePlugSmokeInfosecDns')) {
    class ChromePlugSmokeInfosecDns extends InfosecDns
    {
        public function attributes()
        {
            return [
                'id',
                'merchant_id',
                'ip',
                'domain_list',
                'filter_status',
                'status',
                'note',
                'updated_time',
            ];
        }
    }
}

Yii::$app = new ChromePlugSmokeApp();

$model = new ChromePlugSmokeInfosecDns();
$model->id = 91;
$model->merchant_id = 22;
$model->ip = '203.0.113.7';
$model->domain_list = "https://www.example.com/index.html\ninvalid host";
$model->filter_status = InfosecDnsStatus::FILTER_PENDING;
$model->status = InfosecDnsStatus::STATUS_NORMAL;
$model->note = '';

$service = new ChromePlugService(static function (int $id) use ($model) {
    return $id === (int)$model->id ? $model : null;
});

$assertSame(300, ChromePlugService::TOKEN_TTL, 'Plugin token TTL must stay 300.');
$assertSame(300, ChromePlugService::SUBMIT_NONCE_TTL, 'Submit nonce TTL must stay 300.');
$assertSame(40, $service->pluginDataType(), 'Default plugin data_type must stay 40.');
$assertSame('FIND_IP_203.0.113.7', $service->pluginMsgForIp('203.0.113.7'), 'Plugin msg prefix must stay FIND_IP_.');

$msg = $service->pluginMsgForIp((string)$model->ip);
$token = $service->issuePluginToken($model, $msg);
$assertSame(64, strlen($token), 'Issued plugin token should be 64 hex chars.');
$assertSame(1, preg_match('/^[a-f0-9]{64}$/', $token), 'Issued plugin token should be lowercase hex.');

$tokenCacheKey = $service->pluginTokenCacheKey($token);
$assertContains('infosec_dns_plugin:token:', $tokenCacheKey, 'Token cache key prefix must stay unchanged.');
$tokenCacheItem = Yii::$app->cache->values[$tokenCacheKey] ?? [];
$tokenContext = $tokenCacheItem['value'] ?? [];
$assertSame(ChromePlugService::SCOPE, $tokenContext['scope'] ?? null, 'Token context should keep plugin scope.');
$assertSame(91, $tokenContext['id'] ?? null, 'Token context should keep task id.');
$assertSame(22, $tokenContext['merchant_id'] ?? null, 'Token context should keep merchant id.');
$assertSame(40, $tokenContext['data_type'] ?? null, 'Token context should keep data_type.');
$assertSame($msg, $tokenContext['msg'] ?? null, 'Token context should keep msg.');
$assertSame('203.0.113.7', $tokenContext['ip'] ?? null, 'Token context should keep task IP.');
$assertSame(300, $tokenCacheItem['duration'] ?? null, 'Token cache duration must stay 300.');
$assertTrue((int)($tokenContext['expires_at'] ?? 0) >= time() + 290, 'Token expires_at should be near 300 seconds.');
$assertTrue((int)($tokenContext['expires_at'] ?? 0) <= time() + 300, 'Token expires_at should not exceed TTL 300.');

$ticket = [
    'id' => '91',
    'data_type' => '40',
    'msg' => $msg,
    'token' => $token,
];
$normalizedTicket = $service->normalizePluginTicket($ticket);
$assertSame(91, $normalizedTicket['id'] ?? null, 'Ticket id should normalize to int.');
$assertSame(40, $normalizedTicket['data_type'] ?? null, 'Ticket data_type should normalize to int.');
$auth = $service->verifyPluginTicket($ticket);
$assertTrue($auth['success'] ?? false, 'Issued ticket should verify.');
$assertSame($model, $auth['model'] ?? null, 'Verified ticket should return the matched model.');

$badTicket = $ticket;
$badTicket['msg'] = 'FIND_IP_198.51.100.9';
$badAuth = $service->verifyPluginTicket($badTicket);
$assertFalse($badAuth['success'] ?? true, 'Mismatched ticket msg should fail.');
$assertSame('AUTH_FAILED', $badAuth['code'] ?? null, 'Mismatched ticket msg should return AUTH_FAILED.');

$payload = $service->pluginTaskPayload($model, $ticket);
$assertSame(91, $payload['task_id'] ?? null, 'Task payload should include task_id.');
$assertSame(40, $payload['data_type'] ?? null, 'Task payload should include data_type 40.');
$assertSame(22, $payload['merchant_id'] ?? null, 'Task payload should include merchant_id.');
$assertSame('www.example.com', $payload['domain'] ?? null, 'Task payload should parse first valid domain host.');
$assertSame('https://www.example.com/index.html', $payload['home_url'] ?? null, 'Task payload should keep first valid home_url.');
$assertSame($msg, $payload['msg'] ?? null, 'Task payload should keep ticket msg.');
$assertFalse($payload['domain_missing'] ?? true, 'Task payload should not mark valid domain as missing.');

$fallbackModel = new ChromePlugSmokeInfosecDns();
$fallbackModel->id = 92;
$fallbackModel->merchant_id = 22;
$fallbackModel->ip = '198.51.100.8';
$fallbackModel->domain_list = 'bad host';
$fallbackModel->filter_status = InfosecDnsStatus::FILTER_FAILED;
$fallbackModel->status = InfosecDnsStatus::STATUS_NORMAL;
$fallbackPayload = $service->pluginTaskPayload($fallbackModel, ['msg' => 'FIND_IP_198.51.100.8']);
$assertSame('', $fallbackPayload['domain'] ?? null, 'Invalid domain payload should use empty domain.');
$assertSame('http://198.51.100.8', $fallbackPayload['home_url'] ?? null, 'Invalid domain payload should fall back to IP URL.');
$assertTrue($fallbackPayload['domain_missing'] ?? false, 'Invalid domain payload should mark domain_missing.');

$assertFalse($service->registerPluginSubmitNonce((int)$model->id, 'short'), 'Too short submit nonce should be rejected.');
$assertTrue($service->registerPluginSubmitNonce((int)$model->id, 'nonce-20260605_01'), 'First submit nonce should be accepted.');
$assertFalse($service->registerPluginSubmitNonce((int)$model->id, 'nonce-20260605_01'), 'Repeated submit nonce should be rejected.');
$nonceKeys = array_filter(array_keys(Yii::$app->cache->values), static function (string $key): bool {
    return strpos($key, 'infosec_dns_plugin:submit_nonce:91:') === 0;
});
$assertSame(1, count($nonceKeys), 'Submit nonce cache key prefix must stay unchanged.');
$nonceCacheItem = Yii::$app->cache->values[array_values($nonceKeys)[0]] ?? [];
$assertSame(300, $nonceCacheItem['duration'] ?? null, 'Submit nonce TTL must stay 300.');

$handled = $service->pluginResultDecision($model, ['real_ip' => '203.0.113.7']);
$assertTrue($handled['success'] ?? false, 'Matching real IP should succeed.');
$assertSame(InfosecDnsStatus::FILTER_HANDLED, $handled['data']['filter_status'] ?? null, 'Matching IP should be handled.');
$assertSame(InfosecDnsStatus::STATUS_NORMAL, $handled['data']['status'] ?? null, 'Matching IP should remain normal.');
$assertSame(InfosecDnsStatus::PLUGIN_RESULT_HANDLED, $handled['data']['result'] ?? null, 'Matching IP should return handled result.');

$mismatch = $service->pluginResultDecision($model, ['real_ip' => '203.0.113.8']);
$assertTrue($mismatch['success'] ?? false, 'Mismatched real IP should succeed as a decision.');
$assertSame(InfosecDnsStatus::FILTER_FAILED, $mismatch['data']['filter_status'] ?? null, 'Mismatched IP should be failed.');
$assertSame(InfosecDnsStatus::STATUS_DISCARDED, $mismatch['data']['status'] ?? null, 'Mismatched IP should be discarded.');
$assertSame(InfosecDnsStatus::PLUGIN_RESULT_IP_MISMATCH, $mismatch['data']['result'] ?? null, 'Mismatched IP should return ip mismatch result.');

$network = $service->pluginResultDecision($model, ['network_error' => 'timeout token=secret-token']);
$assertTrue($network['success'] ?? false, 'Network error without real IP should succeed as a decision.');
$assertSame(InfosecDnsStatus::FILTER_FAILED, $network['data']['filter_status'] ?? null, 'Network error should be failed.');
$assertSame(InfosecDnsStatus::STATUS_NORMAL, $network['data']['status'] ?? null, 'Network error should remain normal.');
$assertSame(InfosecDnsStatus::PLUGIN_RESULT_NETWORK_ERROR, $network['data']['result'] ?? null, 'Network error should return network_error result.');

$invalidDecision = $service->pluginResultDecision($model, ['real_ip' => 'not-an-ip']);
$assertFalse($invalidDecision['success'] ?? true, 'Invalid real IP should fail validation.');
$assertSame('PARAM_INVALID', $invalidDecision['code'] ?? null, 'Invalid real IP should return PARAM_INVALID.');

$successJson = $service->success('ok', ['task_id' => 91]);
$failureJson = $service->failure('PARAM_INVALID', 'bad', ['field' => 'real_ip']);
foreach (['success', 'code', 'message', 'data'] as $key) {
    $assertArrayHasKey($key, $successJson, 'Success JSON structure should keep key ' . $key . '.');
    $assertArrayHasKey($key, $failureJson, 'Failure JSON structure should keep key ' . $key . '.');
}
$assertSame(true, $successJson['success'], 'Success JSON should mark success true.');
$assertSame('OK', $successJson['code'], 'Success JSON code should be OK.');
$assertSame(false, $failureJson['success'], 'Failure JSON should mark success false.');
$assertSame('PARAM_INVALID', $failureJson['code'], 'Failure JSON should keep provided code.');

$noteEntry = $service->pluginResultNoteEntry($model, [
    'page_url' => 'https://www.example.com/?token=secret-token',
    'remark' => 'operator secret=secret-value',
], $handled['data'], '2026-06-05 12:00:00');
$note = $service->appendPluginNote('', $noteEntry);
$assertContains('infosec-dns-plugin', $note, 'Plugin note should include source.');
$assertContains('handled', $note, 'Plugin note should include result.');
$assertContains('[FILTERED]', $note, 'Plugin note should filter sensitive text.');
$assertNotContains('secret-token', $note, 'Plugin note should not leak token value.');
$assertNotContains('secret-value', $note, 'Plugin note should not leak secret value.');

$event = $service->logPluginEvent('OK', [
    'merchant_id' => 22,
    'task_id' => 91,
    'token' => 'local-token-value',
    'result' => 'handled',
]);
$assertSame('OK', $event['code'] ?? null, 'Plugin event should keep event code.');
$assertSame('22', $event['context']['merchant_id'] ?? null, 'Plugin event context should keep merchant_id.');
$assertSame('91', $event['context']['task_id'] ?? null, 'Plugin event context should keep task_id.');
$assertSame('[FILTERED]', $event['context']['token'] ?? null, 'Plugin event context should filter token.');
$assertSame('handled', $event['context']['result'] ?? null, 'Plugin event context should keep result.');

echo "ChromePlugService smoke passed.\n";
