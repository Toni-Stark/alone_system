<?php

use app\common\models\infosec\InfosecDns;
use app\common\services\applog\AppLogService;
use app\common\services\infosec\InfosecDnsApiAuthService;
use app\common\services\infosec\InfosecDnsAuditHelperService;
use app\common\services\infosec\InfosecDnsPayloadService;
use app\common\services\infosec\InfosecDnsReceiveService;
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

$assertArrayHasKey = static function (string $key, array $array, string $message) use ($fail): void {
    if (!array_key_exists($key, $array)) {
        $fail($message . ' Missing key ' . var_export($key, true));
    }
};

$assertArrayNotHasKey = static function (string $key, array $array, string $message) use ($fail): void {
    if (array_key_exists($key, $array)) {
        $fail($message . ' Unexpected key ' . var_export($key, true));
    }
};

if (!class_exists('InfosecDnsSmokeCache')) {
    class InfosecDnsSmokeCache
    {
        private array $values = [];

        public function set($key, $value, $duration = 0): bool
        {
            $this->values[(string)$key] = [
                'value' => $value,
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
                'expires_at' => (int)$duration > 0 ? time() + (int)$duration : 0,
            ];

            return true;
        }
    }
}

if (!class_exists('InfosecDnsSmokeApp')) {
    class InfosecDnsSmokeApp
    {
        public array $params = [];
        public InfosecDnsSmokeCache $cache;

        public function __construct(array $params)
        {
            $this->params = $params;
            $this->cache = new InfosecDnsSmokeCache();
        }

        public function has($id): bool
        {
            return (string)$id === 'cache';
        }
    }
}

$payloadService = new InfosecDnsPayloadService();
$normalized = $payloadService->normalize([
    'data' => [
        'id' => '10001',
        'dnsDocNo' => 'DNS-2026-001',
        'ipAddress' => '203.0.113.7',
        'port' => ['80', '443'],
        'domain_list' => ['example.com', 'www.example.com'],
        'isCdn' => 'yes',
        'secret' => 'local-secret-not-for-output',
        'Cookie' => 'local-cookie-not-for-output',
    ],
], 88);

$assertTrue($normalized['success'], 'Payload normalization should accept data wrapper.');
$assertFalse($normalized['is_batch'], 'Single object payload should not be marked as batch.');
$item = $normalized['items'][0];
$assertTrue($item['success'], 'Payload item should normalize successfully.');
$assertSame(10001, $item['third_id'], 'id alias should normalize to third_id.');
$assertSame(10001, $item['data']['third_id'], 'Normalized data should keep third_id.');
$assertSame('203.0.113.7', $item['data']['ip'], 'IP alias should normalize.');
$assertSame(InfosecDnsStatus::IP_TYPE_V4, $item['data']['ip_type'], 'IPv4 should be detected.');
$assertSame('example.com|www.example.com', $item['data']['domain_list'], 'domain_list array should normalize to a stable string.');
$assertSame(2, $item['data']['domain_num'], 'domain_list should derive domain_num.');
$assertSame('80|443', $item['data']['port_active_list'], 'port list should normalize to a stable string.');
$assertSame(2, $item['data']['port_active_num'], 'port list should derive port_active_num.');
$assertSame(InfosecDnsStatus::BOOLEAN_YES, $item['data']['is_cdn'], 'Boolean aliases should normalize.');
$assertArrayNotHasKey('secret', $item['data'], 'Payload field whitelist must drop secret.');
$assertArrayNotHasKey('Cookie', $item['data'], 'Payload field whitelist must drop Cookie.');

