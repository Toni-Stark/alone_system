<?php

use app\common\services\infosec\fixture\InfosecDnsFixtureDatasetService;
use app\common\services\infosec\InfosecDnsStatus;

$root = dirname(__DIR__, 2);
require $root . '/common/services/infosec/InfosecDnsStatus.php';
require $root . '/common/services/infosec/fixture/InfosecDnsFixtureDatasetService.php';

$fail = static function (string $message): void {
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
};

$assertTrue = static function ($actual, string $message) use ($fail): void {
    if ($actual !== true) {
        $fail($message . ' Expected true, got ' . var_export($actual, true));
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

echo 'fixture smoke passed: merchants=' . $summary['merchant_count']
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
