<?php

namespace app\modules\home\controllers\icp;

use app\common\services\upload\QiniuUploadTokenService;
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

        return (new QiniuUploadTokenService())->createToken($params['bucket'] ?? null);
    }
}
