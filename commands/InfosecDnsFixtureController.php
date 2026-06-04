<?php

namespace app\commands;

use app\common\services\infosec\fixture\InfosecDnsFixtureDatasetService;
use app\common\services\infosec\fixture\InfosecDnsFixtureHttpClient;
use app\common\services\infosec\fixture\InfosecDnsFixtureReportService;
use InvalidArgumentException;
use Throwable;
use Yii;
use yii\console\Controller;
use yii\console\ExitCode;

class InfosecDnsFixtureController extends Controller
{
    public string $profile = InfosecDnsFixtureDatasetService::PROFILE_BASE;
    public int $batchLimit = 0;

    private InfosecDnsFixtureDatasetService $datasetService;
    private InfosecDnsFixtureHttpClient $httpClient;
    private InfosecDnsFixtureReportService $reportService;

    public function __construct($id, $module, $config = [])
    {
        $this->datasetService = new InfosecDnsFixtureDatasetService();
        $this->httpClient = new InfosecDnsFixtureHttpClient();
        $this->reportService = new InfosecDnsFixtureReportService();

        parent::__construct($id, $module, $config);
    }

    public function options($actionID): array
    {
        return array_merge(parent::options($actionID), [
            'profile',
            'batchLimit',
        ]);
    }

    public function optionAliases(): array
    {
        return array_merge(parent::optionAliases(), [
            'p' => 'profile',
            'l' => 'batchLimit',
        ]);
    }

    public function actionPreview(): int
    {
        try {
            $samples = $this->datasetService->getSamples($this->profile);
            $coverage = $this->datasetService->coverageSummary($this->profile);
        } catch (InvalidArgumentException $e) {
            $this->stderr($e->getMessage() . PHP_EOL);
            return ExitCode::DATAERR;
        }

        $this->stdout('Infosec DNS fixture preview' . PHP_EOL);
        $this->stdout('Profile: ' . $coverage['profile'] . PHP_EOL);
        $this->stdout('Samples: ' . $coverage['sample_count'] . ', merchants: ' . implode(',', $coverage['merchants']) . PHP_EOL);
        $this->stdout('Date window: ' . $coverage['date_window']['begin'] . ' ~ ' . $coverage['date_window']['end'] . PHP_EOL);
        $this->stdout(PHP_EOL);

        foreach ($samples as $index => $sample) {
            $this->stdout(sprintf(
                "#%d merchant=%d third_id=%d batch=%s status=%s region=%s/%s domain=%s%s",
                $index + 1,
                (int)$sample['merchant_id'],
                (int)$sample['third_id'],
                $this->displayValue($sample['batch_no']),
                $this->statusText($sample),
                $this->displayValue($sample['province_name']),
                $this->displayValue($sample['city_name']),
                $this->displayValue($sample['domain_list']),
                PHP_EOL
            ));
            $this->stdout('  purpose: ' . $sample['purpose'] . PHP_EOL);
        }

        $this->stdout(PHP_EOL);
        $this->stdout('Coverage: ' . $this->jsonLine($coverage) . PHP_EOL);

        return ExitCode::OK;
    }

    public function actionSend(): int
    {
        try {
            $config = $this->fixtureConfig();
            $batches = $this->sendBatches($this->allBatches($this->profile, $config));
            $summary = $this->reportService->summarize($batches, $this->datasetService->coverageSummary($this->profile));
        } catch (InvalidArgumentException $e) {
            $this->stderr($e->getMessage() . PHP_EOL);
            return ExitCode::DATAERR;
        } catch (Throwable $e) {
            $this->stderr($e->getMessage() . PHP_EOL);
            return ExitCode::UNSPECIFIED_ERROR;
        }

        $this->printSendSummary('send', $summary);

        return !empty($summary['all_success_or_duplicate']) ? ExitCode::OK : ExitCode::UNSPECIFIED_ERROR;
    }

