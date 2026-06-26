<?php

namespace app\modules\home\controllers\rbac;

use app\common\helpers\rbac\TreeHelper;
use app\common\models\rbac\Department;
use app\common\models\rbac\Role;
use Yii;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class RoleController extends BaseController
{
    protected function verbs(): array
    {
        return array_merge(parent::verbs(), [
            'index'          => ['GET'],
            'create'         => ['GET', 'POST'],
            'update'         => ['GET', 'POST'],
            'status'         => ['POST'],
            'by-department'  => ['GET'],
            'data'           => ['GET'],
            'save'           => ['POST'],
        ]);
    }

    public function actionIndex()
    {
        $roles = $this->roleQuery()
            ->orderBy(['dept_id' => SORT_ASC, 'pid' => SORT_ASC, 'id' => SORT_ASC])
            ->asArray()
            ->all();

        $departmentMap = $this->departmentMap();
        foreach ($roles as &$role) {
            $departmentId = (int)$role['dept_id'];
            $role['department_name'] = $departmentMap[$departmentId] ?? '未分配部门';
        }
        unset($role);

        return $this->render('index', [
            'roles' => $roles,
            'roleTree' => TreeHelper::buildRoleTree($roles),
            'rbacRoute' => fn($route, array $params = []): array => $this->rbacRoute($route, $params),
            'rbacUrl' => fn($route, array $params = [], $scheme = false): string => $this->rbacUrl($route, $params, $scheme),
        ]);
    }

    public function actionCreate()
    {
        $departmentId = (int)Yii::$app->request->get('department_id', Yii::$app->request->get('dept_id', 0));
        $model = new Role([
            'merchant_id' => Role::DEFAULT_MERCHANT_ID,
            'app_id' => Role::DEFAULT_APP_ID,
            'dept_id' => $departmentId,
            'pid' => (int)Yii::$app->request->get('pid', 0),
            'status' => Role::STATUS_ACTIVE,
        ]);

        if ($this->loadForm($model) && $this->validateRoleForm($model) && $model->save()) {
            $this->flashSuccess('岗位已新增。');

            return $this->redirectToRbac('index');
        }

        return $this->render('form', [
            'model' => $model,
            'departmentOptions' => $this->departmentOptions(),
            'parentOptions' => $this->parentOptions($model),
            'byDepartmentUrl' => $this->rbacUrl('by-department'),
            'rbacRoute' => fn($route, array $params = []): array => $this->rbacRoute($route, $params),
        ]);
    }

    public function actionUpdate($id)
    {
        $model = $this->findModel((int)$id);

        if ($this->loadForm($model) && $this->validateRoleForm($model) && $model->save()) {
            $this->flashSuccess('岗位已更新。');

            return $this->redirectToRbac('index');
        }

        return $this->render('form', [
            'model' => $model,
            'departmentOptions' => $this->departmentOptions(),
            'parentOptions' => $this->parentOptions($model),
            'byDepartmentUrl' => $this->rbacUrl('by-department'),
            'rbacRoute' => fn($route, array $params = []): array => $this->rbacRoute($route, $params),
        ]);
    }

    public function actionStatus($id)
    {
        $model = $this->findModel((int)$id);
        $targetStatus = (int)Yii::$app->request->post('status', Role::STATUS_ACTIVE);

        if (!in_array($targetStatus, [Role::STATUS_ACTIVE, Role::STATUS_INACTIVE], true)) {
            $this->flashFailure('岗位状态参数无效。');

            return $this->redirectToRbac('index');
        }

        if ($targetStatus === Role::STATUS_INACTIVE && $model->getActiveChildren()->exists()) {
            $this->flashFailure('该岗位下仍有有效子岗位，不能停用。');

            return $this->redirectToRbac('index');
        }

        if ($targetStatus === Role::STATUS_ACTIVE && !$this->canRestore($model)) {
            $this->flashFailure('父级岗位或所属部门无效，不能恢复该岗位。');

            return $this->redirectToRbac('index');
        }

        $model->status = $targetStatus;
        if ($model->save(false, ['status'])) {
            $this->flashSuccess($targetStatus === Role::STATUS_ACTIVE ? '岗位已恢复。' : '岗位已停用。');
        } else {
            $this->flashFailure('岗位状态保存失败。');
        }

        return $this->redirectToRbac('index');
    }

    public function actionData(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $id     = (int)Yii::$app->request->get('id', 0);
        $pid    = (int)Yii::$app->request->get('pid', 0);
        $rawDeptId = Yii::$app->request->get('dept_id');

        if ($id > 0) {
            $model = $this->findModel($id);
        } else {
            $model = new Role([
                'merchant_id' => Role::DEFAULT_MERCHANT_ID,
                'app_id'      => Role::DEFAULT_APP_ID,
                'dept_id'     => $rawDeptId !== null ? (int)$rawDeptId : 0,
                'pid'         => $pid,
                'status'      => Role::STATUS_ACTIVE,
            ]);
        }

        if ($rawDeptId !== null) {
            $model->dept_id = (int)$rawDeptId;
        }

        $deptOpts = [];
        foreach ($this->departmentOptions() as $v => $l) {
            $deptOpts[] = ['value' => (string)$v, 'label' => (string)$l];
        }

        $parentOpts = [];
        foreach ($this->parentOptions($model) as $v => $l) {
            $parentOpts[] = ['value' => (int)$v, 'label' => (string)$l];
        }

        $result = [
            'success'       => true,
            'deptOptions'   => $deptOpts,
            'parentOptions' => $parentOpts,
            'dept_id'       => (int)$model->dept_id,
            'pid'           => (int)$model->pid,
        ];

        if ($id > 0) {
            $result['id']     = (int)$model->id;
            $result['name']   = (string)$model->name;
            $result['status'] = (int)$model->status;
        }

        return $result;
    }

    public function actionSave(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $id     = (int)Yii::$app->request->post('id', 0);
        $name   = trim((string)Yii::$app->request->post('name', ''));
        $deptId = (int)Yii::$app->request->post('dept_id', 0);
        $pid    = (int)Yii::$app->request->post('pid', 0);

        if ($id > 0) {
            $model = $this->findModel($id);
        } else {
            $model = new Role([
                'merchant_id' => Role::DEFAULT_MERCHANT_ID,
                'app_id'      => Role::DEFAULT_APP_ID,
                'status'      => Role::STATUS_ACTIVE,
            ]);
        }

        $model->name    = $name;
        $model->dept_id = $deptId;
        $model->pid     = $pid;

        $valid = $this->validateRoleForm($model);
        if (!$valid || !$model->save(false)) {
            $errors = [];
            foreach ($model->getErrors() as $msgs) {
                foreach ((array)$msgs as $msg) {
                    $errors[] = $msg;
                }
            }
            return $this->jsonFailure(implode('；', $errors) ?: '保存失败');
        }

        return $this->jsonSuccess($id > 0 ? '岗位已更新。' : '岗位已新增。');
    }

    public function actionByDepartment($department_id = null)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $departmentId = (int)($department_id ?? Yii::$app->request->get('department_id', Yii::$app->request->get('dept_id', 0)));
        if (!$this->departmentIsActive($departmentId)) {
            return $this->apiResponse(1, '部门不存在或已停用。', []);
        }

        $roles = Role::findActive(Role::DEFAULT_MERCHANT_ID, Role::DEFAULT_APP_ID)
            ->select(['id', 'name', 'pid', 'dept_id'])
            ->andWhere(['dept_id' => $departmentId])
            ->orderBy(['pid' => SORT_ASC, 'id' => SORT_ASC])
            ->asArray()
            ->all();

        return $this->apiResponse(0, 'success', array_map(static function (array $role): array {
            return [
                'id' => (int)$role['id'],
                'name' => (string)$role['name'],
                'pid' => (int)$role['pid'],
                'dept_id' => (int)$role['dept_id'],
            ];
        }, $roles));
    }

    private function findModel(int $id): Role
    {
        $model = $this->roleQuery()
            ->andWhere(['id' => $id])
            ->one();

        if ($model === null) {
            throw new NotFoundHttpException('岗位不存在。');
        }

        return $model;
    }

    private function roleQuery()
    {
        return Role::find()
            ->andWhere([
                'merchant_id' => Role::DEFAULT_MERCHANT_ID,
                'app_id' => Role::DEFAULT_APP_ID,
            ]);
    }

    private function loadForm(Role $model): bool
    {
        $data = Yii::$app->request->post($model->formName());
        if (!is_array($data)) {
            return false;
        }

        $model->name = $data['name'] ?? $model->name;
        $model->dept_id = (int)($data['dept_id'] ?? $model->dept_id);
        $model->pid = (int)($data['pid'] ?? $model->pid);

        return true;
    }

    private function validateRoleForm(Role $model): bool
    {
        $valid = $model->validate();

        if (trim((string)$model->name) === '') {
            $model->addError('name', '岗位名称不能为空。');
            $valid = false;
        }

        if (!$this->departmentIsActive((int)$model->dept_id)) {
            $model->addError('dept_id', '所属部门不存在或已停用。');
            $valid = false;
        }

        if (!$this->validateParentSelection($model)) {
            $valid = false;
        }

        if (!$this->validateUniqueInScope($model)) {
            $valid = false;
        }

        return $valid;
    }

    private function validateParentSelection(Role $model): bool
    {
        $parentId = (int)$model->pid;
        if ($parentId <= 0) {
            return true;
        }

        if (!$model->isNewRecord && $parentId === (int)$model->id) {
            $model->addError('pid', '不能把自身设置为父级岗位。');

            return false;
        }

        if (!$model->isNewRecord && $model->isDescendantId($parentId)) {
            $model->addError('pid', '不能把自身子岗位设置为父级岗位。');

            return false;
        }

        $parent = $this->roleQuery()
            ->andWhere([
                'id' => $parentId,
                'dept_id' => (int)$model->dept_id,
                'status' => Role::STATUS_ACTIVE,
            ])
            ->one();

        if ($parent === null) {
            $model->addError('pid', '父级岗位不存在、已停用或不属于同一部门。');

            return false;
        }

        return true;
    }

    private function validateUniqueInScope(Role $model): bool
    {
        $query = $this->roleQuery()
            ->andWhere([
                'dept_id' => (int)$model->dept_id,
                'pid' => (int)$model->pid,
                'name' => trim((string)$model->name),
            ]);

        if (!$model->isNewRecord) {
            $query->andWhere(['<>', 'id', (int)$model->id]);
        }

        if (!$query->exists()) {
            return true;
        }

        $model->addError('name', '同部门同父级下岗位名称不能重复。');

        return false;
    }

    private function canRestore(Role $model): bool
    {
        if (!$this->departmentIsActive((int)$model->dept_id)) {
            return false;
        }

        $parentId = (int)$model->pid;
        if ($parentId <= 0) {
            return true;
        }

        return $this->roleQuery()
            ->andWhere([
                'id' => $parentId,
                'dept_id' => (int)$model->dept_id,
                'status' => Role::STATUS_ACTIVE,
            ])
            ->exists();
    }

    private function departmentIsActive(int $departmentId): bool
    {
        if ($departmentId <= 0) {
            return false;
        }

        return Department::findActive(Role::DEFAULT_MERCHANT_ID, Role::DEFAULT_APP_ID)
            ->andWhere(['id' => $departmentId])
            ->exists();
    }

    private function departmentOptions(): array
    {
        $rows = Department::findActive(Role::DEFAULT_MERCHANT_ID, Role::DEFAULT_APP_ID)
            ->orderBy(['pid' => SORT_ASC, 'id' => SORT_ASC])
            ->asArray()
            ->all();

        $options = ['' => 'Select Department'];
        $this->appendDepartmentOptions(TreeHelper::buildDepartmentTree($rows), $options);

        return $options;
    }

    private function appendDepartmentOptions(array $nodes, array &$options, int $level = 0): void
    {
        foreach ($nodes as $node) {
            $options[(int)$node['id']] = str_repeat('— ', $level) . (string)$node['name'];
            $this->appendDepartmentOptions($node['children'] ?? [], $options, $level + 1);
        }
    }

    private function parentOptions(Role $model): array
    {
        $options = [0 => '顶级岗位'];
        $departmentId = (int)$model->dept_id;
        if ($departmentId <= 0) {
            return $options;
        }

        $rows = Role::findActive(Role::DEFAULT_MERCHANT_ID, Role::DEFAULT_APP_ID)
            ->andWhere(['dept_id' => $departmentId])
            ->orderBy(['pid' => SORT_ASC, 'id' => SORT_ASC])
            ->asArray()
            ->all();

        $disabledIds = $this->disabledParentIds($model, $rows);
        $this->appendRoleOptions(TreeHelper::buildRoleTree($rows), $options, $disabledIds);

        return $options;
    }

    private function disabledParentIds(Role $model, array $rows): array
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

    private function appendRoleOptions(array $nodes, array &$options, array $disabledIds, int $level = 0): void
    {
        foreach ($nodes as $node) {
            $id = (int)$node['id'];
            if (!isset($disabledIds[$id])) {
                $options[$id] = str_repeat('— ', $level) . (string)$node['name'];
            }

            $this->appendRoleOptions($node['children'] ?? [], $options, $disabledIds, $level + 1);
        }
    }

    private function departmentMap(): array
    {
        $rows = Department::find()
            ->select(['id', 'name'])
            ->andWhere([
                'merchant_id' => Role::DEFAULT_MERCHANT_ID,
                'app_id' => Role::DEFAULT_APP_ID,
            ])
            ->asArray()
            ->all();

        $map = [];
        foreach ($rows as $row) {
            $map[(int)$row['id']] = (string)$row['name'];
        }

        return $map;
    }

    private function apiResponse(int $code, string $message, array $data): array
    {
        return [
            'code' => $code,
            'message' => $message,
            'data' => $data,
        ];
    }
}
