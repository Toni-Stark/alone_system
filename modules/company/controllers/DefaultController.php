<?php

namespace app\modules\company\controllers;

use app\common\components\StaffBaseController;
use app\modules\company\models\Product;
use app\modules\company\models\ProductImage;
use yii\web\NotFoundHttpException;

class DefaultController extends StaffBaseController
{
    private const FRONTEND_LAYOUT = '@app/modules/company/views/layouts/frontend';
    private const FRONTEND_ACTION_IDS = [
        'index', 'products', 'product-detail', 'factory', 'cases',
        'kitchen-cabinet', 'furniture-bedroom', 'furniture-dining', 'furniture-living',
    ];

    public function beforeAction($action): bool
    {
        if ($this->isFrontendAction($action->id)) {
            $this->layout = self::FRONTEND_LAYOUT;
            return \yii\web\Controller::beforeAction($action);
        }

        return parent::beforeAction($action);
    }

    protected function shouldCheckActionPermission(): bool
    {
        return $this->action === null || !$this->isFrontendAction($this->action->id);
    }

    public function actionIndex(): string
    {
        return $this->renderFrontend('index');
    }

    public function actionProducts(): string
    {
        return $this->renderFrontend('products');
    }

    public function actionProductDetail(int $id): string
    {
        if ($id <= 0) {
            throw new NotFoundHttpException();
        }

        $product = Product::findOne($id);
        if ($product === null) {
            throw new NotFoundHttpException();
        }

        $images = ProductImage::find()
            ->where(['product_id' => $product->id])
            ->orderBy(['sort' => SORT_ASC, 'id' => SORT_ASC])
            ->all();

        return $this->renderFrontend('product-detail', [
            'product' => $product,
            'images'  => $images,
        ]);
    }

    public function actionFactory(): string
    {
        return $this->renderFrontend('factory');
    }

    public function actionCases(): string
    {
        return $this->renderFrontend('cases');
    }

    public function actionKitchenCabinet(): string
    {
        return $this->renderFrontend('kitchen-cabinet');
    }

    public function actionFurnitureBedroom(): string
    {
        return $this->renderFrontend('furniture-bedroom');
    }

    public function actionFurnitureDining(): string
    {
        return $this->renderFrontend('furniture-dining');
    }

    public function actionFurnitureLiving(): string
    {
        return $this->renderFrontend('furniture-living');
    }

    private function isFrontendAction(?string $actionId): bool
    {
        return $actionId !== null && in_array($actionId, self::FRONTEND_ACTION_IDS, true);
    }

    private function renderFrontend(string $view, array $params = []): string
    {
        $this->layout = self::FRONTEND_LAYOUT;
        $content = $this->renderPartial($view, $params);
        $this->layout = self::FRONTEND_LAYOUT;

        return $this->renderContent($content);
    }
}
