<?php

namespace app\common\services\plugin;

use app\common\models\infosec\InfosecDns;
use app\common\services\applog\AppLogService;
use app\common\services\infosec\InfosecDnsStatus;
use Yii;

class ChromePlugService
{
    public const SCOPE = 'infosec_dns_plugin';
    public const MSG_PREFIX = 'FIND_IP_';
    public const TOKEN_TTL = 300;
    public const SUBMIT_NONCE_TTL = 300;
    public const DATA_TYPE = 40;

    private const MAX_TEXT_LENGTH = 1000;
    private const MAX_REMARK_LENGTH = 500;
    private const MAX_NOTE_LENGTH = 2000;

    /** @var callable|null */
    private $modelFinder;

    public function __construct(?callable $modelFinder = null)
    {
        $this->modelFinder = $modelFinder;
    }

    public function issuePluginToken(InfosecDns $model, string $msg): string
    {
        if (!Yii::$app->has('cache')) {
            return '';
        }

        $token = bin2hex(random_bytes(32));
        $ttl = self::TOKEN_TTL;
        $context = [
            'scope' => self::SCOPE,
            'id' => (int)$model->id,
            'merchant_id' => (int)$model->merchant_id,
            'data_type' => $this->pluginDataType(),
            'msg' => $msg,
            'ip' => trim((string)$model->ip),
            'expires_at' => time() + $ttl,
        ];

        $cacheKey = $this->pluginTokenCacheKey($token);
        $stored = method_exists(Yii::$app->cache, 'set')
            ? Yii::$app->cache->set($cacheKey, $context, $ttl)
            : Yii::$app->cache->add($cacheKey, $context, $ttl);

        return $stored ? $token : '';
    }

    public function pluginVerifyTicket(InfosecDns $model): array
    {
        if (!$model->canPluginJudge()) {
            return [];
        }

        $ip = trim((string)$model->ip);
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return [];
        }

        $msg = $this->pluginMsgForIp($ip);
        $token = $this->issuePluginToken($model, $msg);
        if ($token === '') {
            return [];
        }

