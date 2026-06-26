<?php

namespace app\modules\company\controllers;

use app\common\components\StaffBaseController;
use app\modules\company\models\ProductCategory;
use Yii;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class ProductCategoryController extends StaffBaseController
{
    public function actionIndex(): string
    {
        $flat = ProductCategory::find()->orderBy(['sort' => SORT_ASC, 'id' => SORT_ASC])->all();
        $tree = ProductCategory::buildTree($flat);

        return $this->render('index', [
            'tree'       => $tree,
            'categories' => $this->parentableCategories(),
        ]);
    }

    public function actionData(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $id    = (int)Yii::$app->request->get('id', 0);
        $model = $this->findModel($id);
        return [
            'id'            => $model->id,
            'parent_id'     => (int)$model->parent_id,
            'name'          => (string)$model->name,
            'image'         => (string)$model->image,
            'panel_columns' => (int)$model->panel_columns,
            'sort'          => (int)$model->sort,
            'status'        => (int)$model->status,
            'full_width'    => (int)$model->full_width,
        ];
    }

    public function actionCreate()
    {
        $isAjax = Yii::$app->request->isAjax;

        $model = new ProductCategory();
        $model->parent_id     = 0;
        $model->level         = 1;
        $model->panel_columns = 4;
        $model->full_width    = 0;
        $model->sort          = 0;
        $model->status        = 1;

        if (Yii::$app->request->isPost) {
            if ($isAjax) {
                Yii::$app->response->format = Response::FORMAT_JSON;
            }

            $post = (array)Yii::$app->request->post('ProductCategory', []);
            $model->load(Yii::$app->request->post());

            $parentId = (int)($post['parent_id'] ?? 0);
            $model->parent_id = $parentId;

            if ($parentId === 0) {
                $model->level = 1;
            } else {
                $parent = ProductCategory::findOne($parentId);
                if ($parent && (int)$parent->level >= 3) {
                    if ($isAjax) {
                        return ['success' => false, 'message' => '最多支持三级分类，三级分类不能再创建子分类'];
                    }
                    Yii::$app->session->setFlash('error', '最多支持三级分类，三级分类不能再创建子分类');
                    return $this->render('create', ['model' => $model, 'categories' => $this->parentableCategories()]);
                }
                $model->level = $parent ? ((int)$parent->level + 1) : 2;
            }

            if ($model->level >= 2 && ($model->image === null || trim((string)$model->image) === '')) {
                if ($isAjax) {
                    return ['success' => false, 'message' => '二三级分类必须上传图片'];
                }
                Yii::$app->session->setFlash('error', '二三级分类必须上传图片');
                return $this->render('create', ['model' => $model, 'categories' => $this->parentableCategories()]);
            }

            if ($model->save()) {
                if ($isAjax) {
                    return ['success' => true, 'message' => '分类创建成功'];
                }
                Yii::$app->session->setFlash('success', '分类创建成功');
                return $this->redirect(['index']);
            }

            if ($isAjax) {
                $errors = $model->getFirstErrors();
                return ['success' => false, 'message' => implode('；', array_values($errors)) ?: '保存失败'];
            }
        }

        return $this->render('create', ['model' => $model, 'categories' => $this->parentableCategories()]);
    }

    public function actionUpdate(int $id)
    {
        $isAjax = Yii::$app->request->isAjax;
        $model  = $this->findModel($id);

        if (Yii::$app->request->isPost) {
            if ($isAjax) {
                Yii::$app->response->format = Response::FORMAT_JSON;
            }

            $post = (array)Yii::$app->request->post('ProductCategory', []);
            $model->load(Yii::$app->request->post());

            $parentId = (int)($post['parent_id'] ?? 0);
            $model->parent_id = $parentId;

            if ($parentId === 0) {
                $model->level = 1;
            } else {
                $parent = ProductCategory::findOne($parentId);
                if ($parent && (int)$parent->level >= 3) {
                    if ($isAjax) {
                        return ['success' => false, 'message' => '最多支持三级分类，三级分类不能再创建子分类'];
                    }
                    Yii::$app->session->setFlash('error', '最多支持三级分类，三级分类不能再创建子分类');
                    return $this->render('update', ['model' => $model, 'categories' => $this->parentableCategories()]);
                }
                $model->level = $parent ? ((int)$parent->level + 1) : 2;
            }

            if ($model->level >= 2 && ($model->image === null || trim((string)$model->image) === '')) {
                if ($isAjax) {
                    return ['success' => false, 'message' => '二三级分类必须上传图片'];
                }
                Yii::$app->session->setFlash('error', '二三级分类必须上传图片');
                return $this->render('update', ['model' => $model, 'categories' => $this->parentableCategories()]);
            }

            if ($model->save()) {
                if ($isAjax) {
                    return ['success' => true, 'message' => '分类更新成功'];
                }
                Yii::$app->session->setFlash('success', '分类更新成功');
                return $this->redirect(['index']);
            }

            if ($isAjax) {
                $errors = $model->getFirstErrors();
                return ['success' => false, 'message' => implode('；', array_values($errors)) ?: '保存失败'];
            }
        }

        return $this->render('update', ['model' => $model, 'categories' => $this->parentableCategories()]);
    }

    public function actionDelete(): Response
    {
        if (!Yii::$app->request->isPost) {
            return $this->redirect(['index']);
        }

        $id = (int)Yii::$app->request->post('id', 0);

        $db = Yii::$app->db;
        $transaction = $db->beginTransaction();
        try {
            $db->createCommand(
                'SELECT id FROM product_category WHERE id = :id FOR UPDATE',
                [':id' => $id]
            )->queryOne();

            $childCount = (int)$db->createCommand(
                'SELECT COUNT(*) FROM product_category WHERE parent_id = :id FOR UPDATE',
                [':id' => $id]
            )->queryScalar();

            if ($childCount > 0) {
                $transaction->rollBack();
                Yii::$app->session->setFlash('error', '该分类下存在子分类，无法删除');
                return $this->redirect(['index']);
            }

            $productCount = (int)$db->createCommand(
                'SELECT COUNT(*) FROM product WHERE category_id = :id FOR UPDATE',
                [':id' => $id]
            )->queryScalar();

            if ($productCount > 0) {
                $transaction->rollBack();
                Yii::$app->session->setFlash('error', '该分类下挂载了产品，无法删除');
                return $this->redirect(['index']);
            }

            $db->createCommand('DELETE FROM product_category WHERE id = :id', [':id' => $id])->execute();
            $transaction->commit();

            Yii::$app->session->setFlash('success', '分类删除成功');
        } catch (\Throwable $e) {
            $transaction->rollBack();
            Yii::$app->session->setFlash('error', '删除失败：' . $e->getMessage());
        }

        return $this->redirect(['index']);
    }

    private function parentableCategories(): array
    {
        return ProductCategory::find()
            ->where(['level' => [1, 2]])
            ->orderBy(['level' => SORT_ASC, 'sort' => SORT_ASC, 'id' => SORT_ASC])
            ->all();
    }

    private function findModel(int $id): ProductCategory
    {
        $model = ProductCategory::findOne($id);
        if ($model === null) {
            throw new NotFoundHttpException('分类不存在');
        }
        return $model;
    }
}
