<?php

namespace app\modules\home\controllers\rbac;

use Yii;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\Response;

class BaseController extends Controller
{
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
            'save' => ['POST'],
            'create' => ['POST'],
            'update' => ['POST'],
            'delete' => ['POST'],
            'status' => ['POST'],
            'toggle-status' => ['POST'],
            'batch-delete' => ['POST'],
            'batch-status' => ['POST'],
        ];
    }

    protected function jsonSuccess(string $message = '操作成功', array $data = []): array
    {
        return $this->jsonResponse(true, $message, $data);
    }

    protected function jsonFailure(string $message = '操作失败', array $data = []): array
    {
        return $this->jsonResponse(false, $message, $data);
    }

    protected function flashSuccess(string $message = '操作成功'): void
    {
        Yii::$app->session->setFlash('success', $message);
    }

    protected function flashFailure(string $message = '操作失败'): void
    {
        Yii::$app->session->setFlash('error', $message);
    }

    private function jsonResponse(bool $success, string $message, array $data = []): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        return [
            'success' => $success,
            'message' => $message,
            'data' => $data,
        ];
    }
}
