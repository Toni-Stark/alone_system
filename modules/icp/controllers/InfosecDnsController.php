<?php

namespace app\modules\icp\controllers;

use app\common\models\infosec\InfosecDns;
use app\common\models\isp\IspMerchant;
use app\common\services\applog\AppLogService;
use app\common\services\auth\StaffIdentity;
use app\common\services\infosec\InfosecDnsAuditHelperService;
use app\common\services\infosec\InfosecDnsExportService;
use app\common\services\infosec\InfosecDnsQueryService;
use app\common\services\infosec\InfosecDnsStatus;
use Throwable;
use Yii;
use yii\data\ActiveDataProvider;
use yii\filters\VerbFilter;
use yii\helpers\Url;
use yii\web\Response;

class InfosecDnsController extends BaseController
{
    private const DEFAULT_PAGE_SIZE = 20;
    private const MAX_PAGE_SIZE = 100;
    private const PLUGIN_SCOPE = 'infosec_dns_plugin';
    private const PLUGIN_MSG_PREFIX = 'FIND_IP_';
    private const MAX_PLUGIN_TEXT_LENGTH = 1000;
    private const MAX_PLUGIN_REMARK_LENGTH = 500;
    private const MAX_PLUGIN_NOTE_LENGTH = 2000;

    public function beforeAction($action): bool
    {
        if (in_array((string)$action->id, ['plugin-task', 'plugin-result'], true)) {
            $this->enableCsrfValidation = false;
            Yii::$app->response->format = Response::FORMAT_JSON;

            return \yii\web\Controller::beforeAction($action);
        }

        return parent::beforeAction($action);
    }

    public function behaviors(): array
    {
        $behaviors = parent::behaviors();
        $behaviors['verbs'] = [
            'class' => VerbFilter::class,
            'actions' => $this->verbs(),
        ];

        return $behaviors;
    }

    protected function verbs(): array
    {
        return [
            'export' => ['GET', 'POST'],
            'batch-status' => ['POST'],
            'audit-helper' => ['POST'],
            'verify-iframe' => ['GET'],
            'plugin-task' => ['GET', 'POST'],
            'plugin-result' => ['POST'],
        ];
    }

    public function actionIndex(): string
    {
        $queryService = new InfosecDnsQueryService();
        $filters = $this->requestParams();
        $merchantContext = $this->merchantContext($filters);
        $filterOptions = $queryService->buildBackendFilterOptions($filters, $merchantContext['merchant_id']);
        $dataProvider = new ActiveDataProvider([
            'query' => $queryService->buildBackendQuery($filters, $merchantContext['merchant_id']),
            'pagination' => [
                'pageSize' => $this->pageSize($filters['page_size'] ?? null),
                'pageSizeParam' => 'page_size',
            ],
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'pagination' => $dataProvider->pagination,
            'filters' => $filters,
            'statusMaps' => $this->statusMaps(),
            'filterOptions' => $filterOptions,
            'merchantOptions' => $this->merchantOptions($merchantContext),
            'merchantContext' => $merchantContext,
            'pluginVerifyUrls' => $this->pluginVerifyUrls($dataProvider->getModels(), $merchantContext),
        ]);
    }

    public function actionExport()
    {
        $filters = $this->requestParams();
        $merchantContext = $this->merchantContext($filters);
        $result = (new InfosecDnsExportService())->export(
            $filters,
            $merchantContext['merchant_id'],
            $this->operatorContext()
        );

        if (empty($result['success'])) {
            return $this->jsonResult(false, (string)$result['code'], (string)$result['message'], $result['data'] ?? []);
        }

        $data = $result['data'] ?? [];

        return Yii::$app->response->sendContentAsFile(
            (string)($data['content'] ?? ''),
            (string)($data['filename'] ?? 'infosec-dns.csv'),
            [
                'mimeType' => (string)($data['content_type'] ?? 'text/csv; charset=UTF-8'),
                'inline' => false,
            ]
        );
    }

