<?php

namespace app\common\services\infosec;

use app\common\models\infosec\InfosecDns;
use app\common\services\applog\AppLogService;
use Throwable;

class InfosecDnsAuditHelperService
{
    private const MAX_REMARK_LENGTH = 500;
    private const MAX_NOTE_LENGTH = 2000;

    public function handle(array $params, int $merchantId, array $operator = []): array
    {
        if ($merchantId <= 0) {
            return $this->failure('PERMISSION_DENIED', '缺少有效商户上下文，不能写入 audit-helper 状态。');
        }

        $taskId = $this->normalizeTaskId($params['task_id'] ?? $params['id'] ?? null);
        if ($taskId <= 0) {
            return $this->failure('PARAM_INVALID', 'task_id 或 id 不能为空。');
        }

        $realIp = $this->trimScalar($params['real_ip'] ?? $params['ip'] ?? '');
        if ($realIp === '' || !$this->isValidIp($realIp)) {
            return $this->failure('PARAM_INVALID', 'ip 格式非法。');
        }

        $remark = AppLogService::truncate($this->trimScalar($params['remark'] ?? $params['note'] ?? ''), self::MAX_REMARK_LENGTH);

        try {
            $model = InfosecDns::find()->andWhere([
                'id' => $taskId,
                'merchant_id' => $merchantId,
            ])->one();

            if (!$model instanceof InfosecDns) {
                return $this->failure('NOT_FOUND', '任务不存在或不属于当前商户。', [
                    'task_id' => $taskId,
                    'merchant_id' => $merchantId,
                ]);
            }

            $decision = $this->auditHelperDecision((string)$model->ip, $realIp, (int)$model->filter_status, (int)$model->status);
            if (empty($decision['success'])) {
                return $this->failure($decision['code'], $decision['message'], [
                    'task_id' => (int)$model->id,
                    'filter_status' => (int)$model->filter_status,
                    'status' => (int)$model->status,
                ]);
            }

            $now = date('Y-m-d H:i:s');
            $model->filter_status = $decision['data']['filter_status'];
            $model->status = $decision['data']['status'];
            $result = $decision['data']['result'];
            $message = $decision['message'];

            $model->note = $this->appendNote((string)$model->note, [
                'source' => 'audit-helper',
                'result' => $result,
                'task_ip' => (string)$model->ip,
                'real_ip' => $realIp,
                'remark' => $remark,
                'time' => $now,
            ]);
            $model->updated_time = $now;

            if (!$model->save(false, ['filter_status', 'status', 'note', 'updated_time'])) {
                return $this->failure('SERVER_ERROR', '状态更新失败。', [
                    'task_id' => (int)$model->id,
                ]);
            }

            $this->logAudit('OK', $merchantId, $operator, [
                'task_id' => (int)$model->id,
                'merchant_id' => $merchantId,
                'task_ip' => (string)$model->ip,
                'real_ip' => $realIp,
                'filter_status' => (int)$model->filter_status,
                'status' => (int)$model->status,
                'remark' => $remark,
                'result' => $result,
            ]);

            return [
                'success' => true,
                'code' => 'OK',
                'message' => $message,
                'data' => [
                    'task_id' => (int)$model->id,
                    'id' => (int)$model->id,
                    'merchant_id' => $merchantId,
                    'ip' => (string)$model->ip,
                    'real_ip' => $realIp,
                    'filter_status' => (int)$model->filter_status,
                    'status' => (int)$model->status,
                ],
            ];
        } catch (Throwable $e) {
            $this->logAudit('SERVER_ERROR', $merchantId, $operator, [
                'task_id' => $taskId,
                'merchant_id' => $merchantId,
                'real_ip' => $realIp,
                'message' => $e->getMessage(),
            ]);

            return $this->failure('SERVER_ERROR', '服务端处理失败。');
        }
    }

    public function auditHelperDecision(string $taskIp, string $realIp, int $filterStatus, int $status): array
    {
        if (!$this->canChangeStatus($filterStatus, $status)) {
            return $this->failure('STATUS_NOT_MUTABLE', '当前任务状态不允许变更。', [
                'filter_status' => $filterStatus,
                'status' => $status,
            ]);
        }

        $matched = strcasecmp(trim($taskIp), trim($realIp)) === 0;
        if ($matched) {
            return [
                'success' => true,
                'code' => 'OK',
                'message' => '处理成功。',
                'data' => [
                    'matched' => true,
                    'result' => 'handled',
                    'filter_status' => InfosecDnsStatus::FILTER_HANDLED,
                    'status' => InfosecDnsStatus::STATUS_NORMAL,
                ],
            ];
        }

        return [
            'success' => true,
            'code' => 'OK',
            'message' => 'IP 不一致，已标记处理失败并废弃。',
            'data' => [
                'matched' => false,
                'result' => 'ip_mismatch_discarded',
                'filter_status' => InfosecDnsStatus::FILTER_FAILED,
                'status' => InfosecDnsStatus::STATUS_DISCARDED,
            ],
        ];
    }

