<?php

namespace app\common\services\infosec;

use app\common\models\infosec\InfosecDns;
use app\common\services\applog\AppLogService;
use Throwable;
use Yii;

class InfosecDnsExportService
{
    private const DEFAULT_EXPORT_LIMIT = 5000;

    private InfosecDnsQueryService $queryService;

    public function __construct(?InfosecDnsQueryService $queryService = null)
    {
        $this->queryService = $queryService ?? new InfosecDnsQueryService();
    }

    public function export(array $filters, int $merchantId, array $operator = []): array
    {
        $limit = $this->exportLimit();
        try {
            $query = $this->queryService->buildBackendQuery($filters, $merchantId)->limit($limit + 1);
            $models = $query->all();
            if (count($models) > $limit) {
                $this->logExport('EXPORT_LIMIT_EXCEEDED', $merchantId, $operator, [
                    'limit' => $limit,
                    'filters' => AppLogService::filterSensitive($filters),
                ]);

                return $this->failure('EXPORT_LIMIT_EXCEEDED', '导出数量超过上限，请缩小筛选范围。', [
                    'exportLimit' => $limit,
                ]);
            }

            $ids = [];
            foreach ($models as $model) {
                if ($model instanceof InfosecDns) {
                    $ids[] = (int)$model->id;
                }
            }

            $csv = $this->renderCsv($models);
            if ($ids !== []) {
                $condition = ['id' => $ids];
                if ($merchantId > 0) {
                    $condition = [
                        'and',
                        ['merchant_id' => $merchantId],
                        $condition,
                    ];
                }

                InfosecDns::updateAll([
                    'is_export' => InfosecDnsStatus::EXPORT_YES,
                    'updated_time' => date('Y-m-d H:i:s'),
                ], $condition);
            }

            $this->logExport('OK', $merchantId, $operator, [
                'count' => count($ids),
                'ids' => array_slice($ids, 0, 30),
                'truncated_ids' => count($ids) > 30,
                'filters' => AppLogService::filterSensitive($filters),
                'is_export' => InfosecDnsStatus::EXPORT_YES,
            ]);

            return [
                'success' => true,
                'code' => 'OK',
                'message' => '导出成功。',
                'data' => [
                    'filename' => $this->filename(),
                    'content_type' => $this->contentType(),
                    'content' => $csv,
                    'count' => count($ids),
                    'exportLimit' => $limit,
                    'ids' => $ids,
                ],
            ];
        } catch (Throwable $e) {
            $this->logExport('SERVER_ERROR', $merchantId, $operator, [
                'message' => $e->getMessage(),
                'filters' => AppLogService::filterSensitive($filters),
            ]);

            return $this->failure('SERVER_ERROR', '导出失败，请稍后重试。');
        }
    }

    public function contentType(): string
    {
        return 'text/csv; charset=UTF-8';
    }

    private function renderCsv(array $models): string
    {
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            return '';
        }

        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, ['ID', '运营商', '发现日期', 'IP', '域名或链接', '结论或状态', '批次号', '省份', '城市', '处理状态', '业务状态']);

        foreach ($models as $model) {
            if (!$model instanceof InfosecDns) {
                continue;
            }

            fputcsv($stream, [
                (int)$model->id,
                (string)$model->isp,
                $model->check_date === null ? '' : (string)$model->check_date,
                (string)$model->ip,
                (string)$model->domain_list,
                $this->conclusion($model),
                (string)$model->batch_no,
                (string)$model->province_name,
                (string)$model->city_name,
                InfosecDnsStatus::filterStatusMap()[(int)$model->filter_status] ?? (string)$model->filter_status,
                InfosecDnsStatus::statusMap()[(int)$model->status] ?? (string)$model->status,
            ]);
        }

        rewind($stream);
        $content = stream_get_contents($stream);
        fclose($stream);

        return $content === false ? '' : $content;
    }

    private function conclusion(InfosecDns $model): string
    {
        $filterStatus = InfosecDnsStatus::filterStatusMap()[(int)$model->filter_status] ?? (string)$model->filter_status;
        $businessStatus = InfosecDnsStatus::statusMap()[(int)$model->status] ?? (string)$model->status;

        return $businessStatus . '/' . $filterStatus;
    }

    private function exportLimit(): int
    {
        return max(1, (int)(Yii::$app->params['infosecDns']['exportLimit'] ?? self::DEFAULT_EXPORT_LIMIT));
    }

    private function filename(): string
    {
        return 'infosec-dns-' . date('Ymd-His') . '.csv';
    }

    private function failure(string $code, string $message, array $data = []): array
    {
        return [
            'success' => false,
            'code' => $code,
            'message' => $message,
            'data' => $data,
        ];
    }

    private function logExport(string $code, int $merchantId, array $operator, array $context): void
    {
        AppLogService::addErrLog('infosec_dns_export', AppLogService::stableJson([
            'code' => $code,
            'merchant_id' => $merchantId,
            'operator' => AppLogService::filterSensitive($operator),
            'context' => AppLogService::filterSensitive($context),
        ], 3000), $merchantId);
    }
}