    public function actionBatchStatus(): array
    {
        $params = $this->requestParams();
        $filterStatus = $this->normalizeFilterStatus($params['filter_status'] ?? $params['status'] ?? null);
        if ($filterStatus === null) {
            return $this->jsonResult(false, 'PARAM_INVALID', '处理状态非法。');
        }

        try {
            $result = (new InfosecDnsAuditHelperService())->markStatus(
                $this->normalizeIds($params['ids'] ?? $params['id'] ?? []),
                $this->merchantContext($params)['merchant_id'],
                $filterStatus,
                $this->trimScalar($params['remark'] ?? $params['note'] ?? ''),
                $this->operatorContext()
            );
        } catch (Throwable $e) {
            Yii::error([
                'event' => 'infosec_dns_batch_status_failed',
                'error' => $e->getMessage(),
            ], __METHOD__);

            return $this->jsonResult(false, 'SERVER_ERROR', '状态更新失败，请稍后重试。');
        }

        return $this->normalizeJsonResult($result);
    }

    public function actionPluginTask(): array
    {
        $params = $this->requestParams();

        try {
            $auth = $this->verifyPluginTicket($params);
            if (empty($auth['success'])) {
                return $this->pluginFailure((string)$auth['code'], (string)$auth['message']);
            }

            $model = $auth['model'] ?? null;
            if (!$model instanceof InfosecDns) {
                return $this->pluginFailure('AUTH_FAILED', '任务票据无效。');
            }

            if (!$model->canPluginJudge()) {
                return $this->pluginFailure('STATUS_NOT_MUTABLE', '当前任务状态不允许插件研判。', [
                    'task_id' => (int)$model->id,
                    'filter_status' => (int)$model->filter_status,
                    'status' => (int)$model->status,
                ]);
            }

            if ((int)$model->filter_status === InfosecDnsStatus::FILTER_PENDING) {
                $model->filter_status = InfosecDnsStatus::FILTER_ROBOT_PENDING;
                $model->updated_time = date('Y-m-d H:i:s');
                if (!$model->save(false, ['filter_status', 'updated_time'])) {
                    return $this->pluginFailure('SERVER_ERROR', '任务状态更新失败。', [
                        'task_id' => (int)$model->id,
                    ]);
                }
            }

            return $this->pluginSuccess('获取待研判数据成功。', $this->pluginTaskPayload($model, $auth['ticket']));
        } catch (Throwable $e) {
            $this->logPluginEvent('SERVER_ERROR', [
                'action' => 'plugin-task',
                'error' => $e->getMessage(),
            ]);

            return $this->pluginFailure('SERVER_ERROR', '服务端处理失败。');
        }
    }

    public function actionPluginResult(): array
    {
        $params = $this->requestParams();

        try {
            $auth = $this->verifyPluginTicket($params);
            if (empty($auth['success'])) {
                return $this->pluginFailure((string)$auth['code'], (string)$auth['message']);
            }

            $model = $auth['model'] ?? null;
            if (!$model instanceof InfosecDns) {
                return $this->pluginFailure('AUTH_FAILED', '任务票据无效。');
            }

            $submitNonce = $this->trimScalar($params['submit_nonce'] ?? '');
            if (!$this->registerPluginSubmitNonce((int)$model->id, $submitNonce)) {
                return $this->pluginFailure('REPLAY_REJECTED', '结果提交已被防重放策略拒绝。');
            }

            if (!$model->canPluginJudge()) {
                return $this->pluginFailure('STATUS_NOT_MUTABLE', '当前任务状态不允许再次覆盖。', [
                    'task_id' => (int)$model->id,
                    'filter_status' => (int)$model->filter_status,
                    'status' => (int)$model->status,
                ]);
            }

            $decision = $this->pluginResultDecision($model, $params);
            if (empty($decision['success'])) {
                return $this->pluginFailure((string)$decision['code'], (string)$decision['message'], $decision['data'] ?? []);
            }

            $data = is_array($decision['data'] ?? null) ? $decision['data'] : [];
            $now = date('Y-m-d H:i:s');
            $model->filter_status = (int)$data['filter_status'];
            $model->status = (int)$data['status'];
            $model->note = $this->appendPluginNote((string)$model->note, [
                'source' => 'infosec-dns-plugin',
                'result' => (string)$data['result'],
                'task_ip' => (string)$model->ip,
                'real_ip' => (string)($data['real_ip'] ?? ''),
                'page_url' => $this->cleanPluginText($params['page_url'] ?? '', self::MAX_PLUGIN_TEXT_LENGTH),
                'network_error' => $this->cleanPluginText($params['network_error'] ?? '', self::MAX_PLUGIN_TEXT_LENGTH),
                'error_type' => $this->cleanPluginText($params['error_type'] ?? '', self::MAX_PLUGIN_TEXT_LENGTH),
                'summary' => $this->cleanPluginText($params['summary'] ?? $data['summary'] ?? '', self::MAX_PLUGIN_TEXT_LENGTH),
                'remark' => $this->cleanPluginText($params['remark'] ?? $params['note'] ?? '', self::MAX_PLUGIN_REMARK_LENGTH),
                'time' => $now,
            ]);
            $model->updated_time = $now;

            if (!$model->save(false, ['filter_status', 'status', 'note', 'updated_time'])) {
                return $this->pluginFailure('SERVER_ERROR', '插件研判结果保存失败。', [
                    'task_id' => (int)$model->id,
                ]);
            }

            $payload = [
                'task_id' => (int)$model->id,
                'id' => (int)$model->id,
                'merchant_id' => (int)$model->merchant_id,
                'ip' => (string)$model->ip,
                'real_ip' => (string)($data['real_ip'] ?? ''),
                'filter_status' => (int)$model->filter_status,
                'status' => (int)$model->status,
                'result' => (string)$data['result'],
                'summary' => (string)$data['summary'],
            ];
            $this->logPluginEvent('OK', $payload);

            return $this->pluginSuccess('插件研判结果已提交。', $payload);
        } catch (Throwable $e) {
            $this->logPluginEvent('SERVER_ERROR', [
                'action' => 'plugin-result',
                'error' => $e->getMessage(),
            ]);

            return $this->pluginFailure('SERVER_ERROR', '服务端处理失败。');
        }
    }