foreach ([
    'upload_img' => 'qiniu/object/upload-img.png',
    'uploadImg' => 'qiniu/object/upload-img-camel.png',
    'upload_image' => 'qiniu/object/upload-image.png',
    'uploadImage' => 'qiniu/object/upload-image-camel.png',
] as $alias => $imageValue) {
    $imageAliasResult = $payloadService->normalizeItem([
        'third_id' => '10100',
        'domain_list' => 'image-alias.example.com',
        $alias => $imageValue,
    ], 88);
    $assertTrue($imageAliasResult['success'], $alias . ' payload should normalize successfully.');
    $assertSame($imageValue, $imageAliasResult['data']['audit_image_url'], $alias . ' should normalize to audit_image_url.');
}

$uploadImgPriority = $payloadService->normalizeItem([
    'third_id' => '10101',
    'domain_list' => 'image-priority.example.com',
    'audit_image_url' => 'legacy/audit-image-url.png',
    'image_url' => 'legacy/image-url.png',
    'screenshot_url' => 'legacy/screenshot-url.png',
    'upload_img' => 'preferred/upload-img.png',
], 88);
$assertTrue($uploadImgPriority['success'], 'Payload with multiple image aliases should normalize successfully.');
$assertSame('preferred/upload-img.png', $uploadImgPriority['data']['audit_image_url'], 'upload_img should take priority over legacy image aliases.');

$defaultStateIgnored = $payloadService->normalize([
    'third_id' => '10003',
    'domain_list' => 'default-ignore.example.com',
    'is_export' => InfosecDnsStatus::EXPORT_YES,
    'filter_status' => InfosecDnsStatus::FILTER_HANDLED,
    'status' => InfosecDnsStatus::STATUS_DISCARDED,
    'image_status' => InfosecDnsStatus::IMAGE_SUCCESS,
], 88);
$assertTrue($defaultStateIgnored['success'], 'Default payload mode should ignore fixture state fields.');
$defaultStateData = $defaultStateIgnored['items'][0]['data'];
$assertArrayNotHasKey('is_export', $defaultStateData, 'Default payload mode must not parse is_export.');
$assertArrayNotHasKey('filter_status', $defaultStateData, 'Default payload mode must not parse filter_status.');
$assertArrayNotHasKey('status', $defaultStateData, 'Default payload mode must not parse business status.');
$assertArrayNotHasKey('image_status', $defaultStateData, 'Default payload mode must not trust external image_status.');

$fixtureStateParsed = $payloadService->normalize([
    'third_id' => '10004',
    'domain_list' => 'fixture-state.example.com',
    'is_export' => '1',
    'filter_status' => '-10',
    'status' => '-2',
], 88, null, true);
$assertTrue($fixtureStateParsed['success'], 'Fixture mode payload should accept state fields.');
$fixtureStateData = $fixtureStateParsed['items'][0]['data'];
$assertSame(InfosecDnsStatus::EXPORT_YES, $fixtureStateData['is_export'], 'Fixture mode should parse is_export.');
$assertSame(InfosecDnsStatus::FILTER_ROBOT_PENDING, $fixtureStateData['filter_status'], 'Fixture mode should parse filter_status.');
$assertSame(InfosecDnsStatus::STATUS_DELETED, $fixtureStateData['status'], 'Fixture mode should parse business status.');

$invalidFixtureState = $payloadService->normalize([
    'third_id' => '10005',
    'domain_list' => 'invalid-state.example.com',
    'is_export' => '9',
    'filter_status' => '-999',
    'status' => '99',
], 88, null, true);
$assertTrue($invalidFixtureState['success'], 'Batch-level normalize should succeed for invalid fixture item.');
$assertFalse($invalidFixtureState['items'][0]['success'], 'Illegal fixture state enum should fail item normalization.');
$assertSame('PARAM_INVALID', $invalidFixtureState['items'][0]['code'], 'Illegal fixture state enum should return PARAM_INVALID.');
$assertContains('is_export', $invalidFixtureState['items'][0]['message'], 'Illegal export status should be reported.');
$assertContains('filter_status', $invalidFixtureState['items'][0]['message'], 'Illegal filter status should be reported.');
$assertContains('status', $invalidFixtureState['items'][0]['message'], 'Illegal business status should be reported.');

