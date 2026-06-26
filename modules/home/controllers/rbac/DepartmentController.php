<?php

namespace app\modules\home\controllers\rbac;

use app\common\helpers\rbac\TreeHelper;
use app\common\models\rbac\Department;
use Yii;
use yii\web\NotFoundHttpException;

class DepartmentController extends BaseController
{
    protected function verbs(): array
    {
        return array_merge(parent::verbs(), [
            'index'  => ['GET'],
            'create' => ['GET', 'POST'],
            'update' => ['GET', 'POST'],
            'status' => ['POST'],
            'data'   => ['GET'],
            'save'   => ['POST'],
        ]);
    }

    public function actionIndex()
    {
        $departments = $this->departmentQuery()
            ->orderBy(['pid' => SORT_ASC, 'id' => SORT_ASC])
            ->asArray()
            ->all();

        return $this->render('index', [
            'departments' => $departments,
            'departmentTree' => TreeHelper::buildDepartmentTree($departments),
            'rbacRoute' => fn($route, array $params = []): array => $this->rbacRoute($route, $params),
            'rbacUrl' => fn($route, array $params = [], $scheme = false): string => $this->rbacUrl($route, $params, $scheme),
        ]);
    }

    public function actionCreate()
    {
        $model = new Department([
            'merchant_id' => Department::DEFAULT_MERCHANT_ID,
            'app_id' => Department::DEFAULT_APP_ID,
            'pid' => (int)Yii::$app->request->get('pid', 0),
            'status' => Department::STATUS_ACTIVE,
        ]);

        if ($this->loadForm($model) && $this->validateParentSelection($model) && $model->save()) {
            $this->flashSuccess('部门已新增。');

            return $this->redirectToRbac('index');
        }

        return $this->render('form', [
            'model' => $model,
            'parentOptions' => $this->parentOptions($model),
            'rbacRoute' => fn($route, array $params = []): array => $this->rbacRoute($route, $params),
        ]);
    }

    public function actionUpdate($id)
    {
        $model = $this->findModel((int)$id);

        if ($this->loadForm($model) && $this->validateParentSelection($model) && $model->save()) {
            $this->flashSuccess('部门已更新。');

            return $this->redirectToRbac('index');
        }

        return $this->render('form', [
            'model' => $model,
            'parentOptions' => $this->parentOptions($model),
            'rbacRoute' => fn($route, array $params = []): array => $this->rbacRoute($route, $params),
        ]);
    }

    public function actionData(): array
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $id  = (int)Yii::$app->request->get('id', 0);
        $pid = (int)Yii::$app->request->get('pid', 0);

        if ($id > 0) {
            $model = $this->findModel($id);
        } else {
            $model = new Department([
                'merchant_id' => Department::DEFAULT_MERCHANT_ID,
                'app_id'      => Department::DEFAULT_APP_ID,
                'pid'         => $pid,
                'status'      => Department::STATUS_ACTIVE,
            ]);
        }

        $options    = $this->parentOptions($model);
        $parentList = [];
        foreach ($options as $value => $label) {
            $parentList[] = ['value' => (int)$value, 'label' => (string)$label];
        }

        $data = [
            'success'       => true,
            'parentOptions' => $parentList,
            'pid'           => (int)$model->pid,
        ];

        if ($id > 0) {
            $data['id']     = (int)$model->id;
            $data['name']   = (string)$model->name;
            $data['status'] = (int)$model->status;
        }

