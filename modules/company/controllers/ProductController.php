<?php

namespace app\modules\company\controllers;

use app\common\components\StaffBaseController;
use app\modules\company\models\Product;
use app\modules\company\models\ProductCategory;
use app\modules\company\models\ProductImage;
use Yii;
use yii\data\ActiveDataProvider;
use yii\helpers\HtmlPurifier;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class ProductController extends StaffBaseController
{
    public function actionIndex(): string
    {
        $query = Product::find();

        $categoryId = Yii::$app->request->get('category_id', '');
        $status     = Yii::$app->request->get('status', '');
        $keyword    = (string)Yii::$app->request->get('keyword', '');

        if ($categoryId !== '') {
            $query->andWhere(['category_id' => (int)$categoryId]);
        }
        if ($status !== '') {
            $query->andWhere(['status' => (int)$status]);
        }
        if ($keyword !== '') {
            $query->andWhere(['like', 'name', $keyword]);
        }

        $dataProvider = new ActiveDataProvider([
            'query'      => $query->orderBy(['sort' => SORT_ASC, 'id' => SORT_DESC]),
            'pagination' => ['pageSize' => 20],
        ]);

        $categories = ProductCategory::find()->orderBy(['sort' => SORT_ASC])->all();

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'categories'   => $categories,
        ]);
    }

    public function actionCreate()
    {
        $model = new Product();
        $model->status      = 1;
        $model->is_top      = 0;
        $model->sort        = 0;
        $model->category_id = 0;

        if (Yii::$app->request->isPost) {
            $post = (array)Yii::$app->request->post('Product', []);
            $model->load(Yii::$app->request->post());

            $categoryId = (int)($post['category_id'] ?? 0);
            $model->category_id = $categoryId;

            $category = ProductCategory::findOne($categoryId);
            if ($category === null || !$category->isLeaf()) {
                Yii::$app->session->setFlash('error', '产品只能挂在末级分类（无子分类的节点）');
                return $this->render('create', [
                    'model'      => $model,
                    'categories' => ProductCategory::find()->orderBy(['sort' => SORT_ASC])->all(),
                ]);
            }

            if ($model->description !== null && trim($model->description) !== '') {
                $model->description = HtmlPurifier::process($model->description);
            }

            if ($model->save()) {
                Yii::$app->session->setFlash('success', '产品创建成功');
                return $this->redirect(['index']);
            }
        }

        return $this->render('create', [
            'model'      => $model,
            'categories' => ProductCategory::find()->orderBy(['sort' => SORT_ASC])->all(),
        ]);
    }

    public function actionUpdate(int $id)
    {
        $model = $this->findModel($id);

        if (Yii::$app->request->isPost) {
            $post = (array)Yii::$app->request->post('Product', []);
            $model->load(Yii::$app->request->post());

            $categoryId = (int)($post['category_id'] ?? 0);
            $model->category_id = $categoryId;

            $category = ProductCategory::findOne($categoryId);
            if ($category === null || !$category->isLeaf()) {
                Yii::$app->session->setFlash('error', '产品只能挂在末级分类（无子分类的节点）');
                return $this->render('update', [
                    'model'      => $model,
                    'categories' => ProductCategory::find()->orderBy(['sort' => SORT_ASC])->all(),
                ]);
            }

            if ($model->description !== null && trim($model->description) !== '') {
                $model->description = HtmlPurifier::process($model->description);
            }

            if ($model->save()) {
                Yii::$app->session->setFlash('success', '产品更新成功');
                return $this->redirect(['index']);
            }
        }

        return $this->render('update', [
            'model'      => $model,
            'categories' => ProductCategory::find()->orderBy(['sort' => SORT_ASC])->all(),
        ]);
    }

    public function actionDelete(): Response
    {
        if (!Yii::$app->request->isPost) {
            return $this->redirect(['index']);
        }

        $id    = (int)Yii::$app->request->post('id', 0);
        $model = $this->findModel($id);

        $transaction = Yii::$app->db->beginTransaction();
        try {
            ProductImage::deleteAll(['product_id' => $model->id]);
            $model->delete();
            $transaction->commit();
            Yii::$app->session->setFlash('success', '产品删除成功');
        } catch (\Throwable $e) {
            $transaction->rollBack();
            Yii::$app->session->setFlash('error', '删除失败：' . $e->getMessage());
        }

        return $this->redirect(['index']);
    }

    public function actionBatch(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $body   = (string)Yii::$app->request->rawBody;
        $data   = json_decode($body, true);
        $ids    = isset($data['ids']) && is_array($data['ids']) ? $data['ids'] : [];
        $action = isset($data['action']) ? (string)$data['action'] : '';

        $ids = array_values(array_filter(array_map('intval', $ids)));

        if (empty($ids) || !in_array($action, ['on_shelf', 'off_shelf', 'delete'], true)) {
            Yii::$app->response->statusCode = 400;
            return ['success' => false, 'message' => '参数错误'];
        }

        $affected = 0;

        if ($action === 'delete') {
            $transaction = Yii::$app->db->beginTransaction();
            try {
                ProductImage::deleteAll(['product_id' => $ids]);
                $affected = (int)Product::deleteAll(['id' => $ids]);
                $transaction->commit();
            } catch (\Throwable $e) {
                $transaction->rollBack();
                Yii::$app->response->statusCode = 500;
                return ['success' => false, 'message' => $e->getMessage()];
            }
        } else {
            $statusValue = ($action === 'on_shelf') ? 1 : 0;
            $affected    = (int)Product::updateAll(['status' => $statusValue], ['id' => $ids]);
        }

        return ['success' => true, 'affected' => $affected];
    }

    public function actionChildren(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $parentId = (int)Yii::$app->request->get('parent_id', 0);
        return ProductCategory::find()
            ->select(['id', 'name'])
            ->where(['parent_id' => $parentId, 'status' => 1])
            ->orderBy(['sort' => SORT_ASC])
            ->asArray()
            ->all();
    }

    private function findModel(int $id): Product
    {
        $model = Product::findOne($id);
        if ($model === null) {
            throw new NotFoundHttpException('产品不存在');
        }
        return $model;
    }
}
