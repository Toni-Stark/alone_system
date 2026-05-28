<?php

namespace app\modules\icp\controllers;

class ToolController extends BaseController
{
    public function actionIpQuery(): string
    {
        return $this->render('ip-query');
    }
}
