<?php

use app\common\services\applog\AppLogService;
use app\common\services\infosec\InfosecDnsApiAuthService;
use app\common\services\infosec\InfosecDnsAuditHelperService;
use app\common\services\infosec\InfosecDnsPayloadService;
use app\common\services\infosec\InfosecDnsReceiveService;
use app\common\services\infosec\InfosecDnsStatus;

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

$duplicateResult = $receiveReflection->getMethod('duplicateResult');
$duplicateResult->setAccessible(true);
$duplicate = $duplicateResult->invoke(new InfosecDnsReceiveService($payloadService), 0, 10001, 501);
$assertTrue($duplicate['success'], 'Duplicate receive result should be idempotent success.');
$assertSame('DUPLICATE', $duplicate['code'], 'Duplicate receive result should use DUPLICATE code.');
$assertSame(10001, $duplicate['data']['third_id'], 'Duplicate result should echo third_id.');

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

echo 'Infosec DNS payload/auth/idempotency/audit-helper smoke passed.' . PHP_EOL;