foreach ([
    'is_export' => ['value' => '9', 'valid' => [
        'filter_status' => InfosecDnsStatus::FILTER_PENDING,
        'status' => InfosecDnsStatus::STATUS_NORMAL,
    ]],
    'filter_status' => ['value' => '-999', 'valid' => [
        'is_export' => InfosecDnsStatus::EXPORT_NO,
        'status' => InfosecDnsStatus::STATUS_NORMAL,
    ]],
    'status' => ['value' => '99', 'valid' => [
        'is_export' => InfosecDnsStatus::EXPORT_NO,
        'filter_status' => InfosecDnsStatus::FILTER_PENDING,
    ]],
] as $field => $case) {
    $payload = array_merge([
        'third_id' => '10005',
        'domain_list' => 'invalid-' . $field . '.example.com',
        $field => $case['value'],
    ], $case['valid']);
    $result = $payloadService->normalize($payload, 88, null, true);
    $assertTrue($result['success'], 'Fixture mode batch-level normalize should continue for illegal ' . $field . '.');
    $assertFalse($result['items'][0]['success'], 'Illegal fixture ' . $field . ' enum should fail item normalization.');
    $assertSame('PARAM_INVALID', $result['items'][0]['code'], 'Illegal fixture ' . $field . ' enum should return PARAM_INVALID.');
    $assertContains($field, $result['items'][0]['message'], 'Illegal fixture ' . $field . ' enum should be reported.');
}

$missingThirdId = $payloadService->normalizeItem(['ip' => '203.0.113.7'], 88);
$assertFalse($missingThirdId['success'], 'Missing third_id should be rejected.');
$assertContains('third_id', $missingThirdId['message'], 'Missing third_id error should be explicit.');

$tooLongDomainList = $payloadService->normalizeItem([
    'third_id' => '10002',
    'ip' => '203.0.113.8',
    'domain_list' => str_repeat('d', 1001),
], 88);
$assertFalse($tooLongDomainList['success'], 'Overlong domain_list should be rejected.');
$assertContains('domain_list', $tooLongDomainList['message'], 'Length error should name domain_list.');

$sensitiveFailure = $payloadService->normalizeItem([
    'ip' => 'not-an-ip',
    'note' => 'token=local-token-value sign=local-sign-value secret=local-secret-value',
], 88);
$assertFalse($sensitiveFailure['success'], 'Invalid item should fail.');
$filteredNote = $sensitiveFailure['data']['note'] ?? '';
$assertContains('FILTERED', $filteredNote, 'Sensitive note values should be FILTERED.');
$assertNotContains('local-token-value', $filteredNote, 'Token value must not leak.');
$assertNotContains('local-sign-value', $filteredNote, 'Sign value must not leak.');
$assertNotContains('local-secret-value', $filteredNote, 'Secret value must not leak.');

$receiveReflection = new ReflectionClass(InfosecDnsReceiveService::class);
$allowedSaveFields = $receiveReflection->getMethod('allowedSaveFields');
$allowedSaveFields->setAccessible(true);
$saveFields = $allowedSaveFields->invoke(new InfosecDnsReceiveService($payloadService));
$assertTrue(in_array('third_id', $saveFields, true), 'Save whitelist should include third_id.');
$assertTrue(in_array('domain_list', $saveFields, true), 'Save whitelist should include domain_list.');
$assertFalse(in_array('secret', $saveFields, true), 'Save whitelist must exclude secret.');
$assertFalse(in_array('sign', $saveFields, true), 'Save whitelist must exclude sign.');
$assertFalse(in_array('token', $saveFields, true), 'Save whitelist must exclude token.');
$assertFalse(in_array('is_export', $saveFields, true), 'Default save whitelist must exclude is_export.');
$assertFalse(in_array('filter_status', $saveFields, true), 'Default save whitelist must exclude filter_status.');
$assertFalse(in_array('status', $saveFields, true), 'Default save whitelist must exclude business status.');
$assertTrue(in_array('audit_image_url', $saveFields, true), 'Save whitelist should include normalized audit_image_url.');
$assertFalse(in_array('image_status', $saveFields, true), 'Default save whitelist must exclude external image_status.');

