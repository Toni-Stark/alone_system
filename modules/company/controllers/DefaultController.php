<?php

namespace app\modules\company\controllers;

use app\common\components\StaffBaseController;
use app\modules\company\models\ClientCase;
use app\modules\company\models\FactoryImage;
use app\modules\company\models\FactoryInfo;
use app\modules\company\models\HomepageBanner;
use app\modules\company\models\Product;
use app\modules\company\models\ProductCategory;
use app\modules\company\models\ProductImage;
use yii\web\NotFoundHttpException;

class DefaultController extends StaffBaseController
{
    private const FRONTEND_LAYOUT = '@app/modules/company/views/layouts/frontend';
    private const FRONTEND_ACTION_IDS = [
        'index', 'products', 'product-detail', 'factory', 'cases', 'category-detail',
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
        $banners = HomepageBanner::find()
            ->where(['status' => 1])
            ->orderBy(['sort' => SORT_ASC, 'id' => SORT_ASC])
            ->all();
        $factoryInfo   = FactoryInfo::find()->orderBy(['id' => SORT_ASC])->one();
        $topCategories = ProductCategory::find()
            ->where(['level' => 1, 'status' => 1])
            ->orderBy(['sort' => SORT_ASC, 'id' => SORT_ASC])
            ->all();
        $homeCases = ClientCase::find()
            ->where(['is_top' => 1])
            ->orderBy(['sort' => SORT_ASC, 'id' => SORT_ASC])
            ->limit(6)
            ->all();
        return $this->renderFrontend('index', [
            'banners'        => $banners,
            'factoryInfo'    => $factoryInfo,
            'topCategories'  => $topCategories,
            'homeCases'      => $homeCases,
        ]);
    }

    public function actionProducts(): string
    {
        $flat = ProductCategory::find()
            ->where(['status' => 1])
            ->orderBy(['level' => SORT_ASC, 'sort' => SORT_ASC, 'id' => SORT_ASC])
            ->all();
        $categories = ProductCategory::buildTree($flat);
        return $this->renderFrontend('products', ['categories' => $categories]);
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
        $factoryInfo = FactoryInfo::find()->orderBy(['id' => SORT_ASC])->one();
        $galleryImages = FactoryImage::find()
            ->where(['is_gallery' => 1])
            ->orderBy(['sort' => SORT_ASC, 'id' => SORT_ASC])
            ->all();
        return $this->renderFrontend('factory', [
            'factoryInfo'   => $factoryInfo,
            'galleryImages' => $galleryImages,
        ]);
    }

    public function actionCategoryDetail(int $id): string
    {
        $category = ProductCategory::findOne(['id' => $id, 'status' => 1]);
        if ($category === null) {
            throw new NotFoundHttpException();
        }

        $parent = ($category->parent_id > 0)
            ? ProductCategory::findOne($category->parent_id)
            : null;

        $grandparent = ($parent !== null && $parent->parent_id > 0)
            ? ProductCategory::findOne($parent->parent_id)
            : null;

        // Check for sub-categories (level+1 children)
        $children = ProductCategory::find()
            ->where(['parent_id' => $id, 'status' => 1])
            ->orderBy(['sort' => SORT_ASC, 'id' => SORT_ASC])
            ->all();

        // Only load products when this is a leaf (no children)
        $products = [];
        if (empty($children)) {
            $products = Product::find()
                ->where(['category_id' => $id, 'status' => 1])
                ->orderBy(['is_top' => SORT_DESC, 'sort' => SORT_ASC, 'id' => SORT_ASC])
                ->all();
        }

        return $this->renderFrontend('category-detail', [
            'category'    => $category,
            'parent'      => $parent,
            'grandparent' => $grandparent,
            'children'    => $children,
            'products'    => $products,
        ]);
    }

    public function actionCases(): string
    {
        $cases = ClientCase::find()
            ->where(['status' => 1])
            ->orderBy(['sort' => SORT_ASC, 'id' => SORT_ASC])
            ->all();
        return $this->renderFrontend('cases', ['cases' => $cases]);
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