    public function markStatus(array $ids, int $merchantId, int $filterStatus, string $remark = '', array $operator = []): array
    {
        if ($merchantId <= 0) {
            return $this->failure('PERMISSION_DENIED', '缺少有效商户上下文，不能写入处理状态。');
        }

        if (!in_array($filterStatus, [InfosecDnsStatus::FILTER_HANDLED, InfosecDnsStatus::FILTER_FAILED], true)) {
            return $this->failure('PARAM_INVALID', '处理状态非法。');
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $id): bool => $id > 0)));
        if ($ids === []) {
            return $this->failure('PARAM_INVALID', '请选择需要处理的记录。');
        }

        $models = InfosecDns::find()->andWhere([
            'merchant_id' => $merchantId,
            'id' => $ids,
        ])->all();

        $success = 0;
        $failed = [];
        $now = date('Y-m-d H:i:s');
        $remark = AppLogService::truncate($remark, self::MAX_REMARK_LENGTH);
        foreach ($models as $model) {
            if (!$model instanceof InfosecDns || !$this->canChange($model)) {
                $failed[] = [
                    'task_id' => $model instanceof InfosecDns ? (int)$model->id : 0,
                    'code' => 'STATUS_NOT_MUTABLE',
                ];
                continue;
            }

            $model->filter_status = $filterStatus;
            $model->status = InfosecDnsStatus::STATUS_NORMAL;
            $model->note = $this->appendNote((string)$model->note, [
                'source' => 'backend',
                'result' => $filterStatus === InfosecDnsStatus::FILTER_HANDLED ? 'handled' : 'failed',
                'remark' => $remark,
                'time' => $now,
            ]);
            $model->updated_time = $now;
            if ($model->save(false, ['filter_status', 'status', 'note', 'updated_time'])) {
                $success++;
            } else {
                $failed[] = [
                    'task_id' => (int)$model->id,
                    'code' => 'SERVER_ERROR',
                ];
            }
        }

        $this->logAudit($failed === [] ? 'OK' : 'PARTIAL_FAILED', $merchantId, $operator, [
            'task_id' => $ids,
            'merchant_id' => $merchantId,
            'filter_status' => $filterStatus,
            'success_count' => $success,
            'failed_count' => count($failed),
            'remark' => $remark,
        ]);

        return [
            'success' => $failed === [],
            'code' => $failed === [] ? 'OK' : 'PARTIAL_FAILED',
            'message' => $failed === [] ? '状态更新成功。' : '部分记录状态更新失败。',
            'data' => [
                'success_count' => $success,
                'failed_count' => count($failed),
                'failed' => $failed,
            ],
        ];
    }

    private function canChange(InfosecDns $model): bool
    {
        return $this->canChangeStatus((int)$model->filter_status, (int)$model->status);
    }

    private function canChangeStatus(int $filterStatus, int $status): bool
    {
        if ($status === InfosecDnsStatus::STATUS_DELETED) {
            return false;
        }

        return in_array($filterStatus, [
            InfosecDnsStatus::FILTER_PENDING,
            InfosecDnsStatus::FILTER_ROBOT_PENDING,
            InfosecDnsStatus::FILTER_FAILED,
        ], true);
    }

    private function appendNote(string $current, array $entry): string
    {
        $summary = AppLogService::stableJson(AppLogService::filterSensitive($entry), 800);
        $next = trim($current);
        $next = $next === '' ? $summary : $next . "\n" . $summary;

        return AppLogService::truncate($next, self::MAX_NOTE_LENGTH);
    }

    private function normalizeTaskId($value): int
    {
        if (!is_scalar($value) || !preg_match('/^\d+$/', (string)$value)) {
            return 0;
        }

        return (int)$value;
    }

    private function isValidIp(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP) !== false;
    }

    private function trimScalar($value): string
    {
        if (!is_scalar($value)) {
            return '';
        }

        return trim((string)$value);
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

    private function logAudit(string $code, int $merchantId, array $operator, array $context): void
    {
        AppLogService::addErrLog('infosec_dns_audit_helper', AppLogService::stableJson([
            'code' => $code,
            'merchant_id' => $merchantId,
            'operator' => AppLogService::filterSensitive($operator),
            'context' => AppLogService::filterSensitive($context),
        ], 3000), $merchantId);
    }
}
