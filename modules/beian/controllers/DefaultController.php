<?php

namespace app\modules\beian\controllers;

use app\common\components\StaffBaseController;

class DefaultController extends StaffBaseController
{
    public function actionIndex(): string
    {
        return $this->render('index');
    }
}
