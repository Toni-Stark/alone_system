<?php

namespace app\controllers;

use Throwable;
use Yii;
use yii\web\Controller;
use yii\web\Response;

class SiteController extends Controller
{
    public $layout = false;

    public function actionIndex(): string
    {
        $this->layout = 'main';

        return $this->render('index');
    }

    public function actionError(): string
    {
        $exception = Yii::$app->errorHandler->exception;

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
}
