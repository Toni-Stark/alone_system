<?php

namespace app\common\services\infosec\fixture;

class InfosecDnsFixtureReportService
{
    public function summarize(array $batches, array $coverageSummary = []): array
    {
        $summary = [
            'batch_count' => count($batches),
            'sent_count' => 0,
            'merchant_counts' => [],
            'ok_count' => 0,
            'duplicate_count' => 0,
            'failed_count' => 0,
            'ids' => [],
            'failures' => [],
            'batches' => [],
            'coverage' => $coverageSummary,
            'all_success_or_duplicate' => true,
        ];

        foreach ($batches as $batchIndex => $batch) {
            $merchantId = (int)($batch['merchant_id'] ?? 0);
            $payloads = $this->payloads($batch);
            $sentCount = count($payloads);
            $result = $this->result($batch);
            $path = (string)($batch['path'] ?? $result['request']['path'] ?? '');

            $summary['sent_count'] += $sentCount;
            if ($merchantId > 0) {
                $summary['merchant_counts'][$merchantId] = ($summary['merchant_counts'][$merchantId] ?? 0) + $sentCount;
            }

            $batchSummary = [
                'batch_index' => (int)$batchIndex,
                'merchant_id' => $merchantId,
                'path' => $path,
                'sent_count' => $sentCount,
                'code' => (string)($result['code'] ?? ''),
                'ok_count' => 0,
                'duplicate_count' => 0,
                'failed_count' => 0,
            ];

            $items = $this->responseItems($result);
            if ($items === []) {
                $this->summarizeBatchLevelResult($summary, $batchSummary, $batchIndex, $merchantId, $result);
            } else {
                foreach ($items as $item) {
                    $this->summarizeItem($summary, $batchSummary, $batchIndex, $merchantId, $item);
                }
            }

            $summary['batches'][] = $batchSummary;
        }

        ksort($summary['merchant_counts']);
        $summary['ids'] = array_values(array_unique($summary['ids']));
        $summary['all_success_or_duplicate'] = $summary['failed_count'] === 0;

        return $summary;
    }

    private function summarizeBatchLevelResult(
        array &$summary,
        array &$batchSummary,
        int $batchIndex,
        int $merchantId,
        array $result
    ): void {
        $code = (string)($result['code'] ?? '');
        if (!empty($result['success']) && $code === 'OK') {
            $successCount = (int)($result['response']['data']['success_count'] ?? 0);
            $summary['ok_count'] += $successCount;
            $batchSummary['ok_count'] += $successCount;
            return;
        }

        if (!empty($result['success']) && $code === 'DUPLICATE') {
            $summary['duplicate_count']++;
            $batchSummary['duplicate_count']++;
            $id = $result['response']['data']['id'] ?? null;
            if ($id !== null && $id !== '') {
                $summary['ids'][] = (int)$id;
            }
            return;
        }

        $this->addFailure($summary, $batchSummary, [
            'batch_index' => $batchIndex,
            'merchant_id' => $merchantId,
            'index' => null,
            'third_id' => null,
            'code' => $code !== '' ? $code : 'UNKNOWN_FAILED',
            'message' => (string)($result['message'] ?? 'Fixture request failed.'),
        ]);
    }

    private function summarizeItem(
        array &$summary,
        array &$batchSummary,
        int $batchIndex,
        int $merchantId,
        array $item
    ): void {
        $code = (string)($item['code'] ?? '');
        $success = !empty($item['success']);
        $data = is_array($item['data'] ?? null) ? $item['data'] : [];

        if ($success && $code === 'OK') {
            $summary['ok_count']++;
            $batchSummary['ok_count']++;
            if (isset($data['id'])) {
                $summary['ids'][] = (int)$data['id'];
            }
            return;
        }

        if ($success && $code === 'DUPLICATE') {
            $summary['duplicate_count']++;
            $batchSummary['duplicate_count']++;
            if (isset($data['id'])) {
                $summary['ids'][] = (int)$data['id'];
            }
            return;
        }

        $this->addFailure($summary, $batchSummary, [
            'batch_index' => $batchIndex,
            'merchant_id' => $merchantId,
            'index' => $data['index'] ?? $item['index'] ?? null,
            'third_id' => $data['third_id'] ?? $item['third_id'] ?? null,
            'code' => $code !== '' ? $code : 'UNKNOWN_FAILED',
            'message' => (string)($item['message'] ?? 'Fixture item failed.'),
        ]);
    }

    private function addFailure(array &$summary, array &$batchSummary, array $failure): void
    {
        $summary['failed_count']++;
        $batchSummary['failed_count']++;
        $summary['failures'][] = [
            'batch_index' => (int)$failure['batch_index'],
            'merchant_id' => (int)$failure['merchant_id'],
            'index' => $failure['index'] === null ? null : (int)$failure['index'],
            'third_id' => $failure['third_id'] === null ? null : (int)$failure['third_id'],
            'code' => (string)$failure['code'],
            'message' => (string)$failure['message'],
        ];
    }

    private function payloads(array $batch): array
    {
        $payloads = $batch['payloads'] ?? $batch['payload'] ?? [];
        if (!is_array($payloads)) {
            return [];
        }

        if ($payloads === []) {
            return [];
        }

        return array_is_list($payloads) ? $payloads : [$payloads];
    }

    private function result(array $batch): array
    {
        $result = $batch['result'] ?? $batch['http_result'] ?? [];

        return is_array($result) ? $result : [];
    }

    private function responseItems(array $result): array
    {
        $items = $result['response']['data']['items'] ?? [];

        return is_array($items) ? $items : [];
    }
}
