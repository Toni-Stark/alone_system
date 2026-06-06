<?php

namespace app\common\services\infosec;

use app\common\services\applog\AppLogService;
use Throwable;

class InfosecDnsPayloadService
{
    private const MAX_ITEMS = 100;

    private const FIELD_ALIASES = [
        'third_id' => ['third_id', 'thirdId', 'external_id', 'externalId', 'out_id', 'outId', 'data_id', 'dataId', 'log_id', 'logId', 'id'],
        'dns_index' => ['dns_index', 'dnsIndex', 'dns_no', 'dnsNo', 'dns_doc_no', 'dnsDocNo', 'dns_doc_id', 'dnsDocId', 'index'],
        'batch_no' => ['batch_no', 'batchNo', 'batch', 'batch_id', 'batchId'],
        'check_date' => ['check_date', 'checkDate', 'check_time', 'checkTime', 'found_date', 'foundDate', 'discovery_date', 'discoveryDate', 'date'],
        'ip' => ['ip', 'ip_addr', 'ipAddr', 'ip_address', 'ipAddress'],
        'ip_type' => ['ip_type', 'ipType', 'ip_version', 'ipVersion'],
        'province_name' => ['province_name', 'provinceName', 'province', 'province_text', 'provinceText'],
        'city_name' => ['city_name', 'cityName', 'city', 'city_text', 'cityText'],
        'isp' => ['isp', 'operator', 'carrier', 'net_operator', 'netOperator'],
        'is_basis' => ['is_basis', 'isBasis', 'basis', 'basis_hit', 'basisHit'],
        'is_active' => ['is_active', 'isActive', 'active', 'active_hit', 'activeHit'],
        'port_active_num' => ['port_active_num', 'portActiveNum', 'port_num', 'portNum', 'ports_num', 'portsNum'],
        'port_active_list' => ['port_active_list', 'portActiveList', 'port_list', 'portList', 'ports', 'port', 'port_active', 'portActive'],
        'domain_num' => ['domain_num', 'domainNum', 'domains_num', 'domainsNum'],
        'domain_list' => ['domain_list', 'domainList', 'domains', 'domain', 'domain_name', 'domainName', 'url', 'urls'],
        'is_cdn' => ['is_cdn', 'isCdn', 'cdn'],
        'is_cloud' => ['is_cloud', 'isCloud', 'cloud'],
        'reachable_status' => ['reachable_status', 'reachableStatus', 'reachable', 'is_reachable', 'isReachable'],
        'audit_image_url' => ['upload_img', 'uploadImg', 'upload_image', 'uploadImage', 'audit_image_url', 'auditImageUrl', 'image_url', 'imageUrl', 'screenshot_url', 'screenshotUrl'],
        'note' => ['note', 'remark', 'memo', 'description', 'desc'],
    ];

    private const FIXTURE_STATE_FIELD_ALIASES = [
        'is_export' => ['is_export', 'isExport', 'export_status', 'exportStatus'],
        'filter_status' => ['filter_status', 'filterStatus'],
        'status' => ['status', 'business_status', 'businessStatus'],
    ];

    private const STRING_LIMITS = [
        'dns_index' => 64,
        'batch_no' => 64,
        'ip' => 64,
        'province_name' => 64,
        'city_name' => 64,
        'isp' => 32,
        'port_active_list' => 500,
        'domain_list' => 1000,
        'audit_image_url' => 1000,
        'note' => 2000,
    ];

    private const INTEGER_FIELDS = [
        'third_id',
        'ip_type',
        'port_active_num',
        'domain_num',
        'is_basis',
        'is_active',
        'is_cdn',
        'is_cloud',
        'reachable_status',
    ];

    private const BOOLEAN_FIELDS = [
        'is_basis',
        'is_active',
        'is_cdn',
        'is_cloud',
        'reachable_status',
    ];

    public function normalize($payload, int $merchantId, ?int $maxItems = null, bool $fixtureMode = false): array
    {
        if ($merchantId <= 0) {
            return $this->failure('PARAM_INVALID', '商户上下文不能为空。');
        }

        $data = $this->extractData($payload);
        if (!$data['success']) {
            return $data;
        }

        $items = $data['items'];
        $limit = max(1, $maxItems ?? $this->batchLimit());
        if (count($items) > $limit) {
            return $this->failure('PARAM_INVALID', '单次接收数据量不能超过 ' . $limit . ' 条。');
        }

        $results = [];
        foreach ($items as $index => $item) {
            $results[] = $this->normalizeItem($item, $merchantId, (int)$index, $fixtureMode);
        }

        return [
            'success' => true,
            'code' => 'OK',
            'message' => 'payload 解析完成。',
            'is_batch' => $data['is_batch'],
            'items' => $results,
        ];
    }