$methodSource = static function (ReflectionMethod $method): string {
    $lines = file((string)$method->getFileName());

    return implode('', array_slice($lines, $method->getStartLine() - 1, $method->getEndLine() - $method->getStartLine() + 1));
};

$saveItem = $receiveReflection->getMethod('saveItem');
$saveItem->setAccessible(true);
$saveItemSource = $methodSource($saveItem);
$assertContains("array_key_exists('audit_image_url', \$data)", $saveItemSource, 'saveItem should inspect normalized audit_image_url.');
$assertContains("\$data['audit_image_url'] !== ''", $saveItemSource, 'saveItem should require a non-empty image before changing image_status.');
$assertContains('$model->image_status = InfosecDnsStatus::IMAGE_SUCCESS;', $saveItemSource, 'saveItem should set IMAGE_SUCCESS for new records with an image.');
$assertSame(1, substr_count($saveItemSource, 'image_status'), 'saveItem should not otherwise change the default image_status.');
$assertTrue(
    strpos($saveItemSource, '$existing instanceof InfosecDns') < strpos($saveItemSource, '$model->image_status = InfosecDnsStatus::IMAGE_SUCCESS;'),
    'Duplicate detection should happen before the new-record image_status update path.'
);

$fixtureSaveFields = $allowedSaveFields->invoke(new InfosecDnsReceiveService($payloadService), true);
$assertTrue(in_array('is_export', $fixtureSaveFields, true), 'Fixture save whitelist should include is_export.');
$assertTrue(in_array('filter_status', $fixtureSaveFields, true), 'Fixture save whitelist should include filter_status.');
$assertTrue(in_array('status', $fixtureSaveFields, true), 'Fixture save whitelist should include business status.');

$receiveService = new InfosecDnsReceiveService($payloadService);
$receivePayloadService = $receiveReflection->getProperty('payloadService');
$receivePayloadService->setAccessible(true);
$assertSame($payloadService, $receivePayloadService->getValue($receiveService), 'receiveWithAuth should use the injected payload service for fixture mode parsing.');
$authorizedSaveFields = $allowedSaveFields->invoke($receiveService, true);
$assertTrue(in_array('is_export', $authorizedSaveFields, true), 'Authorized fixture mode save whitelist should include is_export.');
$assertTrue(in_array('filter_status', $authorizedSaveFields, true), 'Authorized fixture mode save whitelist should include filter_status.');
$assertTrue(in_array('status', $authorizedSaveFields, true), 'Authorized fixture mode save whitelist should include business status.');

$authorizedInvalidReceive = (new InfosecDnsReceiveService($payloadService))->receiveWithAuth([
    'third_id' => '10007',
    'domain_list' => 'authorized-invalid-state.example.com',
    'is_export' => '9',
    'filter_status' => '-999',
    'status' => '99',
], [
    'success' => true,
    'merchant_id' => 88,
    'allow_fixture_state_fields' => true,
]);
$assertFalse($authorizedInvalidReceive['success'], 'Authorized fixture mode should reject illegal state enum before DB save.');
$assertSame('PARAM_INVALID', $authorizedInvalidReceive['code'], 'Authorized illegal state enum should return PARAM_INVALID.');
$assertContains('is_export', $authorizedInvalidReceive['message'], 'Authorized illegal state enum should report export status.');