        return $data;
    }

    public function actionSave(): array
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $id   = (int)Yii::$app->request->post('id', 0);
        $name = trim((string)Yii::$app->request->post('name', ''));
        $pid  = (int)Yii::$app->request->post('pid', 0);

        if ($id > 0) {
            $model = $this->findModel($id);
        } else {
            $model = new Department([
                'merchant_id' => Department::DEFAULT_MERCHANT_ID,
                'app_id'      => Department::DEFAULT_APP_ID,
                'status'      => Department::STATUS_ACTIVE,
            ]);
        }

        $model->name = $name;
        $model->pid  = $pid;

        if (!$this->validateParentSelection($model)) {
            $errors = $model->getFirstErrors();
            return $this->jsonFailure(implode('；', array_values($errors)) ?: '保存失败');
        }

        if (!$model->save()) {
            $errors = $model->getFirstErrors();
            return $this->jsonFailure(implode('；', array_values($errors)) ?: '保存失败');
        }

        return $this->jsonSuccess($id > 0 ? '部门已更新。' : '部门已新增。');
    }

    public function actionStatus($id)
    {
        $model = $this->findModel((int)$id);
        $targetStatus = (int)Yii::$app->request->post('status', Department::STATUS_ACTIVE);

        if (!in_array($targetStatus, [Department::STATUS_ACTIVE, Department::STATUS_INACTIVE], true)) {
            $this->flashFailure('部门状态参数无效。');

            return $this->redirectToRbac('index');
        }

        if ($targetStatus === Department::STATUS_INACTIVE && $model->getActiveChildren()->exists()) {
            $this->flashFailure('该部门下仍有有效子部门，不能停用。');

            return $this->redirectToRbac('index');
        }

        if ($targetStatus === Department::STATUS_ACTIVE && !$this->parentIsActive($model)) {
            $this->flashFailure('父级部门无效，不能恢复该子部门。');

            return $this->redirectToRbac('index');
        }

        $model->status = $targetStatus;
        if ($model->save(false, ['status'])) {
            $this->flashSuccess($targetStatus === Department::STATUS_ACTIVE ? '部门已恢复。' : '部门已停用。');
        } else {
            $this->flashFailure('部门状态保存失败。');
        }

        return $this->redirectToRbac('index');
    }

    private function findModel(int $id): Department
    {
        $model = $this->departmentQuery()
            ->andWhere(['id' => $id])
            ->one();

        if ($model === null) {
            throw new NotFoundHttpException('部门不存在。');
        }

        return $model;
    }

    private function departmentQuery()
    {
        return Department::find()
            ->andWhere([
                'merchant_id' => Department::DEFAULT_MERCHANT_ID,
                'app_id' => Department::DEFAULT_APP_ID,
            ]);
    }

    private function validateParentSelection(Department $model): bool
    {
        $parentId = (int)$model->pid;
        if ($parentId <= 0) {
            return true;
        }

        if (!$model->isNewRecord && $parentId === (int)$model->id) {
            $model->addError('pid', '不能把自身设置为父级部门。');

            return false;
        }

        if (!$model->isNewRecord && $model->isDescendantId($parentId)) {
            $model->addError('pid', '不能把自身子部门设置为父级部门。');

            return false;
        }

        $parent = $this->departmentQuery()
            ->andWhere(['id' => $parentId])
            ->one();

        if ($parent === null || (int)$parent->status !== Department::STATUS_ACTIVE) {
            $model->addError('pid', '父级部门不存在或已停用。');

            return false;
        }

        return true;
    }

    private function loadForm(Department $model): bool
    {
        $data = Yii::$app->request->post($model->formName());
        if (!is_array($data)) {
            return false;
        }

        $model->name = $data['name'] ?? $model->name;
        $model->pid = (int)($data['pid'] ?? $model->pid);

        return true;
    }

    private function parentIsActive(Department $model): bool
    {
        $parentId = (int)$model->pid;
        if ($parentId <= 0) {
            return true;
        }

        return $this->departmentQuery()
            ->andWhere([
                'id' => $parentId,
                'status' => Department::STATUS_ACTIVE,
            ])
            ->exists();
    }

    private function parentOptions(Department $model): array
    {
        $rows = $this->departmentQuery()
            ->andWhere(['status' => Department::STATUS_ACTIVE])
            ->orderBy(['pid' => SORT_ASC, 'id' => SORT_ASC])
            ->asArray()
            ->all();

        $tree = TreeHelper::buildDepartmentTree($rows);
        $disabledIds = $this->disabledParentIds($model, $rows);
        $options = [0 => '顶级部门'];
        $this->appendParentOptions($tree, $options, $disabledIds);

        return $options;
    }

    private function disabledParentIds(Department $model, array $rows): array
    {
        if ($model->isNewRecord) {
            return [];
        }

        $ids = [(int)$model->id];
        $childrenByPid = [];
        foreach ($rows as $row) {
            $childrenByPid[(int)$row['pid']][] = (int)$row['id'];
        }

        $stack = $childrenByPid[(int)$model->id] ?? [];
        while ($stack) {
            $id = array_pop($stack);
            $ids[] = $id;
            foreach ($childrenByPid[$id] ?? [] as $childId) {
                $stack[] = $childId;
            }
        }

        return array_fill_keys($ids, true);
    }

    private function appendParentOptions(array $nodes, array &$options, array $disabledIds, int $level = 0): void
    {
        foreach ($nodes as $node) {
            $id = (int)$node['id'];
            if (!isset($disabledIds[$id])) {
                $options[$id] = str_repeat('— ', $level) . (string)$node['name'];
            }

            $this->appendParentOptions($node['children'] ?? [], $options, $disabledIds, $level + 1);
        }
    }
}