    public function normalizeItem($item, int $merchantId, int $index = 0, bool $fixtureMode = false): array
    {
        if (!is_array($item)) {
            return [
                'success' => false,
                'code' => 'PARAM_INVALID',
                'message' => '单条数据必须是对象。',
                'index' => $index,
                'data' => [],
            ];
        }

        $source = $this->normalizeKeys($item);
        $data = ['merchant_id' => $merchantId];
        $errors = [];

        foreach (self::FIELD_ALIASES as $field => $aliases) {
            $found = $this->findAliasValue($source, $aliases);
            if (!$found['exists']) {
                continue;
            }

            $value = $found['value'];
            if (in_array($field, self::INTEGER_FIELDS, true)) {
                $converted = in_array($field, self::BOOLEAN_FIELDS, true)
                    ? $this->normalizeBoolean($value)
                    : $this->normalizeInteger($value);
                if ($converted === null) {
                    $errors[] = $field . ' 格式非法';
                    continue;
                }
                $data[$field] = $converted;
            } elseif ($field === 'check_date') {
                $date = $this->normalizeDate($value);
                if ($date === null) {
                    $errors[] = 'check_date 格式非法';
                    continue;
                }
                $data[$field] = $date;
            } else {
                $text = $this->normalizeText($value);
                if (isset(self::STRING_LIMITS[$field]) && $this->stringLength($text) > self::STRING_LIMITS[$field]) {
                    $errors[] = $field . ' 长度不能超过 ' . self::STRING_LIMITS[$field];
                    continue;
                }
                $data[$field] = $text;
            }
        }

        if ($fixtureMode) {
            foreach (self::FIXTURE_STATE_FIELD_ALIASES as $field => $aliases) {
                $found = $this->findAliasValue($source, $aliases);
                if (!$found['exists']) {
                    continue;
                }

                $converted = $this->normalizeSignedInteger($found['value']);
                if ($converted === null || !$this->isAllowedFixtureState($field, $converted)) {
                    $errors[] = $field . ' 不在允许范围';
                    continue;
                }

                $data[$field] = $converted;
            }
        }

        if (!isset($data['third_id']) || (int)$data['third_id'] <= 0) {
            $errors[] = 'third_id 不能为空';
        }

        if (!empty($data['ip']) && filter_var($data['ip'], FILTER_VALIDATE_IP) === false) {
            $errors[] = 'ip 格式非法';
        }

        if (empty($data['ip']) && empty($data['domain_list'])) {
            $errors[] = 'IP 和域名明细至少填写一项';
        }

        if (!isset($data['ip_type']) && !empty($data['ip'])) {
            $data['ip_type'] = $this->detectIpType($data['ip']);
        }

        if (isset($data['ip_type']) && !in_array((int)$data['ip_type'], InfosecDnsStatus::ipTypeOptions(), true)) {
            $errors[] = 'ip_type 不在允许范围';
        }

        if (isset($data['port_active_list']) && !isset($data['port_active_num'])) {
            $data['port_active_num'] = $this->countSeparatedValues($data['port_active_list']);
        }

        if (isset($data['domain_list']) && !isset($data['domain_num'])) {
            $data['domain_num'] = $this->countSeparatedValues($data['domain_list']);
        }

        if ($errors !== []) {
            return [
                'success' => false,
                'code' => 'PARAM_INVALID',
                'message' => implode('；', array_values(array_unique($errors))),
                'index' => $index,
                'third_id' => isset($data['third_id']) ? (int)$data['third_id'] : null,
                'data' => AppLogService::filterSensitive($data),
            ];
        }

        return [
            'success' => true,
            'code' => 'OK',
            'message' => 'payload 归一化成功。',
            'index' => $index,
            'third_id' => (int)$data['third_id'],
            'data' => $data,
        ];
    }

    private function extractData($payload): array
    {
        if (is_string($payload)) {
            $payload = trim($payload);
            if ($payload === '') {
                return $this->failure('REQUEST_INVALID', '请求体不能为空。');
            }

            $decoded = json_decode($payload, true);
            if (!is_array($decoded)) {
                return $this->failure('REQUEST_INVALID', '请求体 JSON 格式非法。');
            }
            $payload = $decoded;
        }

        if (!is_array($payload)) {
            return $this->failure('REQUEST_INVALID', '请求数据必须是 JSON 对象或数组。');
        }

        if (array_key_exists('data', $payload)) {
            $payload = $payload['data'];
            if (is_string($payload)) {
                $decoded = json_decode($payload, true);
                if (!is_array($decoded)) {
                    return $this->failure('REQUEST_INVALID', 'data 参数 JSON 格式非法。');
                }
                $payload = $decoded;
            }
        }

        if (!is_array($payload) || $payload === []) {
            return $this->failure('PARAM_INVALID', '缺少数据主体。');
        }

        $isBatch = $this->isList($payload);
        return [
            'success' => true,
            'code' => 'OK',
            'message' => '',
            'is_batch' => $isBatch,
            'items' => $isBatch ? array_values($payload) : [$payload],
        ];
    }