$duplicateResult = $receiveReflection->getMethod('duplicateResult');
$duplicateResult->setAccessible(true);
$duplicate = $duplicateResult->invoke(new InfosecDnsReceiveService($payloadService), 0, 10001, 501);
$assertTrue($duplicate['success'], 'Duplicate receive result should be idempotent success.');
$assertSame('DUPLICATE', $duplicate['code'], 'Duplicate receive result should use DUPLICATE code.');
$assertSame(10001, $duplicate['data']['third_id'], 'Duplicate result should echo third_id.');
$assertArrayNotHasKey('audit_image_url', $duplicate['data'], 'Duplicate result must not expose a screenshot update path.');
$assertArrayNotHasKey('image_status', $duplicate['data'], 'Duplicate result must not expose image_status update data.');
$duplicateResultSource = $methodSource($duplicateResult);
$assertNotContains('audit_image_url', $duplicateResultSource, 'Duplicate result should not update or return screenshot fields.');
$assertNotContains('image_status', $duplicateResultSource, 'Duplicate result should not update image_status.');

Yii::$app = new InfosecDnsSmokeApp([]);

$makePluginModel = static function (array $attributes): InfosecDns {
    $modelReflection = new ReflectionClass(InfosecDns::class);
    $model = $modelReflection->newInstanceWithoutConstructor();
    $attributesProperty = (new ReflectionClass(\yii\db\BaseActiveRecord::class))->getProperty('_attributes');
    $attributesProperty->setAccessible(true);
    $attributesProperty->setValue($model, $attributes);

    return $model;
};
$pluginModel = $makePluginModel([
    'id' => 501,
    'merchant_id' => 88,
    'ip' => '203.0.113.7',
    'domain_list' => 'example.com|https://www.example.com/path',
    'filter_status' => InfosecDnsStatus::FILTER_PENDING,
    'status' => InfosecDnsStatus::STATUS_NORMAL,
    'note' => '',
]);
$pluginService = new ChromePlugService(static function (int $id) use ($pluginModel): ?InfosecDns {
    return $id === 501 ? $pluginModel : null;
});
$pluginTicket = [
    'id' => 501,
    'data_type' => 40,
    'msg' => 'FIND_IP_203.0.113.7',
];
$pluginToken = $pluginService->issuePluginToken($pluginModel, 'FIND_IP_203.0.113.7');
$assertSame(64, strlen($pluginToken), 'Plugin token should be 64 hex chars.');
$pluginCacheKey = $pluginService->pluginTokenCacheKey($pluginToken);
$pluginTokenContext = Yii::$app->cache->get($pluginCacheKey);
$assertTrue(is_array($pluginTokenContext), 'Plugin token context should be stored in cache.');
$assertSame(501, $pluginTokenContext['id'], 'Plugin token context should include task id.');
$assertSame(88, $pluginTokenContext['merchant_id'], 'Plugin token context should include merchant id.');
$assertSame('FIND_IP_203.0.113.7', $pluginTokenContext['msg'], 'Plugin token context should include msg.');
$assertSame(40, $pluginService->pluginDataType(), 'Plugin default data_type should be 40.');
$assertSame('203.0.113.7', $pluginService->pluginMsgIp('FIND_IP_203.0.113.7'), 'Plugin msg should expose matching IP.');
$assertSame('', $pluginService->pluginMsgIp('FIND_IP_not-an-ip'), 'Plugin msg should reject invalid IP.');
$assertSame('', $pluginService->pluginMsgIp('WRONG_203.0.113.7'), 'Plugin msg should reject wrong prefix.');

$normalizedTicket = $pluginService->normalizePluginTicket($pluginTicket + ['token' => $pluginToken]);
$assertSame(501, $normalizedTicket['id'], 'Plugin ticket should normalize id.');
$assertSame(40, $normalizedTicket['data_type'], 'Plugin ticket should normalize data_type.');
$assertSame($pluginToken, $normalizedTicket['token'], 'Plugin ticket should normalize token.');

$verifiedAuth = $pluginService->verifyPluginTicket($pluginTicket + ['token' => $pluginToken]);
$assertTrue($verifiedAuth['success'], 'Plugin ticket should verify via plugin service.');
$assertSame($pluginModel, $verifiedAuth['model'], 'Plugin ticket should resolve model through plugin service.');