    public function actionVerifyIframe(): string
    {
        $ticket = $this->normalizePluginTicket($this->requestParams());
        $payload = [];
        $error = '';

        if ($ticket === [] || (int)$ticket['data_type'] !== $this->pluginDataType() || $this->pluginMsgIp((string)$ticket['msg']) === '') {
            $error = '研判参数缺失或格式异常。';
        } else {
            $payload = [
                'id' => (int)$ticket['id'],
                'data_type' => (int)$ticket['data_type'],
                'msg' => (string)$ticket['msg'],
                'plugin_task_api' => Url::to(['/icp/infosec-dns/plugin-task'], false),
                'plugin_result_api' => Url::to(['/icp/infosec-dns/plugin-result'], false),
            ];
        }

        return $this->renderPartial('verify-iframe', [
            'payload' => $payload,
            'error' => $error,
        ]);
    }

    public function actionAuditHelper(): array
    {
        $params = $this->requestParams();

        try {
            $result = (new InfosecDnsAuditHelperService())->handle(
                $params,
                $this->merchantContext($params)['merchant_id'],
                $this->operatorContext()
            );
        } catch (Throwable $e) {
            Yii::error([
                'event' => 'infosec_dns_audit_helper_failed',
                'error' => $e->getMessage(),
            ], __METHOD__);

            return $this->jsonResult(false, 'SERVER_ERROR', 'audit-helper 处理失败，请稍后重试。');
        }

        return $this->normalizeJsonResult($result);
    }

    private function requestParams(): array
    {
        $request = Yii::$app->request;
        $params = $request->isPost ? $request->post() : $request->get();
        if (stripos((string)$request->contentType, 'application/json') === false) {
            return is_array($params) ? $params : [];
        }

        $decoded = json_decode((string)$request->rawBody, true);
        if (!is_array($decoded) || json_last_error() !== JSON_ERROR_NONE) {
            return is_array($params) ? $params : [];
        }

        return array_replace(is_array($params) ? $params : [], $decoded);
    }

