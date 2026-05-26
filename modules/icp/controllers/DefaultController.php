<?php

namespace app\modules\icp\controllers;

class DefaultController extends BaseController
{
    public function actionIndex(): string
    {
        return $this->render('index');
    }
}
