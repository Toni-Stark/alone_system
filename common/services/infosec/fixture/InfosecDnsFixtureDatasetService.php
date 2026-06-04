<?php

namespace app\common\services\infosec\fixture;

use app\common\services\infosec\InfosecDnsStatus;
use InvalidArgumentException;

class InfosecDnsFixtureDatasetService
{
    public const PROFILE_BASE = 'base';

    private const MERCHANT_A_ID = 25001;
    private const MERCHANT_B_ID = 25002;
    private const MERCHANT_A_THIRD_ID_START = 25000001;
    private const MERCHANT_B_THIRD_ID_START = 25010001;
    private const BATCH_PREFIX = 'V25-LC';
    private const DEFAULT_DATE_WINDOW_DAYS = 7;

    public function getSamples(string $profile = self::PROFILE_BASE): array
    {
        $this->assertProfile($profile);

        [$begin, $end] = $this->defaultDateWindow();
        $today = $end;
        $recent = date('Y-m-d', strtotime($end . ' -2 days'));
        $old = date('Y-m-d', strtotime($begin . ' -1 day'));
        $older = date('Y-m-d', strtotime($begin . ' -4 days'));

        return [
            [
                'merchant_id' => self::MERCHANT_A_ID,
                'third_id' => self::MERCHANT_A_THIRD_ID_START,
                'dns_index' => 'V25-LC-A-001',
                'batch_no' => 'V25-LC-202606-A',
                'check_date' => $today,
                'ip' => '203.0.113.10',
                'ip_type' => InfosecDnsStatus::IP_TYPE_V4,
                'province_name' => '浙江省',
                'city_name' => '杭州市',
                'isp' => '电信',
                'is_basis' => InfosecDnsStatus::BOOLEAN_YES,
                'is_active' => InfosecDnsStatus::BOOLEAN_YES,
                'port_active_num' => 2,
                'port_active_list' => '80|443',
                'domain_num' => 2,
                'domain_list' => 'https://safe-v25.example.test|plain-v25.example.test',
                'is_cdn' => InfosecDnsStatus::BOOLEAN_NO,
                'is_cloud' => InfosecDnsStatus::BOOLEAN_NO,
                'is_export' => InfosecDnsStatus::EXPORT_NO,
                'filter_status' => InfosecDnsStatus::FILTER_PENDING,
                'reachable_status' => InfosecDnsStatus::REACHABLE_YES,
                'image_status' => InfosecDnsStatus::IMAGE_SUCCESS,
                'status' => InfosecDnsStatus::STATUS_NORMAL,
                'note' => 'v2.5 fixture: list/filter/batch-open',
                'purpose' => '商户 A 默认日期窗口内、IPv4、多端口、https 与无协议域名、未导出、待处理、正常状态。',
            ],
            [
                'merchant_id' => self::MERCHANT_A_ID,
                'third_id' => self::MERCHANT_A_THIRD_ID_START + 1,
                'dns_index' => 'V25-LC-A-002',
                'batch_no' => '',
                'check_date' => null,
                'ip' => '',
                'ip_type' => InfosecDnsStatus::IP_TYPE_UNKNOWN,
                'province_name' => '江苏省',
                'city_name' => '苏州市',
                'isp' => '联通',
                'is_basis' => InfosecDnsStatus::BOOLEAN_NO,
                'is_active' => InfosecDnsStatus::BOOLEAN_NO,
                'port_active_num' => 0,
                'port_active_list' => '',
                'domain_num' => 3,
                'domain_list' => 'javascript:alert(1)|file:///tmp/a|invalid url',
                'is_cdn' => InfosecDnsStatus::BOOLEAN_NO,
                'is_cloud' => InfosecDnsStatus::BOOLEAN_NO,
                'is_export' => InfosecDnsStatus::EXPORT_YES,
                'filter_status' => InfosecDnsStatus::FILTER_ROBOT_PENDING,
                'reachable_status' => InfosecDnsStatus::REACHABLE_UNKNOWN,
                'image_status' => InfosecDnsStatus::IMAGE_PENDING,
                'status' => InfosecDnsStatus::STATUS_DISCARDED,
                'note' => 'v2.5 fixture: unsafe-url-empty-batch',
                'purpose' => '商户 A 空批次、无 IP、未知 IP 类型、空端口、危险协议和无效 URL，验证不可打开链接与已导出废弃状态。',
            ],
            [
                'merchant_id' => self::MERCHANT_A_ID,
                'third_id' => self::MERCHANT_A_THIRD_ID_START + 2,
                'dns_index' => 'V25-LC-A-003',
                'batch_no' => 'V25-LC-202606-B',
                'check_date' => $old,
                'ip' => '2001:db8:25::3',
                'ip_type' => InfosecDnsStatus::IP_TYPE_V6,
                'province_name' => '浙江省',
                'city_name' => '宁波市',
                'isp' => '移动',
                'is_basis' => InfosecDnsStatus::BOOLEAN_YES,
                'is_active' => InfosecDnsStatus::BOOLEAN_NO,
                'port_active_num' => 1,
                'port_active_list' => '8080',
                'domain_num' => 1,
                'domain_list' => 'http://ipv6-v25.example.test',
                'is_cdn' => InfosecDnsStatus::BOOLEAN_YES,
                'is_cloud' => InfosecDnsStatus::BOOLEAN_NO,
                'is_export' => InfosecDnsStatus::EXPORT_NO,
                'filter_status' => InfosecDnsStatus::FILTER_FAILED,
                'reachable_status' => InfosecDnsStatus::REACHABLE_UNKNOWN,
                'image_status' => InfosecDnsStatus::IMAGE_FAILED,
                'status' => InfosecDnsStatus::STATUS_DELETED,
                'note' => 'v2.5 fixture: outside-default-date-window',
                'purpose' => '商户 A 默认日期窗口外、IPv6、单端口、http 域名、处理失败和人工删除状态。',
            ],
            [
                'merchant_id' => self::MERCHANT_A_ID,
                'third_id' => self::MERCHANT_A_THIRD_ID_START + 3,
                'dns_index' => 'V25-LC-A-004',
                'batch_no' => 'V25-LC-202606-C',
                'check_date' => $recent,
                'ip' => '198.51.100.24',
                'ip_type' => InfosecDnsStatus::IP_TYPE_V4,
                'province_name' => '广东省',
                'city_name' => '广州市',
                'isp' => '',
                'is_basis' => InfosecDnsStatus::BOOLEAN_NO,
                'is_active' => InfosecDnsStatus::BOOLEAN_YES,
                'port_active_num' => 0,
                'port_active_list' => '',
                'domain_num' => 0,
                'domain_list' => '',
                'is_cdn' => InfosecDnsStatus::BOOLEAN_NO,
                'is_cloud' => InfosecDnsStatus::BOOLEAN_YES,
                'is_export' => InfosecDnsStatus::EXPORT_YES,
                'filter_status' => InfosecDnsStatus::FILTER_HANDLED,
                'reachable_status' => InfosecDnsStatus::REACHABLE_YES,
                'image_status' => InfosecDnsStatus::IMAGE_SUCCESS,
                'status' => InfosecDnsStatus::STATUS_NORMAL,
                'note' => 'v2.5 fixture: no-domain-ip-only',
                'purpose' => '商户 A 无域名、仅 IP、空运营商、已处理和已导出状态，验证 IP 精确匹配与空值展示。',
            ],
            [
                'merchant_id' => self::MERCHANT_B_ID,
                'third_id' => self::MERCHANT_B_THIRD_ID_START,
                'dns_index' => 'V25-LC-B-001',
                'batch_no' => 'V25-LC-202606-A',
                'check_date' => $today,
                'ip' => '192.0.2.45',
                'ip_type' => InfosecDnsStatus::IP_TYPE_V4,
                'province_name' => '四川省',
                'city_name' => '成都市',
                'isp' => '电信',
                'is_basis' => InfosecDnsStatus::BOOLEAN_YES,
                'is_active' => InfosecDnsStatus::BOOLEAN_YES,
                'port_active_num' => 1,
                'port_active_list' => '443',
                'domain_num' => 1,
                'domain_list' => 'https://merchant-b-v25.example.test',
                'is_cdn' => InfosecDnsStatus::BOOLEAN_YES,
                'is_cloud' => InfosecDnsStatus::BOOLEAN_YES,
                'is_export' => InfosecDnsStatus::EXPORT_NO,
                'filter_status' => InfosecDnsStatus::FILTER_HANDLED,
                'reachable_status' => InfosecDnsStatus::REACHABLE_YES,
                'image_status' => InfosecDnsStatus::IMAGE_SUCCESS,
                'status' => InfosecDnsStatus::STATUS_NORMAL,
                'note' => 'v2.5 fixture: merchant-b-isolation',
                'purpose' => '商户 B 固定 third_id 区间、https 单域名、同批次跨商户隔离和已处理状态。',
            ],
            [
                'merchant_id' => self::MERCHANT_B_ID,
                'third_id' => self::MERCHANT_B_THIRD_ID_START + 1,
                'dns_index' => 'V25-LC-B-002',
                'batch_no' => '',
                'check_date' => $recent,
                'ip' => '2001:db8:25::12',
                'ip_type' => InfosecDnsStatus::IP_TYPE_V6,
                'province_name' => '广东省',
                'city_name' => '深圳市',
                'isp' => '其他',
                'is_basis' => InfosecDnsStatus::BOOLEAN_NO,
                'is_active' => InfosecDnsStatus::BOOLEAN_YES,
                'port_active_num' => 3,
                'port_active_list' => '22|80|8443',
                'domain_num' => 2,
                'domain_list' => 'multi-b-v25.example.test|https://multi-b-v25.example.test/path',
                'is_cdn' => InfosecDnsStatus::BOOLEAN_NO,
                'is_cloud' => InfosecDnsStatus::BOOLEAN_YES,
                'is_export' => InfosecDnsStatus::EXPORT_YES,
                'filter_status' => InfosecDnsStatus::FILTER_PENDING,
                'reachable_status' => InfosecDnsStatus::REACHABLE_UNKNOWN,
                'image_status' => InfosecDnsStatus::IMAGE_PENDING,
                'status' => InfosecDnsStatus::STATUS_DISCARDED,
                'note' => 'v2.5 fixture: multi-port-multi-domain',
                'purpose' => '商户 B 空批次、多端口、多域名、无协议和 https 混合，验证批次空值和批量打开筛选。',
            ],
            [
                'merchant_id' => self::MERCHANT_B_ID,
                'third_id' => self::MERCHANT_B_THIRD_ID_START + 2,
                'dns_index' => 'V25-LC-B-003',
                'batch_no' => 'V25-LC-202606-D',
                'check_date' => $older,
                'ip' => '',
                'ip_type' => InfosecDnsStatus::IP_TYPE_UNKNOWN,
                'province_name' => '江苏省',
                'city_name' => '南京市',
                'isp' => '移动',
                'is_basis' => InfosecDnsStatus::BOOLEAN_YES,
                'is_active' => InfosecDnsStatus::BOOLEAN_NO,
                'port_active_num' => 0,
                'port_active_list' => '',
                'domain_num' => 1,
                'domain_list' => 'plain-outside-b-v25.example.test',
                'is_cdn' => InfosecDnsStatus::BOOLEAN_NO,
                'is_cloud' => InfosecDnsStatus::BOOLEAN_NO,
                'is_export' => InfosecDnsStatus::EXPORT_NO,
                'filter_status' => InfosecDnsStatus::FILTER_FAILED,
                'reachable_status' => InfosecDnsStatus::REACHABLE_UNKNOWN,
                'image_status' => InfosecDnsStatus::IMAGE_FAILED,
                'status' => InfosecDnsStatus::STATUS_DELETED,
                'note' => 'v2.5 fixture: merchant-b-outside-window',
                'purpose' => '商户 B 默认日期窗口外、无 IP、无协议域名、处理失败和人工删除状态。',
            ],
            [
                'merchant_id' => self::MERCHANT_B_ID,
                'third_id' => self::MERCHANT_B_THIRD_ID_START + 3,
                'dns_index' => 'V25-LC-B-004',
                'batch_no' => 'V25-LC-202606-E',
                'check_date' => $today,
                'ip' => '198.51.100.88',
                'ip_type' => InfosecDnsStatus::IP_TYPE_V4,
                'province_name' => '浙江省',
                'city_name' => '杭州市',
                'isp' => '联通',
                'is_basis' => InfosecDnsStatus::BOOLEAN_NO,
                'is_active' => InfosecDnsStatus::BOOLEAN_NO,
                'port_active_num' => 1,
                'port_active_list' => '53',
                'domain_num' => 1,
                'domain_list' => 'ftp://legacy-b-v25.example.test',
                'is_cdn' => InfosecDnsStatus::BOOLEAN_NO,
                'is_cloud' => InfosecDnsStatus::BOOLEAN_NO,
                'is_export' => InfosecDnsStatus::EXPORT_YES,
                'filter_status' => InfosecDnsStatus::FILTER_ROBOT_PENDING,
                'reachable_status' => InfosecDnsStatus::REACHABLE_UNKNOWN,
                'image_status' => InfosecDnsStatus::IMAGE_PENDING,
                'status' => InfosecDnsStatus::STATUS_NORMAL,
                'note' => 'v2.5 fixture: unsafe-non-http-protocol',
                'purpose' => '商户 B 非 http/https 协议、单端口和机器人待判定状态，验证危险协议不可点击处理。',
            ],
        ];
    }

