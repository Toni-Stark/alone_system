<?php

namespace app\modules\icp\controllers;

use app\common\services\applog\AppLogQueryService;
use app\common\services\backend\BackendRequestContextService;
use yii\data\ActiveDataProvider;

class SystemController extends BaseController
{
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
        $contextService = new BackendRequestContextService();
        $filters = $contextService->requestParams();
        $merchantContext = $contextService->merchantContext($filters);
        $pageSize = $contextService->pageSize($filters['page_size'] ?? null);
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
            'pageSizeOptions' => $contextService->pageSizeOptions(),
        ]);
    }

    public function actionErrorLog(): string
    {
        $queryService = new AppLogQueryService();
        $contextService = new BackendRequestContextService();
        $filters = $contextService->requestParams();
        $merchantContext = $contextService->merchantContext($filters);
        $pageSize = $contextService->pageSize($filters['page_size'] ?? null);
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
            'pageSizeOptions' => $contextService->pageSizeOptions(),
        ]);
    }
}
