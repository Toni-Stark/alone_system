<?php

namespace app\common\services\infosec;

use app\common\models\infosec\InfosecDns;
use Yii;
use yii\db\ActiveQuery;

class InfosecDnsQueryService
{
    private const BACKEND_DEFAULT_RANGE_DAYS = 7;
    private const FILTER_OPTION_LIMIT = 200;
    private const EMPTY_BATCH_NO_FILTER = '__batch_no_empty__';

    public function buildBackendQuery(array $filters, int $merchantId): ActiveQuery
    {
        $query = InfosecDns::find();
        $this->applyBackendMerchantScope($query, $merchantId);

        $this->applyBackendDateRange($query, $filters);
        $this->applyTextFilters($query, $filters);
        $this->applyStatusFilters($query, $filters);
        $this->applyAreaFilters($query, $filters);

        return $query->orderBy(['id' => SORT_DESC]);
    }

    public function buildBackendFilterOptions(array $filters, int $merchantId): array
    {
        $provinceName = $this->trimScalar($filters['province_name'] ?? '');

        return [
            'isp' => $this->distinctScalarOptions('isp', $filters, $merchantId),
            'province' => $this->distinctScalarOptions('province_name', $filters, $merchantId),
            'city' => $this->distinctScalarOptions('city_name', $filters, $merchantId, $provinceName === '' ? [] : [
                'province_name' => $provinceName,
            ]),
            'batch' => $this->distinctScalarOptions('batch_no', $filters, $merchantId, [], self::EMPTY_BATCH_NO_FILTER, '无批次'),
            'provinceCity' => $this->provinceCityOptions($filters, $merchantId),
            'status' => InfosecDnsStatus::statusMap(),
            'filterStatus' => InfosecDnsStatus::filterStatusMap(),
            'exportStatus' => InfosecDnsStatus::exportStatusMap(),
        ];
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
            $idKeyword = ctype_digit($keyword) ? (int)$keyword : null;
            $keywordConditions = [
                'or',
                ['ip' => $keyword],
                ['third_id' => ctype_digit($keyword) ? (int)$keyword : -1],
                ['like', 'domain_list', $keyword],
                ['like', 'batch_no', $keyword],
            ];

            if ($idKeyword !== null) {
                $keywordConditions[] = ['id' => $idKeyword];
            }

            $query->andWhere($keywordConditions);
        }

        foreach (['ip', 'dns_index'] as $field) {
            $value = $this->trimScalar($filters[$field] ?? '');
            if ($value !== '') {
                $query->andWhere([$field => $value]);
            }
        }

        $batchNo = $this->normalizeBatchNoFilter($filters['batch_no'] ?? '');
        if ($batchNo === '') {
            $query->andWhere(['batch_no' => '']);
        } elseif ($batchNo !== null) {
            $query->andWhere(['batch_no' => $batchNo]);
        }

        $thirdId = $this->normalizeNonNegativeInteger($filters['third_id'] ?? null);
        if ($thirdId !== null && $thirdId > 0) {
            $query->andWhere(['third_id' => $thirdId]);
        }
    }

    private function applyStatusFilters(ActiveQuery $query, array $filters): void
    {
        $status = $this->normalizeIntegerOption($filters['status'] ?? null, InfosecDnsStatus::statusOptions());
        if ($status !== null) {
            $query->andWhere(['status' => $status]);
        }

        $filterStatus = $this->normalizeIntegerOption($filters['filter_status'] ?? null, InfosecDnsStatus::filterStatusOptions());
        if ($filterStatus !== null) {
            $query->andWhere(['filter_status' => $filterStatus]);
        }

        $exportStatus = $this->normalizeIntegerOption($filters['is_export'] ?? null, InfosecDnsStatus::exportStatusOptions());
        if ($exportStatus !== null) {
            $query->andWhere(['is_export' => $exportStatus]);
        }

        foreach (['image_status', 'reachable_status'] as $field) {
            $value = $this->normalizeNonNegativeOrSignedInteger($filters[$field] ?? null);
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

    private function distinctScalarOptions(
        string $field,
        array $filters,
        int $merchantId,
        array $extraWhere = [],
        ?string $emptyOptionValue = null,
        ?string $emptyOptionLabel = null
    ): array
    {
        $query = InfosecDns::find()
            ->select([$field])
            ->distinct()
            ->orderBy([$field => SORT_ASC])
            ->limit(self::FILTER_OPTION_LIMIT);
        $this->applyBackendMerchantScope($query, $merchantId);

        if ($emptyOptionValue === null || $emptyOptionLabel === null) {
            $query->andWhere(['<>', $field, '']);
        }

        $this->applyBackendDateRange($query, $filters);
        foreach ($extraWhere as $extraField => $extraValue) {
            $value = $this->trimScalar($extraValue);
            if ($value !== '') {
                $query->andWhere([$extraField => $value]);
            }
        }

        $options = [];
        if ($emptyOptionValue !== null && $emptyOptionLabel !== null) {
            $options[$emptyOptionValue] = $emptyOptionLabel;
        }

        foreach ($query->column() as $value) {
            $value = $this->trimScalar($value);
            if ($value !== '') {
                $options[$value] = $value;
            }
        }

        return $options;
    }

    private function normalizeBatchNoFilter($value): ?string
    {
        $value = $this->trimScalar($value);
        if ($value === '') {
            return null;
        }

        if ($value === self::EMPTY_BATCH_NO_FILTER) {
            return '';
        }

        return $value;
    }

    private function provinceCityOptions(array $filters, int $merchantId): array
    {
        $query = InfosecDns::find()
            ->select(['province_name', 'city_name'])
            ->distinct()
            ->andWhere(['<>', 'province_name', ''])
            ->andWhere(['<>', 'city_name', ''])
            ->orderBy([
                'province_name' => SORT_ASC,
                'city_name' => SORT_ASC,
            ])
            ->limit(self::FILTER_OPTION_LIMIT * 5)
            ->asArray();
        $this->applyBackendMerchantScope($query, $merchantId);

        $this->applyBackendDateRange($query, $filters);

        $provinceCity = [];
        foreach ($query->all() as $row) {
            $province = $this->trimScalar($row['province_name'] ?? '');
            $city = $this->trimScalar($row['city_name'] ?? '');
            if ($province === '' || $city === '') {
                continue;
            }

            $provinceCity[$province][$city] = $city;
        }

        foreach ($provinceCity as $province => $cities) {
            $provinceCity[$province] = array_values($cities);
        }

        return $provinceCity;
    }

    private function requireMerchantId(int $merchantId): int
    {
        return $merchantId > 0 ? $merchantId : -1;
    }

    private function applyBackendMerchantScope(ActiveQuery $query, int $merchantId): void
    {
        if ($merchantId > 0) {
            $query->andWhere(['merchant_id' => $merchantId]);
        }
    }

    private function trimScalar($value): string
    {
        if (!is_scalar($value)) {
            return '';
        }

        return trim((string)$value);
    }

    private function normalizeIntegerOption($value, array $options): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $integer = $this->normalizeNonNegativeOrSignedInteger($value);
        if ($integer === null) {
            return null;
        }

        return in_array($integer, $options, true) ? $integer : null;
    }

    private function normalizeNonNegativeOrSignedInteger($value): ?int
    {
        if (!is_scalar($value) || !preg_match('/^-?\d+$/', (string)$value)) {
            return null;
        }

        return (int)$value;
    }
}
