<?php

namespace app\modules\home\controllers\icp;

use app\common\services\upload\QiniuUploadTokenService;
use Throwable;
use Yii;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\Response;

class UploadController extends Controller
{
    public $layout = false;
    public $enableCsrfValidation = false;

    public function behaviors(): array
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'token' => ['GET', 'POST'],
                ],
            ],
        ];
    }

    public function actionToken(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $request = Yii::$app->request;
        $params = array_merge((array)$request->getQueryParams(), (array)$request->getBodyParams());

        try {
            return $this->tokenResponse((new QiniuUploadTokenService())->createToken($params['bucket'] ?? null));
        } catch (Throwable $e) {
            Yii::error([
                'exception' => get_class($e),
            ], 'qiniuUpload');

            return $this->tokenResponse([
                'success' => false,
                'code' => QiniuUploadTokenService::CODE_SERVER_ERROR,
                'message' => '服务暂时不可用。',
                'uptoken' => '',
                'data' => [],
            ]);
        }
    }

    private function tokenResponse(array $result): array
    {
        $success = (bool)($result['success'] ?? false);
        $data = isset($result['data']) && is_array($result['data']) ? $result['data'] : [];
        $uptoken = $success ? (string)($result['uptoken'] ?? ($data['uptoken'] ?? '')) : '';

        if ($success) {
            $data['uptoken'] = $uptoken;
        } else {
            $data = [];
        }

        return [
            'success' => $success,
            'code' => (string)($result['code'] ?? QiniuUploadTokenService::CODE_SERVER_ERROR),
            'message' => (string)($result['message'] ?? '服务暂时不可用。'),
            'uptoken' => $uptoken,
            'data' => $data,
        ];
    }
}
