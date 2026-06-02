<?php

namespace app\modules\icp\controllers;

use app\common\services\applog\AppLogQueryService;
use app\common\services\auth\StaffIdentity;
use Yii;
use yii\data\ActiveDataProvider;

class SystemController extends BaseController
{
    private const DEFAULT_PAGE_SIZE = 20;
    private const MAX_PAGE_SIZE = 100;

    protected function verbs(): array
    {
        return [
            'access-log' => ['GET'],
            'error-log' => ['GET'],
        ];
    }

    public function actionAccessLog(): string
    {
        $queryService = new AppLogQueryService();
        $filters = $this->requestParams();
        $merchantContext = $this->merchantContext($filters);
        $pageSize = $this->pageSize($filters['page_size'] ?? null);
        $filters['page_size'] = $pageSize;
        $dataProvider = new ActiveDataProvider([
            'query' => $queryService->buildAccessLogQuery($filters, $merchantContext['merchant_id']),
            'pagination' => [
                'pageSize' => $pageSize,
                'pageSizeParam' => 'page_size',
            ],
        ]);

        return $this->render('access-log', [
            'dataProvider' => $dataProvider,
            'pagination' => $dataProvider->pagination,
            'filters' => $filters,
            'merchantContext' => $merchantContext,
            'pageSizeOptions' => $this->pageSizeOptions(),
        ]);
    }

    public function actionErrorLog(): string
    {
        $queryService = new AppLogQueryService();
        $filters = $this->requestParams();
        $merchantContext = $this->merchantContext($filters);
        $pageSize = $this->pageSize($filters['page_size'] ?? null);
        $filters['page_size'] = $pageSize;
        $dataProvider = new ActiveDataProvider([
            'query' => $queryService->buildErrorLogQuery($filters, $merchantContext['merchant_id']),
            'pagination' => [
                'pageSize' => $pageSize,
                'pageSizeParam' => 'page_size',
            ],
        ]);

        return $this->render('error-log', [
            'dataProvider' => $dataProvider,
            'pagination' => $dataProvider->pagination,
            'filters' => $filters,
            'merchantContext' => $merchantContext,
            'pageSizeOptions' => $this->pageSizeOptions(),
        ]);
    }

    private function requestParams(): array
    {
        $params = Yii::$app->request->get();

        return is_array($params) ? $params : [];
    }

    private function merchantContext(array $params): array
    {
        $identity = $this->staffIdentity();
        $identityMerchantId = $identity === null ? 0 : (int)$identity->merchant_id;
        $canSelectMerchant = $identity !== null && $identity->isSuperAdmin();
        $requestedMerchantId = $this->positiveInteger($params['merchant_id'] ?? null);
        $merchantId = $canSelectMerchant && $requestedMerchantId > 0 ? $requestedMerchantId : $identityMerchantId;

        return [
            'merchant_id' => $merchantId,
            'identity_merchant_id' => $identityMerchantId,
            'can_select_merchant' => $canSelectMerchant,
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

    private function pageSize($value): int
    {
        $pageSize = $this->positiveInteger($value);
        if ($pageSize <= 0) {
            return self::DEFAULT_PAGE_SIZE;
        }

        return min($pageSize, self::MAX_PAGE_SIZE);
    }

    private function pageSizeOptions(): array
    {
        return [
            20 => 20,
            50 => 50,
            100 => 100,
        ];
    }

    private function positiveInteger($value): int
    {
        if (!is_scalar($value) || !preg_match('/^\d+$/', (string)$value)) {
            return 0;
        }

        return (int)$value;
    }
}
