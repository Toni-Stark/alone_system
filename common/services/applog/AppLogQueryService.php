<?php

namespace app\common\services\applog;

use app\common\models\applog\AppAccessLog;
use app\common\models\applog\AppErrLogs;
use yii\db\ActiveQuery;

class AppLogQueryService
{
    private const DEFAULT_RANGE_DAYS = 7;

    public function buildAccessLogQuery(array $filters, int $merchantId): ActiveQuery
    {
        $query = AppAccessLog::find()->andWhere([
            'merchant_id' => $this->requireMerchantId($merchantId),
        ]);

        $this->applyCreatedTimeRange($query, $filters);
        $this->applyIntegerFilters($query, $filters, ['id', 'app_id', 'staff_id']);
        $this->applyTextFilters($query, $filters, [
            'staff_name',
            'referer_url',
            'target_url',
            'query_params',
            'ua',
            'ip',
            'ip_desc',
            'note',
        ]);
        $this->applyKeywordFilter($query, $filters, [
            'staff_name',
            'referer_url',
            'target_url',
            'query_params',
            'ua',
            'ip',
            'ip_desc',
            'note',
        ]);

        return $query->orderBy(['id' => SORT_DESC]);
    }

    public function buildErrorLogQuery(array $filters, int $merchantId): ActiveQuery
    {
        $query = AppErrLogs::find()->andWhere([
            'merchant_id' => $this->requireMerchantId($merchantId),
        ]);

        $this->applyCreatedTimeRange($query, $filters);
        $this->applyIntegerFilters($query, $filters, ['id']);
        $this->applyTextFilters($query, $filters, [
            'app_name',
            'request_uri',
            'referer',
            'content',
            'ip',
            'ua',
            'cookies',
        ]);
        $this->applyKeywordFilter($query, $filters, [
            'app_name',
            'request_uri',
            'referer',
            'content',
            'ip',
            'ua',
            'cookies',
        ]);

        return $query->orderBy(['id' => SORT_DESC]);
    }

    public function defaultDateRange(): array
    {
        $end = date('Y-m-d');
        $begin = date('Y-m-d', strtotime('-' . (self::DEFAULT_RANGE_DAYS - 1) . ' days'));

        return [$begin, $end];
    }

    public function normalizeNonNegativeInteger($value): ?int
    {
        if ($value === null || $value === '') {
            return null;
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

    public function normalizeScalarString($value): string
    {
        if (!is_scalar($value)) {
            return '';
        }

        return trim((string)$value);
    }

    private function applyCreatedTimeRange(ActiveQuery $query, array $filters): void
    {
        $begin = $this->firstDate($filters, [
            'date_begin',
            'begin',
            'start_date',
            'created_begin',
            'created_start',
            'created_time_begin',
        ]);
        $end = $this->firstDate($filters, [
            'date_end',
            'end',
            'end_date',
            'created_end',
            'created_finish',
            'created_time_end',
        ]);

        if ($begin === null && $end === null) {
            [$begin, $end] = $this->defaultDateRange();
        } elseif ($begin === null) {
            $begin = $end;
        } elseif ($end === null) {
            $end = $begin;
        }

        if ($begin > $end) {
            [$begin, $end] = [$end, $begin];
        }

        $query->andWhere(['between', 'created_time', $begin . ' 00:00:00', $end . ' 23:59:59']);
    }

    private function applyIntegerFilters(ActiveQuery $query, array $filters, array $fields): void
    {
        foreach ($fields as $field) {
            $value = $this->normalizeNonNegativeInteger($filters[$field] ?? null);
            if ($value !== null) {
                $query->andWhere([$field => $value]);
            }
        }
    }

    private function applyTextFilters(ActiveQuery $query, array $filters, array $fields): void
    {
        foreach ($fields as $field) {
            $value = $this->normalizeScalarString($filters[$field] ?? '');
            if ($value !== '') {
                $query->andWhere(['like', $field, $value]);
            }
        }
    }

    private function applyKeywordFilter(ActiveQuery $query, array $filters, array $fields): void
    {
        $keyword = $this->normalizeScalarString($filters['keyword'] ?? $filters['q'] ?? '');
        if ($keyword === '') {
            return;
        }

        $condition = ['or'];
        foreach ($fields as $field) {
            $condition[] = ['like', $field, $keyword];
        }

        $query->andWhere($condition);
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

    private function requireMerchantId(int $merchantId): int
    {
        return $merchantId > 0 ? $merchantId : -1;
    }
}