$verifyTicket = $pluginService->pluginVerifyTicket($pluginModel);
$assertSame(501, $verifyTicket['id'] ?? null, 'Plugin verify ticket should expose task id.');
$assertSame(40, $verifyTicket['data_type'] ?? null, 'Plugin verify ticket should expose data_type=40.');
$assertSame('FIND_IP_203.0.113.7', $verifyTicket['msg'] ?? null, 'Plugin verify ticket should expose msg.');
$assertSame(64, strlen((string)($verifyTicket['token'] ?? '')), 'Plugin verify ticket should issue a token.');

$expiredTicket = $pluginTicket;
$expiredTicket['token'] = str_repeat('a', 64);
$expiredAuth = $pluginService->verifyPluginTicket($expiredTicket);
$assertFalse($expiredAuth['success'], 'Expired plugin token should fail before DB lookup.');
$assertSame('SIGN_EXPIRED', $expiredAuth['code'], 'Expired plugin token should return SIGN_EXPIRED.');

$taskPayload = $pluginService->pluginTaskPayload($pluginModel, $pluginTicket);
$assertSame(501, $taskPayload['task_id'], 'Plugin task payload should expose task_id.');
$assertSame(40, $taskPayload['data_type'], 'Plugin task payload should expose data_type=40.');
$assertSame('example.com', $taskPayload['domain'], 'Plugin task payload should expose first valid domain.');
$assertSame('FIND_IP_203.0.113.7', $taskPayload['msg'], 'Plugin task payload should echo signed msg.');

$assertTrue($pluginService->registerPluginSubmitNonce(501, 'submit-nonce-smoke-1'), 'First plugin submit_nonce should be accepted.');
$assertFalse($pluginService->registerPluginSubmitNonce(501, 'submit-nonce-smoke-1'), 'Replayed plugin submit_nonce should be rejected.');
$assertFalse($pluginService->registerPluginSubmitNonce(501, 'bad nonce with spaces'), 'Malformed plugin submit_nonce should be rejected.');

$pluginHandled = $pluginService->pluginResultDecision($pluginModel, ['real_ip' => '203.0.113.7']);
$assertTrue($pluginHandled['success'], 'Plugin matching IP result should be accepted.');
$assertSame(InfosecDnsStatus::PLUGIN_RESULT_HANDLED, $pluginHandled['data']['result'], 'Plugin matching IP result should be handled.');
$assertSame(InfosecDnsStatus::FILTER_HANDLED, $pluginHandled['data']['filter_status'], 'Plugin matching IP should set handled filter status.');
$assertSame(InfosecDnsStatus::STATUS_NORMAL, $pluginHandled['data']['status'], 'Plugin matching IP should keep normal business status.');

$pluginMismatch = $pluginService->pluginResultDecision($pluginModel, ['real_ip' => '203.0.113.8']);
$assertTrue($pluginMismatch['success'], 'Plugin mismatched IP result should still produce a decision.');
$assertSame(InfosecDnsStatus::PLUGIN_RESULT_IP_MISMATCH, $pluginMismatch['data']['result'], 'Plugin mismatched IP result should be ip_mismatch_discarded.');
$assertSame(InfosecDnsStatus::FILTER_FAILED, $pluginMismatch['data']['filter_status'], 'Plugin mismatched IP should set failed filter status.');
$assertSame(InfosecDnsStatus::STATUS_DISCARDED, $pluginMismatch['data']['status'], 'Plugin mismatched IP should discard record.');