    public function actionDuplicate(): int
    {
        try {
            $config = $this->fixtureConfig();
            $batches = $this->sendBatches($this->duplicateBatches($this->profile, $config));
            $summary = $this->reportService->summarize($batches, $this->datasetService->coverageSummary($this->profile));
        } catch (InvalidArgumentException $e) {
            $this->stderr($e->getMessage() . PHP_EOL);
            return ExitCode::DATAERR;
        } catch (Throwable $e) {
            $this->stderr($e->getMessage() . PHP_EOL);
            return ExitCode::UNSPECIFIED_ERROR;
        }

        $this->printSendSummary('duplicate', $summary);

        return !empty($summary['all_success_or_duplicate']) ? ExitCode::OK : ExitCode::UNSPECIFIED_ERROR;
    }

    public function actionCleanupPlan(): int
    {
        try {
            $samples = $this->datasetService->getSamples($this->profile);
        } catch (InvalidArgumentException $e) {
            $this->stderr($e->getMessage() . PHP_EOL);
            return ExitCode::DATAERR;
        }

        $plan = $this->cleanupPlan($samples);
        $this->stdout('Infosec DNS fixture cleanup-plan' . PHP_EOL);
        $this->stdout('This command only prints conditions and SQL suggestions. It does not delete data.' . PHP_EOL);
        $this->stdout(PHP_EOL);
        $this->stdout('Conditions:' . PHP_EOL);
        $this->stdout('- merchant_id IN (' . implode(', ', $plan['merchant_ids']) . ')' . PHP_EOL);
        foreach ($plan['third_id_ranges'] as $merchantId => $range) {
            $this->stdout(sprintf(
                '- merchant_id=%d third_id BETWEEN %d AND %d%s',
                (int)$merchantId,
                (int)$range['min'],
                (int)$range['max'],
                PHP_EOL
            ));
        }
        $this->stdout("- batch_no LIKE 'V25-LC-%'" . PHP_EOL);
        $this->stdout(PHP_EOL);
        $this->stdout('SQL suggestions:' . PHP_EOL);
        $this->stdout($plan['select_sql'] . PHP_EOL);
        $this->stdout($plan['delete_sql'] . PHP_EOL);

        return ExitCode::OK;
    }

    private function fixtureConfig(): array
    {
        $config = Yii::$app->params['infosecDnsFixture'] ?? [];
        if (!is_array($config)) {
            throw new InvalidArgumentException('infosecDnsFixture config is invalid.');
        }
        if (empty($config['enabled'])) {
            throw new InvalidArgumentException('infosecDnsFixture is disabled. Set ICP_PLATFORM_INFOSEC_DNS_FIXTURE_ENABLED=1 to send fixture data.');
        }
        if (trim((string)($config['baseUrl'] ?? $config['base_url'] ?? '')) === '') {
            throw new InvalidArgumentException('infosecDnsFixture baseUrl is required.');
        }

        $config['batchLimit'] = $this->effectiveBatchLimit($config);

        return $config;
    }

    private function allBatches(string $profile, array $config): array
    {
        $batches = [];
        foreach ($this->datasetService->groupByMerchant($profile) as $merchantId => $samples) {
            foreach ($this->groupByBatchNo($samples) as $batchNo => $groupSamples) {
                foreach (array_chunk($groupSamples, (int)$config['batchLimit']) as $chunk) {
                    $batches[] = $this->batch($merchantId, $batchNo, $chunk, $config);
                }
            }
        }

        return $batches;
    }

    private function duplicateBatches(string $profile, array $config): array
    {
        $fixedThirdIds = [
            25000001,
            25010001,
        ];

        $samples = array_values(array_filter(
            $this->datasetService->getSamples($profile),
            static fn(array $sample): bool => in_array((int)$sample['third_id'], $fixedThirdIds, true)
        ));
        if ($samples === []) {
            throw new InvalidArgumentException('No fixed duplicate samples matched the fixture dataset.');
        }

        $batches = [];
        foreach ($this->groupByMerchantAndBatch($samples) as $group) {
            foreach (array_chunk($group['samples'], (int)$config['batchLimit']) as $chunk) {
                $batches[] = $this->batch((int)$group['merchant_id'], (string)$group['batch_no'], $chunk, $config);
            }
        }

        return $batches;
    }

