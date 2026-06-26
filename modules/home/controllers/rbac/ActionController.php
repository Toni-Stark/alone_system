<?php

namespace app\modules\home\controllers\rbac;

use app\common\models\rbac\Action;
use Yii;
use yii\db\ActiveQuery;
use yii\web\NotFoundHttpException;

class ActionController extends BaseController
{
    protected function verbs(): array
    {
        return array_merge(parent::verbs(), [
            'index'  => ['GET'],
            'create' => ['GET', 'POST'],
            'update' => ['GET', 'POST'],
            'copy'   => ['GET', 'POST'],
            'status' => ['POST'],
            'data'   => ['GET'],
            'save'   => ['POST'],
        ]);
    }

    public function actionIndex()
    {
        $request = Yii::$app->request;
        $filters = [
            'level1_name' => trim((string)$request->get('level1_name', '')),
            'level2_name' => trim((string)$request->get('level2_name', '')),
            'title' => trim((string)$request->get('title', '')),
        ];

        $query = $this->actionQuery()
            ->orderBy([
                'level1_weight' => SORT_ASC,
                'level2_weight' => SORT_ASC,
                'weight' => SORT_ASC,
                'id' => SORT_ASC,
            ]);

        if ($filters['level1_name'] !== '') {
            $query->andWhere(['level1_name' => $filters['level1_name']]);
        }

        if ($filters['level2_name'] !== '') {
            $query->andWhere(['level2_name' => $filters['level2_name']]);
        }

        if ($filters['title'] !== '') {
            $query->andWhere(['like', 'title', $filters['title']]);
        }

        return $this->render('index', [
            'actions' => $query->all(),
            'filters' => $filters,
            'level1Options' => $this->menuOptions('level1_name', '全部一级菜单'),
            'level2Options' => $this->menuOptions('level2_name', '全部二级菜单', $filters['level1_name']),
            'rbacRoute' => fn($route, array $params = []): array => $this->rbacRoute($route, $params),
            'rbacUrl' => fn($route, array $params = [], $scheme = false): string => $this->rbacUrl($route, $params, $scheme),
        ]);
    }

    public function actionCreate()
    {
        $model = new Action([
            'merchant_id' => Action::DEFAULT_MERCHANT_ID,
            'app_id' => Action::DEFAULT_APP_ID,
            'status' => Action::STATUS_ACTIVE,
        ]);

        if ($this->loadForm($model) && $this->validateActionForm($model) && $model->save()) {
            $this->flashSuccess('权限已新增。');

            return $this->redirectToRbac('index');
        }

        return $this->renderForm($model);
    }

    public function actionUpdate($id)
    {
        $model = $this->findModel((int)$id);

        if ($this->loadForm($model) && $this->validateActionForm($model) && $model->save()) {
            $this->flashSuccess('权限已更新。');

            return $this->redirectToRbac('index');
        }

        return $this->renderForm($model);
    }

    public function actionCopy($id)
    {
        $source = $this->findModel((int)$id);
        $model = new Action([
            'merchant_id' => Action::DEFAULT_MERCHANT_ID,
            'app_id' => Action::DEFAULT_APP_ID,
            'level1_name' => $source->level1_name,
            'level2_name' => $source->level2_name,
            'title' => $source->title . ' 副本',
            'url' => $source->url,
            'level1_weight' => (int)$source->level1_weight,
            'level2_weight' => (int)$source->level2_weight,
            'weight' => (int)$source->weight,
            'status' => Action::STATUS_ACTIVE,
        ]);

        if ($this->loadForm($model) && $this->validateActionForm($model) && $model->save()) {
            $this->flashSuccess('权限已复制。');

            return $this->redirectToRbac('index');
        }

        return $this->renderForm($model, (int)$source->id);
    }

    public function actionData(): array
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $id       = (int)Yii::$app->request->get('id', 0);
        $sourceId = (int)Yii::$app->request->get('source_id', 0);

        if ($id > 0) {
            $model = $this->findModel($id);
            $mode  = 'edit';
        } elseif ($sourceId > 0) {
            $source = $this->findModel($sourceId);
            $model  = new Action([
                'merchant_id'   => Action::DEFAULT_MERCHANT_ID,
                'app_id'        => Action::DEFAULT_APP_ID,
                'level1_name'   => $source->level1_name,
                'level2_name'   => $source->level2_name,
                'title'         => $source->title . ' 副本',
                'url'           => $source->url,
                'level1_weight' => (int)$source->level1_weight,
                'level2_weight' => (int)$source->level2_weight,
                'weight'        => (int)$source->weight,
                'status'        => Action::STATUS_ACTIVE,
            ]);
            $mode = 'copy';
        } else {
            $model    = new Action([
                'merchant_id'   => Action::DEFAULT_MERCHANT_ID,
                'app_id'        => Action::DEFAULT_APP_ID,
                'level1_weight' => 0,
                'level2_weight' => 0,
                'weight'        => 0,
                'status'        => Action::STATUS_ACTIVE,
            ]);
            $mode = 'create';
        }

