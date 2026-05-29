<?php

namespace app\controllers;

use app\common\services\applog\AppLogService;
use Throwable;
use Yii;
use yii\web\Controller;
use yii\web\Response;

class SiteController extends Controller
{
    public $layout = false;

    public function actionIndex(): Response
    {
        return $this->redirect(['/home/default/application']);
    }

    public function actionError(): string
    {
        $exception = Yii::$app->errorHandler->exception;
        $this->recordExceptionLog($exception);

        if ($exception instanceof Throwable) {
            $name = $exception->getCode() ? 'Error ' . $exception->getCode() : 'Error';
            $message = $exception->getMessage();
        } else {
            $name = 'Error';
            $message = 'The requested page could not be displayed.';
        }

        Yii::$app->response->format = Response::FORMAT_HTML;

        return $this->render('error', [
            'name' => $name,
            'message' => $message,
            'exception' => $exception,
        ]);
    }

    private function recordExceptionLog(?Throwable $exception): void
    {
        try {
            AppLogService::addExceptionLog($exception, 'site');
        } catch (Throwable $e) {
        }
    }
}
