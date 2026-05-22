<?php

namespace app\modules\home\controllers;

use Throwable;
use Yii;
use yii\web\Controller;
use yii\web\HttpException;

class DefaultController extends Controller
{
    public function actionIndex(): string
    {
        return $this->render('index');
    }

    public function actionError(): string
    {
        $exception = Yii::$app->errorHandler->exception;

        return $this->render('error', [
            'name' => $this->resolveErrorName($exception),
            'message' => $this->resolveErrorMessage($exception),
        ]);
    }

    private function resolveErrorName(?Throwable $exception): string
    {
        if ($exception instanceof HttpException) {
            return $exception->statusCode . ' ' . $exception->getName();
        }

        return $exception === null ? 'Error' : 'Server Error';
    }

    private function resolveErrorMessage(?Throwable $exception): string
    {
        return $exception === null ? '请求处理失败。' : $exception->getMessage();
    }
}
