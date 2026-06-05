<?php

namespace app\modules\icp\controllers;

use app\common\components\StaffBaseController;
use yii\filters\VerbFilter;

class BaseController extends StaffBaseController
{
    public static function jsonPublicRoutes(): array
    {
        return [
            'icp/infosec-dns/plugin-task',
            'icp/infosec-dns/plugin-result',
        ];
    }

    public function behaviors(): array
    {
        $behaviors = parent::behaviors();
        $behaviors['verbs'] = [
            'class' => VerbFilter::class,
            'actions' => $this->verbs(),
        ];

        return $behaviors;
    }

    protected function verbs(): array
    {
        return [];
    }
}