    public function groupByMerchant(string $profile = self::PROFILE_BASE): array
    {
        $groups = [];
        foreach ($this->getSamples($profile) as $sample) {
            $merchantId = (int)$sample['merchant_id'];
            $groups[$merchantId][] = $sample;
        }

        ksort($groups);

        return $groups;
    }

    public function payloads(string $profile = self::PROFILE_BASE): array
    {
        return array_map([$this, 'sampleToPayload'], $this->getSamples($profile));
    }

    public function payloadsByMerchant(string $profile = self::PROFILE_BASE): array
    {
        $groups = [];
        foreach ($this->groupByMerchant($profile) as $merchantId => $samples) {
            $groups[$merchantId] = array_map([$this, 'sampleToPayload'], $samples);
        }

        return $groups;
    }

    public function coverageSummary(string $profile = self::PROFILE_BASE): array
    {
        $samples = $this->getSamples($profile);
        [$begin, $end] = $this->defaultDateWindow();

        $summary = [
            'profile' => $profile,
            'sample_count' => count($samples),
            'merchant_count' => 0,
            'merchants' => [],
            'isp' => [],
            'province_city' => [],
            'batch' => [
                'values' => [],
                'has_empty' => false,
                'prefix' => self::BATCH_PREFIX,
            ],
            'ip_type' => [],
            'ports' => [
                'empty' => 0,
                'single' => 0,
                'multiple' => 0,
            ],
            'domains' => [
                'none' => 0,
                'single' => 0,
                'multiple' => 0,
                'without_protocol' => 0,
                'http' => 0,
                'https' => 0,
                'unsafe_protocol' => 0,
                'invalid_url' => 0,
            ],
            'export_status' => [],
            'filter_status' => [],
            'business_status' => [],
            'date_window' => [
                'begin' => $begin,
                'end' => $end,
                'inside' => 0,
                'outside' => 0,
                'null_check_date' => 0,
            ],
            'third_id_unique_by_merchant' => true,
        ];

        $merchantThirdIds = [];
        foreach ($samples as $sample) {
            $merchantId = (int)$sample['merchant_id'];
            $summary['merchants'][$merchantId] = $merchantId;
            $summary['isp'][(string)$sample['isp']] = (string)$sample['isp'];
            $summary['province_city'][$sample['province_name'] . '/' . $sample['city_name']] = [
                'province_name' => $sample['province_name'],
                'city_name' => $sample['city_name'],
            ];

            $batchNo = (string)$sample['batch_no'];
            if ($batchNo === '') {
                $summary['batch']['has_empty'] = true;
            } else {
                $summary['batch']['values'][$batchNo] = $batchNo;
            }

            $summary['ip_type'][(int)$sample['ip_type']] = (int)$sample['ip_type'];
            $summary['export_status'][(int)$sample['is_export']] = (int)$sample['is_export'];
            $summary['filter_status'][(int)$sample['filter_status']] = (int)$sample['filter_status'];
            $summary['business_status'][(int)$sample['status']] = (int)$sample['status'];

            $portCount = (int)$sample['port_active_num'];
            if ($portCount <= 0) {
                $summary['ports']['empty']++;
            } elseif ($portCount === 1) {
                $summary['ports']['single']++;
            } else {
                $summary['ports']['multiple']++;
            }

            $this->addDomainCoverage((string)$sample['domain_list'], $summary['domains']);
            $this->addDateCoverage($sample['check_date'], $begin, $end, $summary['date_window']);

            $thirdId = (int)$sample['third_id'];
            if (isset($merchantThirdIds[$merchantId][$thirdId])) {
                $summary['third_id_unique_by_merchant'] = false;
            }
            $merchantThirdIds[$merchantId][$thirdId] = true;
        }

        $summary['merchant_count'] = count($summary['merchants']);
        $summary['merchants'] = array_values($summary['merchants']);
        $summary['isp'] = array_values($summary['isp']);
        $summary['province_city'] = array_values($summary['province_city']);
        $summary['batch']['values'] = array_values($summary['batch']['values']);
        $summary['ip_type'] = array_values($summary['ip_type']);
        $summary['export_status'] = array_values($summary['export_status']);
        $summary['filter_status'] = array_values($summary['filter_status']);
        $summary['business_status'] = array_values($summary['business_status']);
        sort($summary['ip_type']);
        sort($summary['export_status']);
        sort($summary['filter_status']);
        sort($summary['business_status']);

        return $summary;
    }

