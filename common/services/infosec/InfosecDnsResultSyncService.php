<?php

namespace app\common\services\infosec;

use app\common\models\infosec\InfosecDns;
use Yii;

class InfosecDnsResultSyncService
{
    private const DEFAULT_LIMIT = 20;
    private const MAX_LIMIT = 100;
    private const LEGACY_DEFAULT_LIMIT = 100;
    private const LEGACY_MAX_LIMIT = 100;

    private InfosecDnsQueryService $queryService;

    public function __construct(?InfosecDnsQueryService $queryService = null)
    {
        $this->queryService = $queryService ?? new InfosecDnsQueryService();
    }

    public function sync(array $params, int $merchantId): array
    {
        $normalized = $this->normalizeCommonParams($params, $merchantId, false);
        if (!$normalized['success']) {
            return $normalized;
        }

        return $this->fetch($normalized['filters'], (int)$normalized['limit']);
    }

    public function syncInfoSecDns(array $params, int $merchantId): array
    {
        $normalized = $this->normalizeCommonParams($params, $merchantId, true);
        if (!$normalized['success']) {
            return $normalized;
        }

        if (($normalized['filters']['province_name'] ?? '') === '' || ($normalized['filters']['isp'] ?? '') === '') {
            return $this->failure('PARAM_INVALID', 'province_name 和 isp 不能为空。');
        }

        return $this->fetch($normalized['filters'], (int)$normalized['limit']);
    }

    private function normalizeCommonParams(array $params, int $merchantId, bool $legacyImageSync): array
    {
        if ($merchantId <= 0) {
            return $this->failure('PARAM_INVALID', '商户上下文不能为空。');
        }

        $cursorSource = $legacyImageSync ? ($params['log_id'] ?? $params['cursor_id'] ?? null) : ($params['cursor_id'] ?? null);
        $cursorId = $this->queryService->normalizeNonNegativeInteger($cursorSource);
        if ($cursorId === null) {
            return $this->failure('PARAM_INVALID', $legacyImageSync ? 'log_id 格式非法。' : 'cursor_id 格式非法。');
        }

        $thirdSource = $params['third_id_from'] ?? $params['max_id'] ?? null;
        $thirdIdFrom = $this->queryService->normalizeNonNegativeInteger($thirdSource);
        if ($thirdIdFrom === null) {
            return $this->failure('PARAM_INVALID', 'third_id_from 或 max_id 格式非法。');
        }

        $limit = $this->queryService->normalizeLimit(
            $params['limit'] ?? null,
            $legacyImageSync ? $this->legacyDefaultLimit() : $this->defaultLimit(),
            $legacyImageSync ? $this->legacyMaxLimit() : $this->maxLimit()
        );
        if ($limit === null) {
            return $this->failure('PARAM_INVALID', 'limit 格式非法。');
        }

        $filters = [
            'merchant_id' => $merchantId,
            'cursor_id' => $cursorId,
            'third_id_from' => $cursorId > 0 ? 0 : $thirdIdFrom,
            'filter_status' => InfosecDnsStatus::FILTER_HANDLED,
            'status' => InfosecDnsStatus::STATUS_NORMAL,
            'image_status' => InfosecDnsStatus::IMAGE_SUCCESS,
            'province_name' => $this->trimScalar($params['province_name'] ?? $params['province'] ?? ''),
            'city_name' => $this->trimScalar($params['city_name'] ?? $params['city'] ?? ''),
            'isp' => $this->trimScalar($params['isp'] ?? $params['operator'] ?? $params['carrier'] ?? ''),
            'require_image' => $legacyImageSync || $this->truthy($params['require_image'] ?? 0),
            'limit_recent_days' => $cursorId === 0 && $thirdIdFrom > 0 ? $this->backendDefaultRangeDays() : 0,
        ];

        return [
            'success' => true,
            'limit' => $limit,
            'filters' => $filters,
        ];
    }

    private function fetch(array $filters, int $limit): array
    {
        $query = $this->queryService->buildResultSyncQuery((int)$filters['merchant_id'], $filters);
        $models = $query->limit($limit + 1)->all();
        $hasMore = count($models) > $limit;
        if ($hasMore) {
            $models = array_slice($models, 0, $limit);
        }

        $items = [];
        $nextCursor = (int)($filters['cursor_id'] ?? 0);
        foreach ($models as $model) {
            if (!$model instanceof InfosecDns) {
                continue;
            }

            $nextCursor = max($nextCursor, (int)$model->id);
            $items[] = $this->serializeItem($model);
        }

        return [
            'success' => true,
            'code' => 'OK',
            'message' => $items === [] ? '暂时没有需要同步的数据。' : '同步成功。',
            'data' => [
                'items' => $items,
                'next_cursor' => $nextCursor,
                'has_more' => $hasMore,
            ],
        ];
    }

    private function serializeItem(InfosecDns $model): array
    {
        return [
            'id' => (int)$model->id,
            'third_id' => (int)$model->third_id,
            'dns_index' => (string)$model->dns_index,
            'batch_no' => (string)$model->batch_no,
            'check_date' => $model->check_date === null ? '' : (string)$model->check_date,
            'ip' => (string)$model->ip,
            'ip_type' => (int)$model->ip_type,
            'province_name' => (string)$model->province_name,
            'city_name' => (string)$model->city_name,
            'isp' => (string)$model->isp,
            'port_active_num' => (int)$model->port_active_num,
            'port_active_list' => (string)$model->port_active_list,
            'domain_num' => (int)$model->domain_num,
            'domain_list' => (string)$model->domain_list,
            'is_basis' => (int)$model->is_basis,
            'is_active' => (int)$model->is_active,
            'is_cdn' => (int)$model->is_cdn,
            'is_cloud' => (int)$model->is_cloud,
            'filter_status' => (int)$model->filter_status,
            'reachable_status' => (int)$model->reachable_status,
            'audit_image_url' => (string)$model->audit_image_url,
            'image_status' => (int)$model->image_status,
            'status' => (int)$model->status,
            'updated_time' => (string)$model->updated_time,
        ];
    }

    private function failure(string $code, string $message): array
    {
        return [
            'success' => false,
            'code' => $code,
            'message' => $message,
            'data' => [
                'items' => [],
                'next_cursor' => 0,
                'has_more' => false,
            ],
        ];
    }

    private function defaultLimit(): int
    {
        return max(1, (int)(Yii::$app->params['infosecDns']['resultSyncDefaultLimit'] ?? self::DEFAULT_LIMIT));
    }

    private function maxLimit(): int
    {
        return max(1, (int)(Yii::$app->params['infosecDns']['resultSyncMaxLimit'] ?? self::MAX_LIMIT));
    }

    private function legacyDefaultLimit(): int
    {
        return max(1, (int)(Yii::$app->params['infosecDns']['legacySyncDefaultLimit'] ?? self::LEGACY_DEFAULT_LIMIT));
    }

    private function legacyMaxLimit(): int
    {
        return max(1, (int)(Yii::$app->params['infosecDns']['legacySyncMaxLimit'] ?? self::LEGACY_MAX_LIMIT));
    }

    private function backendDefaultRangeDays(): int
    {
        return max(1, (int)(Yii::$app->params['infosecDns']['backendDefaultDateRangeDays'] ?? 7));
    }

    private function truthy($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (!is_scalar($value)) {
            return false;
        }

        return in_array(strtolower((string)$value), ['1', 'true', 'yes', 'on'], true);
    }

    private function trimScalar($value): string
    {
        if (!is_scalar($value)) {
            return '';
        }

        return trim((string)$value);
    }
}