    private function merchantContext(array $params): array
    {
        $identity = $this->staffIdentity();
        $identityMerchantId = $identity === null ? 0 : (int)$identity->merchant_id;
        $canSelectMerchant = $identity !== null && $identity->isSuperAdmin();
        $merchantOptions = $this->availableMerchantOptions($identityMerchantId, $canSelectMerchant);
        $requestedMerchantId = $this->positiveInteger($params['merchant_id'] ?? null);
        $merchantId = $identityMerchantId;
        if ($canSelectMerchant) {
            if ($requestedMerchantId > 0 && isset($merchantOptions[(string)$requestedMerchantId])) {
                $merchantId = $requestedMerchantId;
            } else {
                $merchantId = 0;
            }
        } elseif ($identityMerchantId > 0 && !isset($merchantOptions[(string)$identityMerchantId])) {
            $merchantOptions[(string)$identityMerchantId] = '商户 ' . $identityMerchantId;
        }

        return [
            'merchant_id' => $merchantId,
            'identity_merchant_id' => $identityMerchantId,
            'can_select_merchant' => $canSelectMerchant,
            'merchant_options' => $merchantOptions,
        ];
    }

    private function operatorContext(): array
    {
        $identity = $this->staffIdentity();
        if ($identity === null) {
            return [];
        }

        return [
            'uid' => (int)$identity->uid,
            'merchant_id' => (int)$identity->merchant_id,
            'login_name' => (string)$identity->login_name,
            'display_name' => $identity->displayName(),
        ];
    }

    private function staffIdentity(): ?StaffIdentity
    {
        if (!Yii::$app->has('staffAuth')) {
            return null;
        }

        $identity = Yii::$app->staffAuth->getIdentity();

        return $identity instanceof StaffIdentity ? $identity : null;
    }

    private function statusMaps(): array
    {
        return [
            'ipTypeMap' => InfosecDnsStatus::ipTypeMap(),
            'booleanMap' => InfosecDnsStatus::booleanMap(),
            'exportStatusMap' => InfosecDnsStatus::exportStatusMap(),
            'filterStatusMap' => InfosecDnsStatus::filterStatusMap(),
            'reachableStatusMap' => InfosecDnsStatus::reachableStatusMap(),
            'imageStatusMap' => InfosecDnsStatus::imageStatusMap(),
            'statusMap' => InfosecDnsStatus::statusMap(),
        ];
    }

    private function merchantOptions(array $merchantContext): array
    {
        return is_array($merchantContext['merchant_options'] ?? null) ? $merchantContext['merchant_options'] : [];
    }

    private function availableMerchantOptions(int $identityMerchantId, bool $canSelectMerchant): array
    {
        $options = $canSelectMerchant ? ['0' => '全部来源'] : [];
        $query = IspMerchant::find()
            ->select(['merchant_id', 'merchant_name'])
            ->andWhere(['status' => IspMerchant::STATUS_ENABLED])
            ->orderBy(['merchant_id' => SORT_ASC, 'id' => SORT_ASC])
            ->asArray();

        if (!$canSelectMerchant) {
            if ($identityMerchantId <= 0) {
                return [];
            }
            $query->andWhere(['merchant_id' => $identityMerchantId]);
        }

        try {
            $rows = $query->all();
        } catch (Throwable $e) {
            return $options;
        }

        foreach ($rows as $row) {
            $merchantId = (int)($row['merchant_id'] ?? 0);
            if ($merchantId <= 0) {
                continue;
            }

            $name = trim((string)($row['merchant_name'] ?? ''));
            $options[(string)$merchantId] = $name === '' ? '商户 ' . $merchantId : $name;
        }

        return $options;
    }

    private function pluginVerifyUrls(array $models, array $merchantContext): array
    {
        $urls = [];
        foreach ($models as $model) {
            if (!$model instanceof InfosecDns) {
                continue;
            }

            $url = $this->pluginVerifyIframeUrlById((int)$model->id, $merchantContext);
            if ($url !== '') {
                $urls[(int)$model->id] = $url;
            }
        }

        return $urls;
    }

    private function pluginVerifyIframeUrlById(int $id, array $merchantContext): string
    {
        if ($id <= 0) {
            return '';
        }

        $model = InfosecDns::findOne($id);
        if (!$model instanceof InfosecDns || !$model->canPluginJudge() || !$this->canAccessPluginModel($model, $merchantContext)) {
            return '';
        }

        $ip = trim((string)$model->ip);
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return '';
        }

        $config = $this->pluginConfig();
        if ($config['app_key'] === '' || $config['secret'] === '') {
            return '';
        }