    public function defaultDateWindow(): array
    {
        $end = date('Y-m-d');
        $begin = date('Y-m-d', strtotime('-' . (self::DEFAULT_DATE_WINDOW_DAYS - 1) . ' days'));

        return [$begin, $end];
    }

    public function sampleToPayload(array $sample): array
    {
        unset($sample['purpose'], $sample['merchant_id']);

        return $sample;
    }

    private function assertProfile(string $profile): void
    {
        if ($profile !== self::PROFILE_BASE) {
            throw new InvalidArgumentException('Unsupported infosec DNS fixture profile: ' . $profile);
        }
    }

    private function addDomainCoverage(string $domainList, array &$domains): void
    {
        $parts = preg_split('/[|,;]+/', trim($domainList), -1, PREG_SPLIT_NO_EMPTY);
        $parts = is_array($parts) ? $parts : [];
        $count = count($parts);

        if ($count === 0) {
            $domains['none']++;
            return;
        }

        if ($count === 1) {
            $domains['single']++;
        } else {
            $domains['multiple']++;
        }

        foreach ($parts as $domain) {
            $lower = strtolower($domain);
            if (str_starts_with($lower, 'http://')) {
                $domains['http']++;
            } elseif (str_starts_with($lower, 'https://')) {
                $domains['https']++;
            } elseif (preg_match('/^[a-z][a-z0-9+.-]*:/', $lower) === 1) {
                $domains['unsafe_protocol']++;
            } else {
                $domains['without_protocol']++;
                if (strpos($domain, ' ') !== false || filter_var('http://' . $domain, FILTER_VALIDATE_URL) === false) {
                    $domains['invalid_url']++;
                }
            }
        }
    }

    private function addDateCoverage($checkDate, string $begin, string $end, array &$dateWindow): void
    {
        if ($checkDate === null || $checkDate === '') {
            $dateWindow['null_check_date']++;
            $dateWindow['inside']++;
            return;
        }

        $date = date('Y-m-d', strtotime((string)$checkDate));
        if ($date >= $begin && $date <= $end) {
            $dateWindow['inside']++;
            return;
        }

        $dateWindow['outside']++;
    }
}
