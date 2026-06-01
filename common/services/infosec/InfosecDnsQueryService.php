<?php

namespace app\common\services\infosec;

use app\common\models\infosec\InfosecDns;
use Yii;
use yii\db\ActiveQuery;

class InfosecDnsQueryService
{
    private const BACKEND_DEFAULT_RANGE_DAYS = 7;

    public function buildBackendQuery(array $filters, int $merchantId): ActiveQuery
    {
        $query = InfosecDns::find()->andWhere(['merchant_id' => $this->requireMerchantId($merchantId)]);

        $this->applyBackendDateRange($query, $filters);
        $this->applyTextFilters($query, $filters);
        $this->applyStatusFilters($query, $filters);
        $this->applyAreaFilters($query, $filters);

        return $query->orderBy(['id' => SORT_DESC]);
    }

    public function buildResultSyncQuery(int $merchantId, array $filters): ActiveQuery
    {
        $query = InfosecDns::find()->andWhere([
            'merchant_id' => $this->requireMerchantId($merchantId),
            'filter_status' => InfosecDnsStatus::FILTER_HANDLED,
            'status' => InfosecDnsStatus::STATUS_NORMAL,
        ]);

        if (!empty($filters['require_image'])) {
            $query->andWhere(['image_status' => InfosecDnsStatus::IMAGE_SUCCESS]);
        }

        $this->applySyncCursor($query, $filters);
        $this->applyAreaFilters($query, $filters);

        if (!empty($filters['limit_recent_days'])) {
            $this->applyCreatedDateWindow($query, (int)$filters['limit_recent_days']);
        }

        return $query->orderBy(['id' => SORT_ASC]);
    }

    public function defaultBackendDateRange(): array
    {
        $days = $this->backendDefaultRangeDays();
        $end = date('Y-m-d');
        $begin = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));

        return [$begin, $end];
    }

    public function normalizeLimit($value, int $default, int $max): ?int
    {
        if ($value === null || $value === '') {
            return max(1, min($default, $max));
        }

        if (!is_scalar($value) || !preg_match('/^\d+$/', (string)$value)) {
            return null;
        }

        $limit = (int)$value;
        if ($limit <= 0) {
            return null;
        }

        return min($limit, max(1, $max));
    }

    public function normalizeNonNegativeInteger($value): ?int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        if (!is_scalar($value) || !preg_match('/^\d+$/', (string)$value)) {
            return null;
        }

        return (int)$value;
    }

    public function normalizeDate($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (!is_scalar($value)) {
            return null;
        }

        $timestamp = strtotime((string)$value);
        if ($timestamp === false) {
            return null;
        }

        return date('Y-m-d', $timestamp);
    }

    private function applyBackendDateRange(ActiveQuery $query, array $filters): void
    {
        $begin = $this->firstDate($filters, ['date_begin', 'begin', 'start_date', 'check_date_start']);
        $end = $this->firstDate($filters, ['date_end', 'end', 'end_date', 'check_date_end']);

        if ($begin === null && $end === null) {
            [$begin, $end] = $this->defaultBackendDateRange();
        } elseif ($begin === null) {
            $begin = $end;
        } elseif ($end === null) {
            $end = $begin;
        }

        if ($begin > $end) {
            [$begin, $end] = [$end, $begin];
        }

        $query->andWhere([
            'or',
            ['between', 'check_date', $begin, $end],
            [
                'and',
                ['check_date' => null],
                ['between', 'created_time', $begin . ' 00:00:00', $end . ' 23:59:59'],
            ],
        ]);
    }

    private function applyCreatedDateWindow(ActiveQuery $query, int $days): void
    {
        $days = max(1, $days);
        $end = date('Y-m-d');
        $begin = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));

        $query->andWhere([
            'or',
            ['between', 'check_date', $begin, $end],
            [
                'and',
                ['check_date' => null],
                ['between', 'created_time', $begin . ' 00:00:00', $end . ' 23:59:59'],
            ],
        ]);
    }

    private function applySyncCursor(ActiveQuery $query, array $filters): void
    {
        $cursorId = (int)($filters['cursor_id'] ?? 0);
        if ($cursorId > 0) {
            $query->andWhere(['>', 'id', $cursorId]);
            return;
        }

        $thirdIdFrom = (int)($filters['third_id_from'] ?? 0);
        if ($thirdIdFrom > 0) {
            $query->andWhere(['>=', 'third_id', $thirdIdFrom]);
            return;
        }

        $query->andWhere(['>', 'id', 0]);
    }

    private function applyTextFilters(ActiveQuery $query, array $filters): void
    {
        $keyword = $this->trimScalar($filters['keyword'] ?? $filters['q'] ?? '');
        if ($keyword !== '') {
            $query->andWhere([
                'or',
                ['ip' => $keyword],
                ['third_id' => ctype_digit($keyword) ? (int)$keyword : -1],
                ['like', 'domain_list', $keyword],
                ['like', 'batch_no', $keyword],
            ]);
        }

        foreach (['ip', 'batch_no', 'dns_index'] as $field) {
            $value = $this->trimScalar($filters[$field] ?? '');
            if ($value !== '') {
                $query->andWhere([$field => $value]);
            }
        }

        $thirdId = $this->normalizeNonNegativeInteger($filters['third_id'] ?? null);
        if ($thirdId !== null && $thirdId > 0) {
            $query->andWhere(['third_id' => $thirdId]);
        }
    }

    private function applyStatusFilters(ActiveQuery $query, array $filters): void
    {
        foreach (['filter_status', 'status', 'is_export', 'image_status', 'reachable_status'] as $field) {
            if (!array_key_exists($field, $filters) || $filters[$field] === '') {
                continue;
            }

            $value = $this->normalizeNonNegativeOrSignedInteger($filters[$field]);
            if ($value !== null) {
                $query->andWhere([$field => $value]);
            }
        }
    }

    private function applyAreaFilters(ActiveQuery $query, array $filters): void
    {
        foreach (['province_name', 'city_name', 'isp'] as $field) {
            $value = $this->trimScalar($filters[$field] ?? '');
            if ($value !== '') {
                $query->andWhere([$field => $value]);
            }
        }
    }

    private function firstDate(array $filters, array $keys): ?string
    {
        foreach ($keys as $key) {
            $date = $this->normalizeDate($filters[$key] ?? null);
            if ($date !== null) {
                return $date;
            }
        }

        return null;
    }

    private function backendDefaultRangeDays(): int
    {
        return max(1, (int)(Yii::$app->params['infosecDns']['backendDefaultDateRangeDays'] ?? self::BACKEND_DEFAULT_RANGE_DAYS));
    }

    private function requireMerchantId(int $merchantId): int
    {
        return $merchantId > 0 ? $merchantId : -1;
    }

    private function trimScalar($value): string
    {
        if (!is_scalar($value)) {
            return '';
        }

        return trim((string)$value);
    }

    private function normalizeNonNegativeOrSignedInteger($value): ?int
    {
        if (!is_scalar($value) || !preg_match('/^-?\d+$/', (string)$value)) {
            return null;
        }

        return (int)$value;
    }
}
