<?php

namespace app\common\services\infosec;

use app\common\models\infosec\InfosecDns;
use app\common\services\applog\AppLogService;
use Throwable;
use yii\db\IntegrityException;

class InfosecDnsReceiveService
{
    private InfosecDnsPayloadService $payloadService;

    public function __construct(?InfosecDnsPayloadService $payloadService = null)
    {
        $this->payloadService = $payloadService ?? new InfosecDnsPayloadService();
    }

    public function receive($payload, int $merchantId, bool $allowFixtureStateFields = false): array
    {
        $normalized = $this->payloadService->normalize($payload, $merchantId, null, $allowFixtureStateFields);
        if (!$normalized['success']) {
            return [
                'success' => false,
                'code' => $normalized['code'],
                'message' => $normalized['message'],
                'data' => ['items' => []],
            ];
        }

        $results = [];
        foreach ($normalized['items'] as $item) {
            if (empty($item['success'])) {
                $results[] = $this->itemResult(false, $item['code'], $item['message'], [
                    'index' => $item['index'],
                    'third_id' => $item['third_id'] ?? null,
                ]);
                continue;
            }

            $results[] = $this->saveItem($item['data'], (int)$item['index'], $allowFixtureStateFields);
        }

        if (!$normalized['is_batch'] && isset($results[0])) {
            $result = $results[0];
            return [
                'success' => (bool)$result['success'],
                'code' => $result['code'],
                'message' => $result['message'],
                'data' => $result['data'],
            ];
        }

        $failed = array_values(array_filter($results, static fn($item): bool => empty($item['success'])));
        $success = count($results) - count($failed);

        return [
            'success' => $failed === [],
            'code' => $failed === [] ? 'OK' : ($success > 0 ? 'PARTIAL_FAILED' : 'PARAM_INVALID'),
            'message' => $failed === [] ? '批量接收成功。' : '批量接收存在失败项。',
            'data' => [
                'total' => count($results),
                'success_count' => $success,
                'failed_count' => count($failed),
                'items' => $results,
            ],
        ];
    }

    public function receiveWithAuth($payload, array $authContext): array
    {
        if (empty($authContext['success']) || (int)($authContext['merchant_id'] ?? 0) <= 0) {
            return [
                'success' => false,
                'code' => $authContext['code'] ?? 'AUTH_FAILED',
                'message' => $authContext['message'] ?? '鉴权失败。',
                'data' => [],
            ];
        }

        $allowFixtureStateFields = !empty($authContext['allow_fixture_state_fields']);

        return $this->receive($payload, (int)$authContext['merchant_id'], $allowFixtureStateFields);
    }

    private function saveItem(array $data, int $index, bool $allowFixtureStateFields = false): array
    {
        $merchantId = (int)$data['merchant_id'];
        $thirdId = (int)$data['third_id'];

        $existing = InfosecDns::findByMerchantThirdId($merchantId, $thirdId)->one();
        if ($existing instanceof InfosecDns) {
            return $this->duplicateResult($index, $thirdId, (int)$existing->id);
        }

        $model = new InfosecDns();
        foreach ($this->allowedSaveFields($allowFixtureStateFields) as $field) {
            if (array_key_exists($field, $data)) {
                $model->$field = $data[$field];
            }
        }
        if (array_key_exists('audit_image_url', $data) && $data['audit_image_url'] !== '') {
            $model->image_status = InfosecDnsStatus::IMAGE_SUCCESS;
        }

        $now = date('Y-m-d H:i:s');
        $model->created_time = $now;
        $model->updated_time = $now;

        try {
            if (!$model->save()) {
                return $this->itemResult(false, 'PARAM_INVALID', $this->firstModelError($model), [
                    'index' => $index,
                    'third_id' => $thirdId,
                ]);
            }

            return $this->itemResult(true, 'OK', '接收成功。', [
                'index' => $index,
                'id' => (int)$model->id,
                'third_id' => $thirdId,
            ]);
        } catch (IntegrityException $e) {
            $existing = InfosecDns::findByMerchantThirdId($merchantId, $thirdId)->one();
            if ($existing instanceof InfosecDns) {
                return $this->duplicateResult($index, $thirdId, (int)$existing->id);
            }

            $this->logFailure('INTEGRITY_ERROR', $e, $merchantId, [
                'index' => $index,
                'third_id' => $thirdId,
                'unique_index' => 'uk_infosec_dns_merchant_third',
            ]);

            return $this->itemResult(false, 'SERVER_ERROR', '数据写入失败。', [
                'index' => $index,
                'third_id' => $thirdId,
            ]);
        } catch (Throwable $e) {
            $this->logFailure('SERVER_ERROR', $e, $merchantId, [
                'index' => $index,
                'third_id' => $thirdId,
            ]);

            return $this->itemResult(false, 'SERVER_ERROR', '服务端处理失败。', [
                'index' => $index,
                'third_id' => $thirdId,
            ]);
        }
    }

    private function duplicateResult(int $index, int $thirdId, int $id): array
    {
        return $this->itemResult(true, 'DUPLICATE', '当前记录已经入库，无需再次入库。', [
            'index' => $index,
            'id' => $id,
            'third_id' => $thirdId,
        ]);
    }

    private function allowedSaveFields(bool $includeFixtureStateFields = false): array
    {
        $fields = [
            'merchant_id',
            'third_id',
            'dns_index',
            'batch_no',
            'check_date',
            'ip',
            'ip_type',
            'province_name',
            'city_name',
            'isp',
            'is_basis',
            'is_active',
            'port_active_num',
            'port_active_list',
            'domain_num',
            'domain_list',
            'is_cdn',
            'is_cloud',
            'reachable_status',
            'audit_image_url',
            'note',
        ];

        return $includeFixtureStateFields
            ? array_merge($fields, $this->fixtureStateSaveFields())
            : $fields;
    }

    private function fixtureStateSaveFields(): array
    {
        return [
            'is_export',
            'filter_status',
            'status',
        ];
    }

    private function itemResult(bool $success, string $code, string $message, array $data): array
    {
        return [
            'success' => $success,
            'code' => $code,
            'message' => $message,
            'data' => $data,
        ];
    }

    private function firstModelError(InfosecDns $model): string
    {
        $errors = $model->getFirstErrors();
        if ($errors === []) {
            return '参数校验失败。';
        }

        return (string)reset($errors);
    }

    private function logFailure(string $code, Throwable $e, int $merchantId, array $context): void
    {
        AppLogService::addErrLog('infosec_dns_receive', AppLogService::stableJson([
            'code' => $code,
            'message' => $e->getMessage(),
            'context' => AppLogService::filterSensitive($context),
        ], 3000), $merchantId);
    }
}
