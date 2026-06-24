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
        $model = new ClientCase();
        $model->layout_type = '1x1';
        $model->is_top = 0;
        $model->sort = 0;
        $model->status = 1;

        if (Yii::$app->request->isPost) {
            $model->load(Yii::$app->request->post());

            if ($model->save()) {
                Yii::$app->session->setFlash('success', 'Case created successfully.');
                return $this->redirect(['index']);
            }

            Yii::$app->session->setFlash('error', $this->firstModelError($model) ?: 'Case create failed.');
        }

        return $this->render('create', [
            'model' => $model,
            'uploadUrl' => Url::to(['/company/upload/image']),
        ]);
    }

    public function actionUpdate(int $id)
    {
        $model = $this->findModel($id);

        if (Yii::$app->request->isPost) {
            $model->load(Yii::$app->request->post());

            if ($model->save()) {
                Yii::$app->session->setFlash('success', 'Case updated successfully.');
                return $this->redirect(['index']);
            }

            Yii::$app->session->setFlash('error', $this->firstModelError($model) ?: 'Case update failed.');
        }

        return $this->render('update', [
            'model' => $model,
            'uploadUrl' => Url::to(['/company/upload/image']),
        ]);
    }

    public function actionDelete(): Response
    {
        if (!Yii::$app->request->isPost) {
            return $this->redirect(['index']);
        }

        $id = (int)Yii::$app->request->post('id', 0);
        $this->findModel($id)->delete();
        Yii::$app->session->setFlash('success', 'Case deleted successfully.');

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
