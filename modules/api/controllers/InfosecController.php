<?php

namespace app\modules\api\controllers;

use app\common\services\infosec\InfosecDnsApiAuthService;
use app\common\services\infosec\InfosecDnsReceiveService;
use app\common\services\infosec\InfosecDnsResultSyncService;
use Throwable;
use Yii;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\Response;

class InfosecController extends Controller
{
    public $layout = false;
    public $enableCsrfValidation = false;

    private InfosecDnsApiAuthService $authService;
    private InfosecDnsReceiveService $receiveService;
    private InfosecDnsResultSyncService $resultSyncService;

    public function init(): void
    {
        parent::init();

        $this->authService = new InfosecDnsApiAuthService();
        $this->receiveService = new InfosecDnsReceiveService();
        $this->resultSyncService = new InfosecDnsResultSyncService();
    }

    public function behaviors(): array
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'received' => ['POST'],
                    'result' => ['GET', 'POST'],
                    'info-sec-dns-sync' => ['GET', 'POST'],
                ],
            ],
        ];
    }

    public function actionReceived(): array
    {
        $request = Yii::$app->request;
        $rawBody = (string)$request->getRawBody();
        $auth = $this->authService->authenticate($request, $rawBody);
        if (empty($auth['success'])) {
            return $this->jsonResponse($auth);
        }

        try {
            return $this->jsonResponse($this->receiveService->receiveWithAuth($rawBody, $auth));
        } catch (Throwable $e) {
            Yii::error([
                'message' => $e->getMessage(),
                'merchant_id' => (int)($auth['merchant_id'] ?? 0),
            ], 'infosec_dns_received');

            return $this->jsonResponse([
                'success' => false,
                'code' => 'SERVER_ERROR',
                'message' => '服务端处理失败。',
                'data' => [],
            ]);
        }
    }

    public function actionResult(): array
    {
        $request = Yii::$app->request;
        $rawBody = (string)$request->getRawBody();
        $auth = $this->authService->authenticate($request, $rawBody);
        if (empty($auth['success'])) {
            return $this->jsonResponse($auth);
        }

        try {
            return $this->jsonResponse($this->resultSyncService->sync(
                $this->requestParams($rawBody),
                (int)$auth['merchant_id']
            ));
        } catch (Throwable $e) {
            Yii::error([
                'message' => $e->getMessage(),
                'merchant_id' => (int)($auth['merchant_id'] ?? 0),
            ], 'infosec_dns_result');

            return $this->jsonResponse([
                'success' => false,
                'code' => 'SERVER_ERROR',
                'message' => '服务端处理失败。',
                'data' => [
                    'items' => [],
                    'next_cursor' => 0,
                    'has_more' => false,
                ],
            ]);
        }
    }

    public function actionInfoSecDnsSync(): array
    {
        $request = Yii::$app->request;
        $rawBody = (string)$request->getRawBody();
        $auth = $this->authService->authenticate($request, $rawBody);
        if (empty($auth['success'])) {
            return $this->jsonResponse($auth);
        }

        try {
            return $this->jsonResponse($this->resultSyncService->syncInfoSecDns(
                $this->requestParams($rawBody),
                (int)$auth['merchant_id']
            ));
        } catch (Throwable $e) {
            Yii::error([
                'message' => $e->getMessage(),
                'merchant_id' => (int)($auth['merchant_id'] ?? 0),
            ], 'infosec_dns_sync');

            return $this->jsonResponse([
                'success' => false,
                'code' => 'SERVER_ERROR',
                'message' => '服务端处理失败。',
                'data' => [
                    'items' => [],
                    'next_cursor' => 0,
                    'has_more' => false,
                ],
            ]);
        }
    }

    private function requestParams(string $rawBody): array
    {
        $request = Yii::$app->request;
        $params = array_merge((array)$request->getQueryParams(), (array)$request->getBodyParams());
        $jsonParams = $this->jsonParams($rawBody);

        return array_merge($params, $jsonParams);
    }

    private function jsonParams(string $rawBody): array
    {
        $rawBody = trim($rawBody);
        if ($rawBody === '') {
            return [];
        }

        $decoded = json_decode($rawBody, true);
        return is_array($decoded) ? $decoded : [];
    }

    private function jsonResponse(array $result): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        return [
            'success' => (bool)($result['success'] ?? false),
            'code' => (string)($result['code'] ?? 'SERVER_ERROR'),
            'message' => (string)($result['message'] ?? '服务端处理失败。'),
            'data' => isset($result['data']) && is_array($result['data']) ? $result['data'] : [],
        ];
    }
}