    private function sendBatches(array $batches): array
    {
        $sent = [];
        foreach ($batches as $index => $batch) {
            $this->stdout(sprintf(
                'Sending batch #%d merchant=%d batch=%s count=%d' . PHP_EOL,
                $index + 1,
                (int)$batch['merchant_id'],
                $this->displayValue($batch['batch_no']),
                count($batch['payloads'])
            ));
            $batch['result'] = $this->httpClient->send($batch['payloads'], $batch['config'], $batch['client']);
            $sent[] = $batch;
        }

        return $sent;
    }

    private function batch(int $merchantId, string $batchNo, array $samples, array $config): array
    {
        $client = $this->clientForMerchant($merchantId, $config);

        return [
            'merchant_id' => $merchantId,
            'batch_no' => $batchNo,
            'path' => (string)($config['receivePath'] ?? $config['receive_path'] ?? InfosecDnsFixtureHttpClient::DEFAULT_RECEIVE_PATH),
            'payloads' => array_map([$this->datasetService, 'sampleToPayload'], $samples),
            'config' => $config,
            'client' => $client,
        ];
    }

    private function clientForMerchant(int $merchantId, array $config): array
    {
        foreach ($this->fixtureClients($config) as $client) {
            if ((int)($client['merchant_id'] ?? 0) === $merchantId) {
                if (trim((string)($client['app_key'] ?? $client['appKey'] ?? '')) === '' || trim((string)($client['secret'] ?? '')) === '') {
                    throw new InvalidArgumentException('Fixture client for merchant ' . $merchantId . ' must include app_key and secret.');
                }

                return $client;
            }
        }

        throw new InvalidArgumentException('Fixture client for merchant ' . $merchantId . ' is not configured.');
    }

    private function fixtureClients(array $config): array
    {
        $clients = $config['clients'] ?? [];
        if (!is_array($clients) || $clients === []) {
            throw new InvalidArgumentException('infosecDnsFixture clients are required.');
        }

        $normalized = [];
        foreach ($clients as $key => $client) {
            if (!is_array($client)) {
                continue;
            }
            if (!isset($client['app_key']) && !isset($client['appKey']) && is_string($key)) {
                $client['app_key'] = $key;
            }
            $normalized[] = $client;
        }

        return $normalized;
    }

    private function effectiveBatchLimit(array $config): int
    {
        $fixtureLimit = $this->batchLimit > 0
            ? $this->batchLimit
            : (int)($config['batchLimit'] ?? $config['batch_limit'] ?? 100);

        $receiveBatchLimit = $fixtureLimit;
        if (Yii::$app !== null) {
            $receiveBatchLimit = (int)(Yii::$app->params['infosecApi']['receiveBatchLimit'] ?? $fixtureLimit);
        }

        return max(1, min(max(1, $fixtureLimit), max(1, $receiveBatchLimit)));
    }

    private function groupByBatchNo(array $samples): array
    {
        $groups = [];
        foreach ($samples as $sample) {
            $groups[(string)$sample['batch_no']][] = $sample;
        }
        ksort($groups);

        return $groups;
    }

    private function groupByMerchantAndBatch(array $samples): array
    {
        $groups = [];
        foreach ($samples as $sample) {
            $key = (int)$sample['merchant_id'] . '|' . (string)$sample['batch_no'];
            $groups[$key] = $groups[$key] ?? [
                'merchant_id' => (int)$sample['merchant_id'],
                'batch_no' => (string)$sample['batch_no'],
                'samples' => [],
            ];
            $groups[$key]['samples'][] = $sample;
        }
        ksort($groups);

        return array_values($groups);
    }

