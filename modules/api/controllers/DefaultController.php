<?php

namespace app\modules\api\controllers;

use yii\web\Controller;
use yii\web\Response;

class DefaultController extends Controller
{
    public $layout = false;

    public function actionIndex(): array
    {
        \Yii::$app->response->format = Response::FORMAT_JSON;

        return [
            'status' => 'placeholder',
            'message' => '当前版本未接入真实同步接口。',
        ];
    }
}
