<?php

namespace app\modules\icp\controllers;

use app\common\services\icp\IcpBeianQueryService;
use Throwable;
use Yii;
use yii\web\Response;

class ToolController extends BaseController
{
    public function actionIpQuery(): string
    {
        return $this->render('ip-query');
    }

    public function actionIcpQuery(): string
    {
        return $this->render('icp-query');
    }

    public function actionIcpQuerySearch(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        if (!Yii::$app->request->isPost) {
            return $this->jsonResult(false, 'REQUEST_INVALID', '仅支持 POST 请求。');
        }

        $input = $this->readIcpQueryDomains();
        if (!$input['success']) {
            return $this->jsonResult(false, 'REQUEST_INVALID', $input['message']);
        }

        try {
            $result = (new IcpBeianQueryService())->query($input['domains']);
        } catch (Throwable $e) {
            Yii::error([
                'event' => 'icp_beian_query_failed',
                'error' => $e->getMessage(),
            ], __METHOD__);

            return $this->jsonResult(false, 'SERVER_ERROR', '备案查询失败，请稍后重试。');
        }

        return $this->normalizeIcpQueryResult($result);
    }

    private function readIcpQueryDomains(): array
    {
        $request = Yii::$app->request;
        if (stripos((string)$request->contentType, 'application/json') !== false) {
            $rawBody = trim((string)$request->rawBody);
            if ($rawBody === '') {
                return [
                    'success' => true,
                    'domains' => '',
                    'message' => '',
                ];
            }

            $decoded = json_decode($rawBody, true);
            if (!is_array($decoded) || json_last_error() !== JSON_ERROR_NONE) {
                return [
                    'success' => false,
                    'domains' => '',
                    'message' => 'JSON 请求格式不正确。',
                ];
            }

            return [
                'success' => true,
                'domains' => $decoded['domains'] ?? '',
                'message' => '',
            ];
        }

        return [
            'success' => true,
            'domains' => $request->post('domains', ''),
            'message' => '',
        ];
    }

    private function normalizeIcpQueryResult(array $result): array
    {
        $items = $result['data']['items'] ?? [];
        if (!is_array($items)) {
            $items = [];
        }

        return [
            'success' => (bool)($result['success'] ?? false),
            'code' => (string)($result['code'] ?? 'SERVER_ERROR'),
            'message' => (string)($result['message'] ?? '备案查询失败。'),
            'data' => [
                'items' => array_values(array_map(
                    static fn($item): array => is_array($item) ? [
                        'input' => (string)($item['input'] ?? ''),
                        'domain' => (string)($item['domain'] ?? ''),
                        'beianNo' => (string)($item['beianNo'] ?? ''),
                        'error' => (string)($item['error'] ?? ''),
                    ] : [
                        'input' => '',
                        'domain' => '',
                        'beianNo' => '',
                        'error' => '查询结果格式异常。',
                    ],
                    $items
                )),
            ],
        ];
    }

    private function jsonResult(bool $success, string $code, string $message, array $items = []): array
    {
        return [
            'success' => $success,
            'code' => $code,
            'message' => $message,
            'data' => [
                'items' => $items,
            ],
        ];
    }
}