    private function printSendSummary(string $action, array $summary): void
    {
        $this->stdout(PHP_EOL);
        $this->stdout('Infosec DNS fixture ' . $action . ' summary' . PHP_EOL);
        $this->stdout('Batches: ' . $summary['batch_count'] . ', sent: ' . $summary['sent_count'] . PHP_EOL);
        $this->stdout('OK: ' . $summary['ok_count'] . ', DUPLICATE: ' . $summary['duplicate_count'] . ', failed: ' . $summary['failed_count'] . PHP_EOL);
        $this->stdout('Merchant counts: ' . $this->jsonLine($summary['merchant_counts']) . PHP_EOL);

        foreach ($summary['batches'] as $batch) {
            $this->stdout(sprintf(
                '- #%d merchant=%d path=%s sent=%d code=%s ok=%d duplicate=%d failed=%d%s',
                (int)$batch['batch_index'] + 1,
                (int)$batch['merchant_id'],
                $this->displayValue($batch['path']),
                (int)$batch['sent_count'],
                $this->displayValue($batch['code']),
                (int)$batch['ok_count'],
                (int)$batch['duplicate_count'],
                (int)$batch['failed_count'],
                PHP_EOL
            ));
        }

        if (!empty($summary['failures'])) {
            $this->stdout('Failures:' . PHP_EOL);
            foreach ($summary['failures'] as $failure) {
                $this->stdout(sprintf(
                    '- batch=%d merchant=%d third_id=%s code=%s message=%s%s',
                    (int)$failure['batch_index'] + 1,
                    (int)$failure['merchant_id'],
                    $failure['third_id'] === null ? '-' : (string)$failure['third_id'],
                    (string)$failure['code'],
                    (string)$failure['message'],
                    PHP_EOL
                ));
            }
        }
    }

    private function cleanupPlan(array $samples): array
    {
        $merchantIds = [];
        $thirdIdRanges = [];
        foreach ($samples as $sample) {
            $merchantId = (int)$sample['merchant_id'];
            $thirdId = (int)$sample['third_id'];
            $merchantIds[$merchantId] = $merchantId;
            $thirdIdRanges[$merchantId]['min'] = isset($thirdIdRanges[$merchantId]['min'])
                ? min($thirdIdRanges[$merchantId]['min'], $thirdId)
                : $thirdId;
            $thirdIdRanges[$merchantId]['max'] = isset($thirdIdRanges[$merchantId]['max'])
                ? max($thirdIdRanges[$merchantId]['max'], $thirdId)
                : $thirdId;
        }
        ksort($merchantIds);
        ksort($thirdIdRanges);

        $where = $this->cleanupWhereSql($thirdIdRanges);

        return [
            'merchant_ids' => array_values($merchantIds),
            'third_id_ranges' => $thirdIdRanges,
            'select_sql' => 'SELECT id, merchant_id, third_id, batch_no FROM infosec_dns WHERE ' . $where . ';',
            'delete_sql' => 'DELETE FROM infosec_dns WHERE ' . $where . '; -- suggestion only, review before executing manually',
        ];
    }

    private function cleanupWhereSql(array $thirdIdRanges): string
    {
        $parts = [];
        foreach ($thirdIdRanges as $merchantId => $range) {
            $parts[] = sprintf(
                '(merchant_id = %d AND third_id BETWEEN %d AND %d)',
                (int)$merchantId,
                (int)$range['min'],
                (int)$range['max']
            );
        }

        return '(' . implode(' OR ', $parts) . ") AND batch_no LIKE 'V25-LC-%'";
    }

    private function statusText(array $sample): string
    {
        return sprintf(
            'business:%s/filter:%s/export:%s',
            (string)$sample['status'],
            (string)$sample['filter_status'],
            (string)$sample['is_export']
        );
    }

    private function displayValue($value): string
    {
        $value = trim((string)$value);

        return $value === '' ? '-' : $value;
    }

    private function jsonLine(array $value): string
    {
        $json = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return is_string($json) ? $json : '{}';
    }
}