        try {
            $ticket = [
                'id' => (int)$model->id,
                'data_type' => $this->pluginDataType(),
                'msg' => self::PLUGIN_MSG_PREFIX . $ip,
                'timestamp' => time(),
                'nonce' => bin2hex(random_bytes(16)),
                'app_key' => $config['app_key'],
            ];
            $ticket['sign'] = $this->signPluginTicket($model, $ticket, $config['secret']);
        } catch (Throwable $e) {
            $this->logPluginEvent('SIGN_URL_FAILED', [
                'task_id' => (int)$model->id,
                'merchant_id' => (int)$model->merchant_id,
                'error' => $e->getMessage(),
            ]);

            return '';
        }

        $path = Url::to(array_merge(['/icp/infosec-dns/verify-iframe'], $ticket), false);
        $baseUrl = rtrim((string)$config['open_url_base'], '/');

        return $baseUrl === '' ? $path : $baseUrl . $path;
    }

    private function canAccessPluginModel(InfosecDns $model, array $merchantContext): bool
    {
        $merchantId = (int)($merchantContext['merchant_id'] ?? 0);
        if ($merchantId > 0) {
            return (int)$model->merchant_id === $merchantId;
        }

        return !empty($merchantContext['can_select_merchant']);
    }

    private function verifyPluginTicket(array $params): array
    {
        $ticket = $this->normalizePluginTicket($params);
        if ($ticket === []) {
            return $this->pluginAuthFailure('AUTH_FAILED', '任务票据参数缺失或格式非法。');
        }

        $config = $this->pluginConfigForAppKey($ticket['app_key']);
        if ($config['secret'] === '') {
            return $this->pluginAuthFailure('AUTH_FAILED', '任务票据客户端无效。');
        }

        $now = time();
        if (abs($now - (int)$ticket['timestamp']) > (int)$config['signature_window']) {
            return $this->pluginAuthFailure('SIGN_EXPIRED', '任务票据已过期。');
        }

        $model = InfosecDns::findOne((int)$ticket['id']);
        if (!$model instanceof InfosecDns) {
            return $this->pluginAuthFailure('AUTH_FAILED', '任务票据无效。');
        }

        $expected = $this->signPluginTicket($model, $ticket, $config['secret']);
        if (!hash_equals($expected, strtolower((string)$ticket['sign']))) {
            $this->logPluginEvent('AUTH_FAILED', [
                'task_id' => (int)$ticket['id'],
                'app_key' => (string)$ticket['app_key'],
            ]);

            return $this->pluginAuthFailure('AUTH_FAILED', '任务票据签名无效。');
        }

        $msgIp = $this->pluginMsgIp((string)$ticket['msg']);
        if ((int)$ticket['data_type'] !== $this->pluginDataType() || strcasecmp($msgIp, trim((string)$model->ip)) !== 0) {
            return $this->pluginAuthFailure('AUTH_FAILED', '任务票据内容不匹配。');
        }

        return [
            'success' => true,
            'model' => $model,
            'ticket' => $ticket,
        ];
    }

    private function normalizePluginTicket(array $params): array
    {
        $id = $this->positiveInteger($params['id'] ?? $params['task_id'] ?? null);
        $dataType = $this->positiveInteger($params['data_type'] ?? null);
        $timestamp = $this->positiveInteger($params['timestamp'] ?? null);
        $msg = $this->trimScalar($params['msg'] ?? '');
        $nonce = $this->trimScalar($params['nonce'] ?? '');
        $appKey = $this->trimScalar($params['app_key'] ?? '');
        $sign = strtolower($this->trimScalar($params['sign'] ?? ''));

        if ($id <= 0 || $dataType <= 0 || $timestamp <= 0 || $msg === '' || $appKey === '' || $sign === '') {
            return [];
        }

        if (!$this->isPluginNonce($nonce) || !preg_match('/^[a-f0-9]{64}$/', $sign)) {
            return [];
        }

        return [
            'id' => $id,
            'data_type' => $dataType,
            'msg' => $msg,
            'timestamp' => $timestamp,
            'nonce' => $nonce,
            'app_key' => $appKey,
            'sign' => $sign,
        ];
    }

    private function isPluginNonce(string $nonce): bool
    {
        $length = strlen($nonce);

        return $length >= 8 && $length <= 128 && preg_match('/^[A-Za-z0-9._:-]+$/', $nonce) === 1;
    }

    private function signPluginTicket(InfosecDns $model, array $ticket, string $secret): string
    {
        return hash_hmac('sha256', $this->pluginTicketBaseString($model, $ticket), $secret);
    }

    private function pluginTicketBaseString(InfosecDns $model, array $ticket): string
    {
        $payload = [
            'app_key' => (string)($ticket['app_key'] ?? ''),
            'data_type' => (int)($ticket['data_type'] ?? 0),
            'id' => (int)($ticket['id'] ?? 0),
            'ip' => trim((string)$model->ip),
            'merchant_id' => (int)$model->merchant_id,
            'msg' => (string)($ticket['msg'] ?? ''),
            'nonce' => (string)($ticket['nonce'] ?? ''),
            'scope' => self::PLUGIN_SCOPE,
            'timestamp' => (int)($ticket['timestamp'] ?? 0),
        ];
        ksort($payload);

        return http_build_query($payload, '', '&', PHP_QUERY_RFC3986);
    }

    private function pluginConfig(): array
    {
        $plugin = is_array(Yii::$app->params['infosecDnsPlugin'] ?? null) ? Yii::$app->params['infosecDnsPlugin'] : [];
        $api = is_array(Yii::$app->params['infosecApi'] ?? null) ? Yii::$app->params['infosecApi'] : [];

        return [
            'app_key' => trim((string)($plugin['appKey'] ?? $plugin['app_key'] ?? '')),
            'secret' => (string)($plugin['secret'] ?? ''),
            'signature_window' => max(1, (int)($plugin['signatureWindow'] ?? $api['signatureWindow'] ?? 300)),
            'nonce_ttl' => max(1, (int)($plugin['nonceTtl'] ?? $api['nonceTtl'] ?? 300)),
            'submit_nonce_ttl' => max(1, (int)($plugin['submitNonceTtl'] ?? $plugin['nonceTtl'] ?? $api['nonceTtl'] ?? 300)),
            'default_data_type' => max(1, (int)($plugin['defaultDataType'] ?? 40)),
            'open_url_base' => (string)($plugin['openUrlBase'] ?? ''),
            'clients' => is_array($plugin['clients'] ?? null) ? $plugin['clients'] : [],
        ];
    }

    private function pluginConfigForAppKey(string $appKey): array
    {
        $config = $this->pluginConfig();
        $clients = is_array($config['clients'] ?? null) ? $config['clients'] : [];
        foreach ($clients as $clientKey => $client) {
            if (!is_array($client)) {
                continue;
            }

            $clientAppKey = is_int($clientKey)
                ? (string)($client['app_key'] ?? $client['appKey'] ?? '')
                : (string)($client['app_key'] ?? $client['appKey'] ?? $clientKey);
            if ($clientAppKey !== $appKey) {
                continue;
            }

            $status = (int)($client['status'] ?? 1);
            $config['secret'] = $status === 1 ? (string)($client['secret'] ?? '') : '';
            $config['app_key'] = $appKey;

            return $config;
        }

        if ($appKey !== (string)$config['app_key']) {
            $config['secret'] = '';
        }

        return $config;
    }

    private function pluginDataType(): int
    {
        return (int)$this->pluginConfig()['default_data_type'];
    }

    private function pluginMsgIp(string $msg): string
    {
        if (strpos($msg, self::PLUGIN_MSG_PREFIX) !== 0) {
            return '';
        }

        $ip = substr($msg, strlen(self::PLUGIN_MSG_PREFIX));

        return filter_var($ip, FILTER_VALIDATE_IP) === false ? '' : $ip;
    }

    private function registerPluginSubmitNonce(int $taskId, string $submitNonce): bool
    {
        if ($taskId <= 0 || !$this->isPluginNonce($submitNonce) || !Yii::$app->has('cache')) {
            return false;
        }

        $ttl = (int)$this->pluginConfig()['submit_nonce_ttl'];
        $cacheKey = 'infosec_dns_plugin:submit_nonce:' . $taskId . ':' . hash('sha256', $submitNonce);

        return (bool)Yii::$app->cache->add($cacheKey, time(), $ttl);
    }

    private function pluginTaskPayload(InfosecDns $model, array $ticket): array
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

    private function pluginResultDecision(InfosecDns $model, array $params): array
    {
        $realIp = $this->trimScalar($params['real_ip'] ?? $params['ip'] ?? '');
        $networkError = $this->cleanPluginText($params['network_error'] ?? '', self::MAX_PLUGIN_TEXT_LENGTH);
        $errorType = $this->cleanPluginText($params['error_type'] ?? '', self::MAX_PLUGIN_TEXT_LENGTH);

        if ($realIp !== '' && filter_var($realIp, FILTER_VALIDATE_IP) === false) {
            return $this->pluginArrayFailure('PARAM_INVALID', 'real_ip 或 ip 格式非法。');
        }

        if ($realIp === '') {
            if ($networkError === '' && $errorType === '') {
                return $this->pluginArrayFailure('PARAM_INVALID', '无真实 IP 时必须提交 network_error 或 error_type。');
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

    private function appendPluginNote(string $current, array $entry): string
    {
        $summary = AppLogService::stableJson(AppLogService::filterSensitive($entry), 1000);
        $next = trim($current);
        $next = $next === '' ? $summary : $next . "\n" . $summary;

        return AppLogService::truncate($next, self::MAX_PLUGIN_NOTE_LENGTH);
    }

    private function cleanPluginText($value, int $maxLength): string
    {
        return AppLogService::truncate((string)AppLogService::filterSensitive($this->trimScalar($value)), $maxLength);
    }

    private function pluginAuthFailure(string $code, string $message): array
    {
        return [
            'success' => false,
            'code' => $code,
            'message' => $message,
        ];
    }

    private function pluginArrayFailure(string $code, string $message, array $data = []): array
    {
        return [
            'success' => false,
            'code' => $code,
            'message' => $message,
            'data' => $data,
        ];
    }

    private function pluginSuccess(string $message, array $data): array
    {
        return $this->jsonResult(true, 'OK', $message, $data);
    }

    private function pluginFailure(string $code, string $message, array $data = []): array
    {
        return $this->jsonResult(false, $code, $message, $data);
    }

    private function logPluginEvent(string $code, array $context): void
    {
        AppLogService::addErrLog('infosec_dns_plugin', AppLogService::stableJson([
            'code' => $code,
            'context' => AppLogService::filterSensitive($context),
        ], 3000), (int)($context['merchant_id'] ?? 0));
    }

    private function pageSize($value): int
    {
        $pageSize = $this->positiveInteger($value);
        if ($pageSize <= 0) {
            return self::DEFAULT_PAGE_SIZE;
        }

        return min($pageSize, self::MAX_PAGE_SIZE);
    }

    private function normalizeFilterStatus($value): ?int
    {
        if (is_string($value)) {
            $statusMap = [
                'handled' => InfosecDnsStatus::FILTER_HANDLED,
                'success' => InfosecDnsStatus::FILTER_HANDLED,
                'failed' => InfosecDnsStatus::FILTER_FAILED,
                'failure' => InfosecDnsStatus::FILTER_FAILED,
            ];
            $key = strtolower(trim($value));
            if (array_key_exists($key, $statusMap)) {
                return $statusMap[$key];
            }
        }

        if (!is_scalar($value) || !preg_match('/^-?\d+$/', (string)$value)) {
            return null;
        }

        $status = (int)$value;

        return in_array($status, [InfosecDnsStatus::FILTER_HANDLED, InfosecDnsStatus::FILTER_FAILED], true)
            ? $status
            : null;
    }

    private function normalizeIds($ids): array
    {
        if (is_scalar($ids)) {
            $ids = preg_split('/\s*,\s*/', (string)$ids, -1, PREG_SPLIT_NO_EMPTY);
        }

        if (!is_array($ids)) {
            return [];
        }

        $normalized = [];
        foreach ($ids as $id) {
            $id = $this->positiveInteger($id);
            if ($id > 0) {
                $normalized[$id] = $id;
            }
        }

        return array_values($normalized);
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

    private function normalizeJsonResult(array $result): array
    {
        return $this->jsonResult(
            (bool)($result['success'] ?? false),
            (string)($result['code'] ?? 'SERVER_ERROR'),
            (string)($result['message'] ?? '操作失败。'),
            is_array($result['data'] ?? null) ? $result['data'] : []
        );
    }

    private function jsonResult(bool $success, string $code, string $message, array $data = []): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        return [
            'success' => $success,
            'code' => $code,
            'message' => $message,
            'data' => $data,
        ];
    }
}
