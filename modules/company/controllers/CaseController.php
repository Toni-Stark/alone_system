<?php

namespace app\modules\company\controllers;

use app\common\components\StaffBaseController;
use app\modules\company\models\ClientCase;
use Yii;
use yii\data\ActiveDataProvider;
use yii\helpers\Url;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class CaseController extends StaffBaseController
{
    public function actionIndex(): string
    {
        $query = ClientCase::find();

        $status = Yii::$app->request->get('status', '');
        $keyword = (string)Yii::$app->request->get('keyword', '');

        if ($status !== '') {
            $query->andWhere(['status' => (int)$status]);
        }
        if ($keyword !== '') {
            $query->andWhere(['like', 'title', $keyword]);
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query->orderBy(['sort' => SORT_ASC, 'id' => SORT_DESC]),
            'pagination' => ['pageSize' => 20],
        ]);

        return $this->render('index', ['dataProvider' => $dataProvider]);
    }

    public function actionCreate()
    {
        $isAjax = Yii::$app->request->isAjax;
        $model  = new ClientCase();
        $model->layout_type = '1x1';
        $model->is_top      = 0;
        $model->sort        = 0;
        $model->status      = 1;

        if (Yii::$app->request->isPost) {
            if ($isAjax) {
                Yii::$app->response->format = Response::FORMAT_JSON;
            }
            $model->load(Yii::$app->request->post());
            if ($model->save()) {
                if ($isAjax) {
                    return ['success' => true, 'message' => '案例创建成功'];
                }
                Yii::$app->session->setFlash('success', '案例创建成功');
                return $this->redirect(['index']);
            }
            $err = $this->firstModelError($model) ?: '保存失败';
            if ($isAjax) {
                return ['success' => false, 'message' => $err];
            }
            Yii::$app->session->setFlash('error', $err);
        }

        return $this->render('create', [
            'model'     => $model,
            'uploadUrl' => Url::to(['/company/upload/image']),
        ]);
    }

    public function actionUpdate(int $id)
    {
        $isAjax = Yii::$app->request->isAjax;
        $model  = $this->findModel($id);

        if (Yii::$app->request->isPost) {
            if ($isAjax) {
                Yii::$app->response->format = Response::FORMAT_JSON;
            }
            $model->load(Yii::$app->request->post());
            if ($model->save()) {
                if ($isAjax) {
                    return ['success' => true, 'message' => '案例更新成功'];
                }
                Yii::$app->session->setFlash('success', '案例更新成功');
                return $this->redirect(['index']);
            }
            $err = $this->firstModelError($model) ?: '保存失败';
            if ($isAjax) {
                return ['success' => false, 'message' => $err];
            }
            Yii::$app->session->setFlash('error', $err);
        }

        return $this->render('update', [
            'model'     => $model,
            'uploadUrl' => Url::to(['/company/upload/image']),
        ]);
    }

    public function actionData(int $id): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $model = $this->findModel($id);
        return [
            'id'          => $model->id,
            'title'       => (string)$model->title,
            'image'       => (string)$model->image,
            'layout_type' => (string)$model->layout_type,
            'is_top'      => (int)$model->is_top,
            'sort'        => (int)$model->sort,
            'status'      => (int)$model->status,
        ];
    }

    public function actionDelete(): Response
    {
        if (!Yii::$app->request->isPost) {
            return $this->redirect(['index']);
        }

        $id = (int)Yii::$app->request->post('id', 0);
        $this->findModel($id)->delete();
        Yii::$app->session->setFlash('success', '案例删除成功');

        return $this->redirect(['index']);
    }

    private function findModel(int $id): ClientCase
    {
        $model = ClientCase::findOne($id);
        if ($model === null) {
            throw new NotFoundHttpException('Case not found.');
        }

        return $model;
    }

    private function firstModelError(ClientCase $model): string
    {
        $errors = $model->getFirstErrors();
        if (empty($errors)) {
            return '';
        }

        return (string)reset($errors);
    }
}