        return [
            'id' => (int)$model->id,
            'data_type' => $this->pluginDataType(),
            'msg' => $msg,
            'token' => $token,
        ];
    }

    public function verifyPluginTicket(array $params): array
    {
        $ticket = $this->normalizePluginTicket($params);
        if ($ticket === []) {
            return $this->authFailure('AUTH_FAILED', '任务 token 缺失或格式非法。');
        }

        if (!Yii::$app->has('cache')) {
            return $this->authFailure('AUTH_FAILED', '任务 token 不可用。');
        }

        $context = Yii::$app->cache->get($this->pluginTokenCacheKey((string)$ticket['token']));
        if (!is_array($context) || ($context['scope'] ?? '') !== self::SCOPE) {
            return $this->authFailure('SIGN_EXPIRED', '任务 token 已过期或无效。');
        }

        if ((int)($context['expires_at'] ?? 0) < time()) {
            return $this->authFailure('SIGN_EXPIRED', '任务 token 已过期。');
        }

        if (
            (int)$ticket['id'] !== (int)($context['id'] ?? 0)
            || (int)$ticket['data_type'] !== (int)($context['data_type'] ?? 0)
            || (string)$ticket['msg'] !== (string)($context['msg'] ?? '')
        ) {
            return $this->authFailure('AUTH_FAILED', '任务 token 内容不匹配。');
        }

        $model = $this->findModel((int)$context['id']);
        if (!$model instanceof InfosecDns || (int)$model->merchant_id !== (int)($context['merchant_id'] ?? 0)) {
            return $this->authFailure('AUTH_FAILED', '任务 token 无效。');
        }

        $msgIp = $this->pluginMsgIp((string)$ticket['msg']);
        if ((int)$ticket['data_type'] !== $this->pluginDataType() || strcasecmp($msgIp, trim((string)$model->ip)) !== 0) {
            return $this->authFailure('AUTH_FAILED', '任务 token 内容不匹配。');
        }

        return [
            'success' => true,
            'model' => $model,
            'ticket' => $ticket,
        ];
    }

    public function normalizePluginTicket(array $params): array
    {
        $id = $this->positiveInteger($params['id'] ?? $params['task_id'] ?? null);
        $dataType = $this->positiveInteger($params['data_type'] ?? null);
        $msg = $this->trimScalar($params['msg'] ?? '');
        $token = $this->trimScalar($params['token'] ?? '');

        if ($id <= 0 || $dataType <= 0 || $msg === '' || !$this->isPluginToken($token)) {
            return [];
        }

        return [
            'id' => $id,
            'data_type' => $dataType,
            'msg' => $msg,
            'token' => $token,
        ];
    }

    public function registerPluginSubmitNonce(int $taskId, string $submitNonce): bool
    {
        if ($taskId <= 0 || !$this->isPluginNonce($submitNonce) || !Yii::$app->has('cache')) {
            return false;
        }

        $ttl = self::SUBMIT_NONCE_TTL;
        $cacheKey = 'infosec_dns_plugin:submit_nonce:' . $taskId . ':' . hash('sha256', $submitNonce);

        return (bool)Yii::$app->cache->add($cacheKey, time(), $ttl);
    }

    public function pluginTaskPayload(InfosecDns $model, array $ticket): array
    {
        $domain = $this->firstPluginDomain((string)$model->domain_list, (string)$model->ip);

        return [
            'task_id' => (int)$model->id,
            'id' => (int)$model->id,
            'data_type' => $this->pluginDataType(),
            'merchant_id' => (int)$model->merchant_id,
            'domain' => $domain['domain'],
            'home_url' => $domain['home_url'],
            'ip' => (string)$model->ip,
            'msg' => (string)($ticket['msg'] ?? ''),
            'filter_status' => (int)$model->filter_status,
            'status' => (int)$model->status,
            'jxjm_id' => (int)$model->id,
            'jxjm_source' => (int)$model->merchant_id,
            'domain_missing' => $domain['domain'] === '',
            'domain_parse_message' => $domain['message'],
        ];
    }

    public function pluginResultDecision(InfosecDns $model, array $params): array
    {
        $realIp = $this->trimScalar($params['real_ip'] ?? $params['ip'] ?? '');
        $networkError = $this->cleanPluginText($params['network_error'] ?? '', self::MAX_TEXT_LENGTH);
        $errorType = $this->cleanPluginText($params['error_type'] ?? '', self::MAX_TEXT_LENGTH);

        if ($realIp !== '' && filter_var($realIp, FILTER_VALIDATE_IP) === false) {
            return $this->arrayFailure('PARAM_INVALID', 'real_ip 或 ip 格式非法。');
        }

        if ($realIp === '') {
            if ($networkError === '' && $errorType === '') {
                return $this->arrayFailure('PARAM_INVALID', '无真实 IP 时必须提交 network_error 或 error_type。');
            }

            return [
                'success' => true,
                'data' => [
                    'real_ip' => '',
                    'filter_status' => InfosecDnsStatus::FILTER_FAILED,
                    'status' => InfosecDnsStatus::STATUS_NORMAL,
                    'result' => InfosecDnsStatus::PLUGIN_RESULT_NETWORK_ERROR,
                    'summary' => '网络错误无真实 IP，已标记处理失败。',
                ],
            ];
        }

        if (strcasecmp(trim((string)$model->ip), $realIp) === 0) {
            return [
                'success' => true,
                'data' => [
                    'real_ip' => $realIp,
                    'filter_status' => InfosecDnsStatus::FILTER_HANDLED,
                    'status' => InfosecDnsStatus::STATUS_NORMAL,
                    'result' => InfosecDnsStatus::PLUGIN_RESULT_HANDLED,
                    'summary' => 'IP 匹配，已处理。',
                ],
            ];
        }

        return [
            'success' => true,
            'data' => [
                'real_ip' => $realIp,
                'filter_status' => InfosecDnsStatus::FILTER_FAILED,
                'status' => InfosecDnsStatus::STATUS_DISCARDED,
                'result' => InfosecDnsStatus::PLUGIN_RESULT_IP_MISMATCH,
                'summary' => 'IP 不一致，已标记处理失败并废弃。',
            ],
        ];
    }

    public function pluginResultNoteEntry(InfosecDns $model, array $params, array $data, string $time): array
    {
        return [
            'source' => 'infosec-dns-plugin',
            'result' => (string)$data['result'],
            'task_ip' => (string)$model->ip,
            'real_ip' => (string)($data['real_ip'] ?? ''),
            'page_url' => $this->cleanPluginText($params['page_url'] ?? '', self::MAX_TEXT_LENGTH),
            'network_error' => $this->cleanPluginText($params['network_error'] ?? '', self::MAX_TEXT_LENGTH),
            'error_type' => $this->cleanPluginText($params['error_type'] ?? '', self::MAX_TEXT_LENGTH),
            'summary' => $this->cleanPluginText($params['summary'] ?? $data['summary'] ?? '', self::MAX_TEXT_LENGTH),
            'remark' => $this->cleanPluginText($params['remark'] ?? $params['note'] ?? '', self::MAX_REMARK_LENGTH),
            'time' => $time,
        ];
    }

    public function appendPluginNote(string $current, array $entry): string
    {
        $summary = AppLogService::stableJson(AppLogService::filterSensitive($entry), 1000);
        $next = trim($current);
        $next = $next === '' ? $summary : $next . "\n" . $summary;

        return AppLogService::truncate($next, self::MAX_NOTE_LENGTH);
    }

    public function cleanPluginText($value, int $maxLength): string
    {
        return AppLogService::truncate((string)AppLogService::filterSensitive($this->trimScalar($value)), $maxLength);
    }

    public function success(string $message, array $data): array
    {
        return [
            'success' => true,
            'code' => 'OK',
            'message' => $message,
            'data' => $data,
        ];
    }

    public function failure(string $code, string $message, array $data = []): array
    {
        return [
            'success' => false,
            'code' => $code,
            'message' => $message,
            'data' => $data,
        ];
    }

    public function authFailure(string $code, string $message): array
    {
        return [
            'success' => false,
            'code' => $code,
            'message' => $message,
        ];
    }

    public function arrayFailure(string $code, string $message, array $data = []): array
    {
        return [
            'success' => false,
            'code' => $code,
            'message' => $message,
            'data' => $data,
        ];
    }

    public function logPluginEvent(string $code, array $context): array
    {
        $payload = [
            'code' => $code,
            'context' => AppLogService::filterSensitive($context),
        ];

        AppLogService::addErrLog('infosec_dns_plugin', AppLogService::stableJson($payload, 3000), (int)($context['merchant_id'] ?? 0));

        return $payload;
    }

    public function pluginDataType(): int
    {
        return self::DATA_TYPE;
    }

    public function pluginMsgForIp(string $ip): string
    {
        return self::MSG_PREFIX . $ip;
    }

    public function pluginMsgIp(string $msg): string
    {
        if (strpos($msg, self::MSG_PREFIX) !== 0) {
            return '';
        }

        $ip = substr($msg, strlen(self::MSG_PREFIX));

        return filter_var($ip, FILTER_VALIDATE_IP) === false ? '' : $ip;
    }

    public function pluginTokenCacheKey(string $token): string
    {
        return 'infosec_dns_plugin:token:' . hash('sha256', $token);
    }

    private function firstPluginDomain(string $domainList, string $ip): array
    {
        $parts = preg_split('/[|,;\r\n]+/', trim($domainList), -1, PREG_SPLIT_NO_EMPTY);
        foreach (is_array($parts) ? $parts : [] as $part) {
            $value = trim((string)$part);
            if ($value === '') {
                continue;
            }

            $candidateUrl = preg_match('#^https?://#i', $value) === 1 ? $value : 'http://' . $value;
            if (filter_var($candidateUrl, FILTER_VALIDATE_URL) === false) {
                continue;
            }

            $host = (string)(parse_url($candidateUrl, PHP_URL_HOST) ?: '');
            if ($host === '') {
                continue;
            }

            return [
                'domain' => $host,
                'home_url' => $candidateUrl,
                'message' => '',
            ];
        }

        $fallbackUrl = filter_var($ip, FILTER_VALIDATE_IP) === false ? '' : 'http://' . $ip;

        return [
            'domain' => '',
            'home_url' => $fallbackUrl,
            'message' => $domainList === '' ? '域名为空，已按 IP 返回任务。' : '域名格式异常，已按 IP 返回任务。',
        ];
    }

    private function isPluginToken(string $token): bool
    {
        return preg_match('/^[a-f0-9]{64}$/', $token) === 1;
    }

    private function isPluginNonce(string $nonce): bool
    {
        $length = strlen($nonce);

        return $length >= 8 && $length <= 128 && preg_match('/^[A-Za-z0-9._:-]+$/', $nonce) === 1;
    }

    private function findModel(int $id): ?InfosecDns
    {
        if ($this->modelFinder !== null) {
            $model = call_user_func($this->modelFinder, $id);

            return $model instanceof InfosecDns ? $model : null;
        }

        $model = InfosecDns::findOne($id);

        return $model instanceof InfosecDns ? $model : null;
    }

    private function positiveInteger($value): int
    {
        if (!is_scalar($value) || !preg_match('/^\d+$/', (string)$value)) {
            return 0;
        }

        return (int)$value;
    }

    private function trimScalar($value): string
    {
        if (!is_scalar($value)) {
            return '';
        }

        return trim((string)$value);
    }
}