        return [
            'success'       => true,
            'mode'          => $mode,
            'source_id'     => $sourceId,
            'id'            => $id > 0 ? (int)$model->id : 0,
            'level1_name'   => (string)($model->level1_name ?? ''),
            'level2_name'   => (string)($model->level2_name ?? ''),
            'title'         => (string)($model->title ?? ''),
            'url'           => (string)($model->url ?? ''),
            'level1_weight' => (int)($model->level1_weight ?? 0),
            'level2_weight' => (int)($model->level2_weight ?? 0),
            'weight'        => (int)($model->weight ?? 0),
        ];
    }

    public function actionSave(): array
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $id = (int)Yii::$app->request->post('id', 0);

        if ($id > 0) {
            $model = $this->findModel($id);
        } else {
            $model = new Action([
                'merchant_id' => Action::DEFAULT_MERCHANT_ID,
                'app_id'      => Action::DEFAULT_APP_ID,
                'status'      => Action::STATUS_ACTIVE,
            ]);
        }

        $model->level1_name   = trim((string)Yii::$app->request->post('level1_name', ''));
        $model->level2_name   = trim((string)Yii::$app->request->post('level2_name', ''));
        $model->title         = trim((string)Yii::$app->request->post('title', ''));
        $model->url           = Action::normalizeUrlList((string)Yii::$app->request->post('url', ''));
        $model->level1_weight = (int)Yii::$app->request->post('level1_weight', 0);
        $model->level2_weight = (int)Yii::$app->request->post('level2_weight', 0);
        $model->weight        = (int)Yii::$app->request->post('weight', 0);

        $valid = $this->validateActionForm($model);
        if (!$valid || !$model->save(false)) {
            $errors = [];
            foreach ($model->getErrors() as $msgs) {
                foreach ((array)$msgs as $msg) {
                    $errors[] = $msg;
                }
            }
            return $this->jsonFailure(implode('；', $errors) ?: '保存失败');
        }

        return $this->jsonSuccess($id > 0 ? '权限已更新。' : '权限已新增。');
    }

    public function actionStatus($id)
    {
        $model = $this->findModel((int)$id);
        $targetStatus = (int)Yii::$app->request->post('status', Action::STATUS_ACTIVE);

        if (!in_array($targetStatus, [Action::STATUS_ACTIVE, Action::STATUS_INACTIVE], true)) {
            $this->flashFailure('权限状态参数无效。');

            return $this->redirectToRbac('index');
        }

        if ($targetStatus === Action::STATUS_ACTIVE && !$this->validateUniqueUrlItems($model)) {
            $this->flashFailure(implode('；', $model->getFirstErrors()));

            return $this->redirectToRbac('index');
        }

        $model->status = $targetStatus;
        if ($model->save(false, ['status'])) {
            $this->flashSuccess($targetStatus === Action::STATUS_ACTIVE ? '权限已恢复。' : '权限已停用。');
        } else {
            $this->flashFailure('权限状态保存失败。');
        }

        return $this->redirectToRbac('index');
    }

    private function renderForm(Action $model, int $sourceId = 0)
    {
        return $this->render('form', [
            'model' => $model,
            'sourceId' => $sourceId,
            'rbacRoute' => fn($route, array $params = []): array => $this->rbacRoute($route, $params),
        ]);
    }

    private function findModel(int $id): Action
    {
        $model = $this->actionQuery()
            ->andWhere(['id' => $id])
            ->one();

        if ($model === null) {
            throw new NotFoundHttpException('权限不存在。');
        }

        return $model;
    }

    private function actionQuery(): ActiveQuery
    {
        return Action::find()
            ->andWhere([
                'merchant_id' => Action::DEFAULT_MERCHANT_ID,
                'app_id' => Action::DEFAULT_APP_ID,
            ]);
    }

    private function loadForm(Action $model): bool
    {
        $data = Yii::$app->request->post($model->formName());
        if (!is_array($data)) {
            return false;
        }

        $model->level1_name = $data['level1_name'] ?? $model->level1_name;
        $model->level2_name = $data['level2_name'] ?? $model->level2_name;
        $model->title = $data['title'] ?? $model->title;
        $model->url = Action::normalizeUrlList($data['url'] ?? $model->url);
        $model->level1_weight = (int)($data['level1_weight'] ?? $model->level1_weight);
        $model->level2_weight = (int)($data['level2_weight'] ?? $model->level2_weight);
        $model->weight = (int)($data['weight'] ?? $model->weight);

        return true;
    }

    private function validateActionForm(Action $model): bool
    {
        $model->url = Action::normalizeUrlList($model->url);
        $valid = $model->validate();

        if (!$this->validateUniqueUrlItems($model)) {
            $valid = false;
        }

        return $valid;
    }

    private function validateUniqueUrlItems(Action $model): bool
    {
        $urlItems = $model->getUrlItems();
        if ($urlItems === []) {
            return true;
        }

        $urlMap = array_fill_keys($urlItems, true);
        $query = Action::findActive(Action::DEFAULT_MERCHANT_ID, Action::DEFAULT_APP_ID)
            ->select(['id', 'title', 'url']);

        if (!$model->isNewRecord) {
            $query->andWhere(['<>', 'id', (int)$model->id]);
        }

        $rows = $query->asArray()->all();
        foreach ($rows as $row) {
            $existingItems = preg_split('/\n/', Action::normalizeUrlList($row['url'] ?? ''), -1, PREG_SPLIT_NO_EMPTY);
            foreach ($existingItems as $existingUrl) {
                if (isset($urlMap[$existingUrl])) {
                    $model->addError('url', sprintf(
                        'URL "%s" 已被权限 "%s" 使用。',
                        $existingUrl,
                        (string)($row['title'] ?? $row['id'])
                    ));

                    return false;
                }
            }
        }

        return true;
    }

    private function menuOptions(string $attribute, string $allLabel, string $level1Name = ''): array
    {
        $query = $this->actionQuery()
            ->select($attribute)
            ->andWhere(['<>', $attribute, ''])
            ->distinct()
            ->orderBy([$attribute => SORT_ASC])
            ->asArray();

        if ($attribute === 'level2_name' && $level1Name !== '') {
            $query->andWhere(['level1_name' => $level1Name]);
        }

        $options = ['' => $allLabel];
        foreach ($query->all() as $row) {
            $value = (string)$row[$attribute];
            $options[$value] = $value;
        }

        return $options;
    }
}