$pluginNetworkError = $pluginService->pluginResultDecision($pluginModel, ['network_error' => 'timeout token=plugin-token-value']);
$assertTrue($pluginNetworkError['success'], 'Plugin network error result should be accepted without real IP.');
$assertSame(InfosecDnsStatus::PLUGIN_RESULT_NETWORK_ERROR, $pluginNetworkError['data']['result'], 'Plugin network error result should be explicit.');
$assertSame(InfosecDnsStatus::FILTER_FAILED, $pluginNetworkError['data']['filter_status'], 'Plugin network error should set failed filter status.');
$assertSame(InfosecDnsStatus::STATUS_NORMAL, $pluginNetworkError['data']['status'], 'Plugin network error should keep normal business status.');

$pluginMissingEvidence = $pluginService->pluginResultDecision($pluginModel, []);
$assertFalse($pluginMissingEvidence['success'], 'Plugin result without real IP or error evidence should be rejected.');
$assertSame('PARAM_INVALID', $pluginMissingEvidence['code'], 'Plugin missing evidence should return PARAM_INVALID.');
$pluginInvalidIp = $pluginService->pluginResultDecision($pluginModel, ['real_ip' => 'not-an-ip']);
$assertFalse($pluginInvalidIp['success'], 'Plugin result with invalid real_ip should be rejected.');
$assertSame('PARAM_INVALID', $pluginInvalidIp['code'], 'Plugin invalid real_ip should return PARAM_INVALID.');

$assertFalse($makePluginModel([
    'filter_status' => InfosecDnsStatus::FILTER_HANDLED,
    'status' => InfosecDnsStatus::STATUS_NORMAL,
])->canPluginJudge(), 'Handled plugin task should not be mutable.');
$assertFalse($makePluginModel([
    'filter_status' => InfosecDnsStatus::FILTER_ROBOT_PENDING,
    'status' => InfosecDnsStatus::STATUS_DISCARDED,
])->canPluginJudge(), 'Discarded plugin task should not be mutable.');
$assertTrue($makePluginModel([
    'filter_status' => InfosecDnsStatus::FILTER_ROBOT_PENDING,
    'status' => InfosecDnsStatus::STATUS_NORMAL,
])->canPluginJudge(), 'Robot pending normal plugin task should be mutable.');

$pluginLongRemark = str_repeat('remark', 160);
$pluginNote = $pluginService->appendPluginNote('', [
    'source' => 'infosec-dns-plugin',
    'result' => InfosecDnsStatus::PLUGIN_RESULT_HANDLED,
    'token' => 'plugin-token-value',
    'secret' => 'plugin-secret-value',
    'sign' => 'plugin-sign-value',
    'remark' => $pluginLongRemark,
]);
$assertContains('FILTERED', $pluginNote, 'Plugin note should redact sensitive fields.');
$assertNotContains('plugin-token-value', $pluginNote, 'Plugin note must not expose token.');
$assertNotContains('plugin-secret-value', $pluginNote, 'Plugin note must not expose secret.');
$assertNotContains('plugin-sign-value', $pluginNote, 'Plugin note must not expose sign.');
$assertTrue(strlen($pluginNote) <= 2000, 'Plugin note should be truncated to storage limit.');

$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['REQUEST_URI'] = '/api/infosec/received?ignored=1';
$authService = new InfosecDnsApiAuthService();
$rawBody = '{"third_id":10001,"domain_list":"example.com"}';
$timestamp = '1700000000';
$nonce = 'nonce-smoke-1';
$baseString = $authService->baseString(null, $timestamp, $nonce, $rawBody);
$expectedBaseString = implode("\n", [
    'POST',
    '/api/infosec/received',
    $timestamp,
    $nonce,
    hash('sha256', $rawBody),
]);
$assertSame($expectedBaseString, $baseString, 'HMAC signature base string should be canonical.');
$signature = hash_hmac('sha256', $baseString, 'local-smoke-secret');
$assertSame(64, strlen($signature), 'hash_hmac sha256 signature should be hex encoded.');
$assertSame($signature, hash_hmac('sha256', $expectedBaseString, 'local-smoke-secret'), 'Signature should be derived from canonical base string.');

