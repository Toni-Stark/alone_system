<?php

namespace app\modules\home\controllers\rbac;

use app\common\helpers\rbac\TreeHelper;
use app\common\models\rbac\Action;
use app\common\models\rbac\Department;
use app\common\models\rbac\Role;
use app\common\services\rbac\RbacService;
use Yii;
use yii\web\Response;

class AuthController extends BaseController
{
    protected function verbs(): array
    {
        return array_merge(parent::verbs(), [
            'index' => ['GET'],
            'actions' => ['GET'],
            'save' => ['POST'],
        ]);
    }

    public function actionIndex()
    {
        return $this->render('index', [
            'departmentOptions' => $this->departmentOptions(),
            'roleByDepartmentUrl' => $this->rbacUrl('/home/rbac/role/by-department'),
            'actionsUrl' => $this->rbacUrl('actions'),
            'saveUrl' => $this->rbacUrl('save'),
        ]);
    }

    public function actionActions($role_id = null): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $roleId = (int)($role_id ?? Yii::$app->request->get('role_id', 0));
        if (!$this->roleIsActive($roleId)) {
            return $this->apiResponse(1, '岗位不存在或已停用。', [
                'checked' => [],
                'tree' => [],
                'staff' => [],
            ]);
        }

        $service = new RbacService();
        $checked = $service->getActionIdsByRoleIds([$roleId]);

        return $this->apiResponse(0, 'success', [
            'role_id' => $roleId,
            'checked' => $checked,
            'tree' => TreeHelper::buildActionTree($this->activeActionRows()),
            'staff' => $this->formatStaff($service->getStaffByRoleId($roleId)),
        ]);
    }

    public function actionSave(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $request = Yii::$app->request;
        $roleId = (int)$request->post('role_id', 0);
        $actionIds = $this->normalizeIds((array)$request->post('action_ids', []));

        if ($roleId <= 0) {
            return $this->apiResponse(1, '请选择岗位。', []);
        }

        $result = (new RbacService())->saveRoleActions($roleId, $actionIds);
        if (empty($result['success'])) {
            return $this->apiResponse(1, (string)($result['message'] ?? '岗位授权保存失败。'), []);
        }

        return $this->apiResponse(0, (string)$result['message'], [
            'role_id' => $roleId,
            'action_ids' => $actionIds,
            'created' => (int)($result['created'] ?? 0),
            'restored' => (int)($result['restored'] ?? 0),
            'disabled' => (int)($result['disabled'] ?? 0),
        ]);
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

    private function activeActionRows(): array
    {
        $rows = Action::findActive(Action::DEFAULT_MERCHANT_ID, Action::DEFAULT_APP_ID)
            ->orderBy([
                'level1_weight' => SORT_ASC,
                'level2_weight' => SORT_ASC,
                'weight' => SORT_ASC,
                'id' => SORT_ASC,
            ])
            ->asArray()
            ->all();

        foreach ($rows as &$row) {
            $row['id'] = (int)$row['id'];
            $row['level1_weight'] = (int)$row['level1_weight'];
            $row['level2_weight'] = (int)$row['level2_weight'];
            $row['weight'] = (int)$row['weight'];
            $row['status'] = (int)$row['status'];
            $row['url_items'] = preg_split('/\n/', Action::normalizeUrlList($row['url'] ?? ''), -1, PREG_SPLIT_NO_EMPTY);
        }
        unset($row);

        return $rows;
    }

    private function formatStaff(array $staffRows): array
    {
        $departmentMap = $this->departmentMap();
        $staff = [];

        foreach ($staffRows as $row) {
            $departmentId = (int)($row['dept_id'] ?? 0);
            $staff[] = [
                'uid' => (int)($row['uid'] ?? 0),
                'nickname' => (string)($row['nickname'] ?? ''),
                'mobile' => (string)($row['mobile'] ?? ''),
                'login_name' => (string)($row['login_name'] ?? ''),
                'dept_id' => $departmentId,
                'department_name' => $departmentMap[$departmentId] ?? '-',
            ];
        }

        return $staff;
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

    private function roleIsActive(int $roleId): bool
    {
        return $roleId > 0 && Role::findActive(Role::DEFAULT_MERCHANT_ID, Role::DEFAULT_APP_ID)
            ->andWhere(['id' => $roleId])
            ->exists();
    }

    private function normalizeIds(array $ids): array
    {
        $normalized = [];
        foreach ($ids as $id) {
            $id = (int)$id;
            if ($id > 0) {
                $normalized[$id] = $id;
            }
        }

        return array_values($normalized);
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
