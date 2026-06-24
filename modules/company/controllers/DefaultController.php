<?php

namespace app\modules\company\controllers;

use app\common\components\StaffBaseController;
use yii\web\NotFoundHttpException;

class DefaultController extends StaffBaseController
{
    private const FRONTEND_ACTION_IDS = [
        'index', 'products', 'product-detail', 'factory', 'cases',
        'kitchen-cabinet', 'furniture-bedroom', 'furniture-dining', 'furniture-living',
    ];

    protected function shouldCheckActionPermission(): bool
    {
        return $this->action === null || !in_array($this->action->id, self::FRONTEND_ACTION_IDS, true);
    }

    public function actionIndex(): string
    {
        return $this->render('index');
    }

    public function actionProducts(): string
    {
        $this->layout = '@app/modules/company/views/layouts/frontend';
        return $this->render('products');
    }

    public function actionProductDetail(int $id): string
    {
        $this->layout = '@app/modules/company/views/layouts/frontend';
        if ($id <= 0) {
            throw new NotFoundHttpException();
        }
        return $this->render('product-detail', ['id' => $id]);
    }

    public function actionFactory(): string
    {
        $this->layout = '@app/modules/company/views/layouts/frontend';
        return $this->render('factory');
    }

    public function actionCases(): string
    {
        $this->layout = '@app/modules/company/views/layouts/frontend';
        return $this->render('cases');
    }

    public function actionKitchenCabinet(): string
    {
        $this->layout = '@app/modules/company/views/layouts/frontend';
        return $this->render('kitchen-cabinet');
    }

    public function actionFurnitureBedroom(): string
    {
        $this->layout = '@app/modules/company/views/layouts/frontend';
        return $this->render('furniture-bedroom');
    }

    public function actionFurnitureDining(): string
    {
        $this->layout = '@app/modules/company/views/layouts/frontend';
        return $this->render('furniture-dining');
    }

    public function actionFurnitureLiving(): string
    {
        $this->layout = '@app/modules/company/views/layouts/frontend';
        return $this->render('furniture-living');
    }
}