$auditHelper = new InfosecDnsAuditHelperService();
$handledDecision = $auditHelper->auditHelperDecision(
    '203.0.113.7',
    '203.0.113.7',
    InfosecDnsStatus::FILTER_PENDING,
    InfosecDnsStatus::STATUS_NORMAL
);
$assertTrue($handledDecision['success'], 'audit-helper matching IP should be mutable.');
$assertSame('handled', $handledDecision['data']['result'], 'audit-helper matching IP should mark handled.');
$assertSame(InfosecDnsStatus::FILTER_HANDLED, $handledDecision['data']['filter_status'], 'Matching IP should set handled filter status.');
$assertSame(InfosecDnsStatus::STATUS_NORMAL, $handledDecision['data']['status'], 'Matching IP should keep normal status.');

$mismatchDecision = $auditHelper->auditHelperDecision(
    '203.0.113.7',
    '203.0.113.8',
    InfosecDnsStatus::FILTER_ROBOT_PENDING,
    InfosecDnsStatus::STATUS_NORMAL
);
$assertTrue($mismatchDecision['success'], 'audit-helper mismatched IP should still produce a status decision.');
$assertSame('ip_mismatch_discarded', $mismatchDecision['data']['result'], 'Mismatched IP should be discarded.');
$assertSame(InfosecDnsStatus::FILTER_FAILED, $mismatchDecision['data']['filter_status'], 'Mismatched IP should set failed filter status.');
$assertSame(InfosecDnsStatus::STATUS_DISCARDED, $mismatchDecision['data']['status'], 'Mismatched IP should discard the record.');

$immutableDecision = $auditHelper->auditHelperDecision(
    '203.0.113.7',
    '203.0.113.7',
    InfosecDnsStatus::FILTER_HANDLED,
    InfosecDnsStatus::STATUS_NORMAL
);
$assertFalse($immutableDecision['success'], 'Handled audit-helper task should not be mutable.');
$assertSame('STATUS_NOT_MUTABLE', $immutableDecision['code'], 'Immutable audit-helper task should return STATUS_NOT_MUTABLE.');

$idCompat = $auditHelper->handle(['id' => '77', 'ip' => 'not-an-ip'], 88);
$assertFalse($idCompat['success'], 'audit-helper id alias smoke should stop before DB on invalid IP.');
$assertSame('PARAM_INVALID', $idCompat['code'], 'audit-helper id alias should reach IP validation.');
$assertContains('ip', $idCompat['message'], 'audit-helper id alias should not fail as missing task_id.');

$taskIdCompat = $auditHelper->handle(['task_id' => '77', 'ip' => 'not-an-ip'], 88);
$assertSame($idCompat['code'], $taskIdCompat['code'], 'audit-helper task_id/id compatibility should share validation behavior.');

$filteredJson = AppLogService::stableJson(AppLogService::filterSensitive([
    'sign' => 'local-sign-value',
    'token' => 'local-token-value',
    'Cookie' => 'local-cookie-value',
    'domain_list' => 'example.com',
]));
$assertContains('"sign":"[FILTERED]"', $filteredJson, 'Filtered JSON should redact sign.');
$assertContains('"token":"[FILTERED]"', $filteredJson, 'Filtered JSON should redact token.');
$assertContains('"Cookie":"[FILTERED]"', $filteredJson, 'Filtered JSON should redact Cookie.');
$assertContains('"domain_list":"example.com"', $filteredJson, 'Filtered JSON should keep non-sensitive domain_list.');
$assertNotContains('local-sign-value', $filteredJson, 'Filtered JSON must not expose sign.');
$assertNotContains('local-token-value', $filteredJson, 'Filtered JSON must not expose token.');
$assertNotContains('local-cookie-value', $filteredJson, 'Filtered JSON must not expose Cookie.');

echo 'InfosecDnsPayload smoke passed.' . PHP_EOL;
