<?php

namespace app\modules\icp\controllers;

use app\common\models\isp\IspMerchant;
use app\common\services\auth\StaffIdentity;
use app\common\services\infosec\InfosecDnsAuditHelperService;
use app\common\services\infosec\InfosecDnsExportService;
use app\common\services\infosec\InfosecDnsQueryService;
use app\common\services\infosec\InfosecDnsStatus;
use Throwable;
use Yii;
use yii\data\ActiveDataProvider;
use yii\filters\VerbFilter;
use yii\web\Response;

class InfosecDnsController extends BaseController
{
    private const DEFAULT_PAGE_SIZE = 20;
    private const MAX_PAGE_SIZE = 100;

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