    private function normalizeKeys(array $item): array
    {
        $normalized = [];
        foreach ($item as $key => $value) {
            $normalized[$this->canonicalKey((string)$key)] = $value;
        }

        return $normalized;
    }

    private function findAliasValue(array $source, array $aliases): array
    {
        foreach ($aliases as $alias) {
            $key = $this->canonicalKey($alias);
            if (array_key_exists($key, $source)) {
                return ['exists' => true, 'value' => $source[$key]];
            }
        }

        return ['exists' => false, 'value' => null];
    }

    private function canonicalKey(string $key): string
    {
        $key = preg_replace('/([a-z])([A-Z])/', '$1_$2', $key);
        $key = strtolower((string)$key);

        return preg_replace('/[^a-z0-9]+/', '_', trim($key, '_'));
    }

    private function normalizeText($value): string
    {
        if (is_array($value)) {
            $parts = [];
            array_walk_recursive($value, static function ($item) use (&$parts): void {
                if ($item !== null && $item !== '') {
                    $parts[] = trim((string)$item);
                }
            });

            return implode('|', array_values(array_filter($parts, static fn($item): bool => $item !== '')));
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        return trim((string)$value);
    }

    private function normalizeInteger($value): ?int
    {
        if (is_int($value)) {
            return $value >= 0 ? $value : null;
        }

        if (is_float($value)) {
            return $value >= 0 && floor($value) === $value ? (int)$value : null;
        }

        $value = trim((string)$value);
        if ($value === '' || preg_match('/^\d+$/', $value) !== 1) {
            return null;
        }

        return (int)$value;
    }

    private function normalizeSignedInteger($value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_float($value)) {
            return floor($value) === $value ? (int)$value : null;
        }

        $value = trim((string)$value);
        if ($value === '' || preg_match('/^-?\d+$/', $value) !== 1) {
            return null;
        }

        return (int)$value;
    }

    private function isAllowedFixtureState(string $field, int $value): bool
    {
        if ($field === 'is_export') {
            return in_array($value, InfosecDnsStatus::exportStatusOptions(), true);
        }

        if ($field === 'filter_status') {
            return in_array($value, InfosecDnsStatus::filterStatusOptions(), true);
        }

        if ($field === 'status') {
            return in_array($value, InfosecDnsStatus::statusOptions(), true);
        }

        return false;
    }

    private function normalizeBoolean($value): ?int
    {
        if (is_bool($value)) {
            return $value ? InfosecDnsStatus::BOOLEAN_YES : InfosecDnsStatus::BOOLEAN_NO;
        }

        if (is_int($value)) {
            return in_array($value, InfosecDnsStatus::booleanOptions(), true) ? $value : null;
        }

        $value = strtolower(trim((string)$value));
        if ($value === '') {
            return null;
        }

        if (in_array($value, ['1', 'true', 'yes', 'y', 'on', '是'], true)) {
            return InfosecDnsStatus::BOOLEAN_YES;
        }

        if (in_array($value, ['0', 'false', 'no', 'n', 'off', '否'], true)) {
            return InfosecDnsStatus::BOOLEAN_NO;
        }

        return null;
    }

    private function normalizeDate($value): ?string
    {
        if (is_int($value) || (is_string($value) && preg_match('/^\d{10}$/', trim($value)) === 1)) {
            return date('Y-m-d', (int)$value);
        }

        $value = trim((string)$value);
        if ($value === '') {
            return null;
        }

        if (preg_match('/^\d{4}[-\/]\d{1,2}[-\/]\d{1,2}/', $value) !== 1) {
            return null;
        }

        try {
            $timestamp = strtotime($value);
            if ($timestamp === false) {
                return null;
            }

            return date('Y-m-d', $timestamp);
        } catch (Throwable $e) {
            return null;
        }
    }

    private function detectIpType(string $ip): int
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            return InfosecDnsStatus::IP_TYPE_V4;
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
            return InfosecDnsStatus::IP_TYPE_V6;
        }

        return InfosecDnsStatus::IP_TYPE_UNKNOWN;
    }

    private function countSeparatedValues(string $value): int
    {
        $parts = preg_split('/[|,;\s]+/', trim($value), -1, PREG_SPLIT_NO_EMPTY);

        return is_array($parts) ? count($parts) : 0;
    }

    private function stringLength(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    }

    private function batchLimit(): int
    {
        try {
            return max(1, (int)(\Yii::$app->params['infosecApi']['receiveBatchLimit'] ?? self::MAX_ITEMS));
        } catch (Throwable $e) {
            return self::MAX_ITEMS;
        }
    }

    private function isList(array $value): bool
    {
        return array_keys($value) === range(0, count($value) - 1);
    }

    private function failure(string $code, string $message): array
    {
        return [
            'success' => false,
            'code' => $code,
            'message' => $message,
            'is_batch' => false,
            'items' => [],
        ];
    }
}
