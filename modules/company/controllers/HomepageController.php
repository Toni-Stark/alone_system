<?php

namespace app\modules\company\controllers;

use app\common\components\StaffBaseController;
use app\modules\company\models\FactoryImage;
use app\modules\company\models\FactoryInfo;
use app\modules\company\models\HomepageAdvantage;
use app\modules\company\models\HomepageBanner;
use app\modules\company\models\HomepageProcess;
use app\modules\company\models\HomepageStats;
use Yii;
use yii\db\ActiveRecord;
use yii\helpers\Url;

class HomepageController extends StaffBaseController
{
    public function actionBanner()
    {
        if (Yii::$app->request->isPost) {
            if ($this->saveRows(HomepageBanner::class, 'HomepageBanner', ['status' => 1, 'sort' => 0])) {
                Yii::$app->session->setFlash('success', 'Banner saved successfully.');
                return $this->redirect(['banner']);
            }
        }

        return $this->render('banner', [
            'models' => HomepageBanner::find()->orderBy(['sort' => SORT_ASC, 'id' => SORT_ASC])->all(),
            'uploadUrl' => Url::to(['/company/upload/image']),
        ]);
    }

    public function actionStats()
    {
        if (Yii::$app->request->isPost) {
            if ($this->saveRows(HomepageStats::class, 'HomepageStats', ['sort' => 0])) {
                Yii::$app->session->setFlash('success', 'Stats saved successfully.');
                return $this->redirect(['stats']);
            }
        }

        return $this->render('stats', [
            'models' => HomepageStats::find()->orderBy(['sort' => SORT_ASC, 'id' => SORT_ASC])->all(),
        ]);
    }

    public function actionProcess()
    {
        if (Yii::$app->request->isPost) {
            if ($this->saveRows(HomepageProcess::class, 'HomepageProcess', ['sort' => 0])) {
                Yii::$app->session->setFlash('success', 'Process saved successfully.');
                return $this->redirect(['process']);
            }
        }

        return $this->render('process', [
            'models' => HomepageProcess::find()->orderBy(['sort' => SORT_ASC, 'step' => SORT_ASC, 'id' => SORT_ASC])->all(),
        ]);
    }

    public function actionAdvantage()
    {
        if (Yii::$app->request->isPost) {
            if ($this->saveRows(HomepageAdvantage::class, 'HomepageAdvantage', ['sort' => 0])) {
                Yii::$app->session->setFlash('success', 'Advantages saved successfully.');
                return $this->redirect(['advantage']);
            }
        }

        return $this->render('advantage', [
            'models' => HomepageAdvantage::find()->orderBy(['sort' => SORT_ASC, 'id' => SORT_ASC])->all(),
        ]);
    }

    public function actionFactory()
    {
        $model = FactoryInfo::find()->orderBy(['id' => SORT_ASC])->one();
        if ($model === null) {
            $model = new FactoryInfo();
            $model->name = 'BAFULL';
        }

        if (Yii::$app->request->isPost) {
            $model->load(Yii::$app->request->post());

            if ($model->save() && $this->saveRows(FactoryImage::class, 'FactoryImage', ['is_gallery' => 1, 'sort' => 0])) {
                Yii::$app->session->setFlash('success', 'Factory information saved successfully.');
                return $this->redirect(['factory']);
            }

            Yii::$app->session->setFlash('error', $this->firstModelError($model) ?: 'Factory information save failed.');
        }

        return $this->render('factory', [
            'model' => $model,
            'images' => FactoryImage::find()->orderBy(['sort' => SORT_ASC, 'id' => SORT_ASC])->all(),
            'uploadUrl' => Url::to(['/company/upload/image']),
        ]);
    }

    /**
     * @param class-string<ActiveRecord> $modelClass
     */
    private function saveRows(string $modelClass, string $postKey, array $defaults): bool
    {
        $rows = Yii::$app->request->post($postKey, []);
        if (!is_array($rows)) {
            return true;
        }

        $rows = $this->normalizeRows($rows);
        foreach ($rows as $index => $row) {
            if (!is_array($row)) {
                continue;
            }

            $id = (int)($row['id'] ?? 0);
            $delete = !empty($row['_delete']) || !empty($row['delete']);

            if ($delete) {
                if ($id > 0) {
                    $modelClass::deleteAll(['id' => $id]);
                }
                continue;
            }

            if ($id <= 0 && $this->isEmptyRow($row)) {
                continue;
            }

            $model = $id > 0 ? $modelClass::findOne($id) : new $modelClass();
            if ($model === null) {
                continue;
            }

            foreach ($defaults as $attribute => $value) {
                if ($model->isNewRecord && !$model->hasAttribute($attribute)) {
                    continue;
                }
                if ($model->isNewRecord && ($model->$attribute === null || $model->$attribute === '')) {
                    $model->$attribute = $value;
                }
            }

            $data = $row;
            unset($data['id'], $data['_delete'], $data['delete']);
            if ($model->hasAttribute('sort') && (!isset($data['sort']) || $data['sort'] === '')) {
                $data['sort'] = $index * 10;
            }

            $model->setAttributes($data);
            if (!$model->save()) {
                Yii::$app->session->setFlash('error', $this->firstModelError($model) ?: 'Save failed.');
                return false;
            }
        }

        return true;
    }

    private function normalizeRows(array $rows): array
    {
        foreach (array_keys($rows) as $key) {
            if (!is_int($key)) {
                return [$rows];
            }
        }

        return $rows;
    }

    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $key => $value) {
            if (in_array($key, ['id', '_delete', 'delete'], true)) {
                continue;
            }
            if (is_array($value)) {
                if (!$this->isEmptyRow($value)) {
                    return false;
                }
                continue;
            }
            if (trim((string)$value) !== '') {
                return false;
            }
        }

        return true;
    }

    private function firstModelError(ActiveRecord $model): string
    {
        $errors = $model->getFirstErrors();
        if (empty($errors)) {
            return '';
        }

        return (string)reset($errors);
    }
}
