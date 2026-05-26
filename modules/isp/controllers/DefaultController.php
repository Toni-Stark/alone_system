<?php

namespace app\modules\isp\controllers;

use app\common\components\StaffBaseController;

class DefaultController extends StaffBaseController
{
    public function actionIndex(): string
    {
        return $this->render('index');
    }
}
