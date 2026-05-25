<?php

namespace app\modules\home\controllers;

use app\common\services\auth\CaptchaService;
use Yii;
use yii\web\Controller;
use yii\web\Response;

class UserController extends Controller
{
    public $layout = false;

    public function actionLogin()
    {
        $request = Yii::$app->request;

        if ($request->getIsPost()) {
            Yii::$app->response->format = Response::FORMAT_JSON;

            return Yii::$app->staffAuth->login(
                (string)$request->post('username', ''),
                (string)$request->post('password', ''),
                (string)$request->post('captcha', ''),
                (bool)$request->post('remember', false)
            );
        }

        return $this->render('login', [
            'loginUrl' => ['/home/user/login'],
            'captchaUrl' => ['/home/user/captcha'],
        ]);
    }

    public function actionCaptcha(): string
    {
        return (new CaptchaService())->generateResponse(Yii::$app->response);
    }

    public function actionLogout(): Response
    {
        Yii::$app->staffAuth->logout();

        return $this->redirect(['/home/user/login']);
    }
}
