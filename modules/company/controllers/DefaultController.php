<?php

namespace app\modules\company\controllers;

use app\common\components\StaffBaseController;

class DefaultController extends StaffBaseController
{
    protected function shouldCheckActionPermission(): bool
    {
        return $this->action === null || $this->action->id !== 'index';
    }

    public function actionIndex(): string
    {
        return $this->render('index');
    }
}
