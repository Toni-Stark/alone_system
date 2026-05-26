<?php

namespace app\common\services\rbac;

use app\common\helpers\rbac\RouteContextHelper;
use app\common\models\rbac\Action;
use app\common\models\rbac\Role;
use app\common\models\rbac\RoleAction;
use app\common\models\rbac\Staff;
use app\common\models\rbac\StaffRole;
use RuntimeException;
use Throwable;
use Yii;

class RbacService
{
    public function getActionIdsByRoleIds(
        array $roleIds,
        int $appId = RbacDefaults::DEFAULT_APP_ID,
        int $merchantId = RbacDefaults::DEFAULT_MERCHANT_ID
    ): array
    {
        $roleIds = $this->normalizeIds($roleIds);
        $appId = (int)$appId;
        $merchantId = (int)$merchantId;
        if ($roleIds === []) {
            return [];
        }

        $actionIds = RoleAction::find()
            ->alias('ra')
            ->select('ra.action_id')
            ->innerJoin(['r' => Role::tableName()], 'r.id = ra.role_id')
            ->innerJoin(['a' => Action::tableName()], 'a.id = ra.action_id')
            ->andWhere([
                'ra.status' => RbacDefaults::STATUS_ACTIVE,
                'ra.role_id' => $roleIds,
                'r.merchant_id' => $merchantId,
                'r.app_id' => $appId,
                'r.status' => RbacDefaults::STATUS_ACTIVE,
                'a.merchant_id' => $merchantId,
                'a.app_id' => $appId,
                'a.status' => RbacDefaults::STATUS_ACTIVE,
            ])
            ->distinct()
            ->column();

        return $this->normalizeIds($actionIds);
    }

    public function getActionsByRoleIds(
        array $roleIds,
        int $appId = RbacDefaults::DEFAULT_APP_ID,
        int $merchantId = RbacDefaults::DEFAULT_MERCHANT_ID
    ): array
    {
        $roleIds = $this->normalizeIds($roleIds);
        $appId = (int)$appId;
        $merchantId = (int)$merchantId;
        if ($roleIds === []) {
            return [];
        }

        return Action::find()
            ->alias('a')
            ->innerJoin(['ra' => RoleAction::tableName()], 'ra.action_id = a.id')
            ->innerJoin(['r' => Role::tableName()], 'r.id = ra.role_id')
            ->andWhere([
                'ra.status' => RbacDefaults::STATUS_ACTIVE,
                'ra.role_id' => $roleIds,
                'r.merchant_id' => $merchantId,
                'r.app_id' => $appId,
                'r.status' => RbacDefaults::STATUS_ACTIVE,
                'a.merchant_id' => $merchantId,
                'a.app_id' => $appId,
                'a.status' => RbacDefaults::STATUS_ACTIVE,
            ])
            ->orderBy([
                'a.level1_weight' => SORT_ASC,
                'a.level2_weight' => SORT_ASC,
                'a.weight' => SORT_ASC,
                'a.id' => SORT_ASC,
            ])
            ->distinct()
            ->asArray()
            ->all();
    }

    public function canAccess($identity, string $route, int $appId): bool
    {
        $staffId = $this->identityIntValue($identity, 'uid');
        $merchantId = $this->identityIntValue($identity, 'merchant_id');
        $currentAppId = $this->identityIntValue($identity, 'current_app_id');
        $appId = (int)$appId;
        $permissionRoute = $this->normalizePermissionRoute($route);

        if ($staffId <= 0 || $merchantId < 0 || $appId <= 0 || $permissionRoute === '') {
            return false;
        }
        if ($currentAppId !== $appId) {
            return false;
        }

        if ($this->identityIsSuperAdmin($identity)) {
            return true;
        }

        $roleIds = $this->getRoleIdsByStaffId($staffId, $appId, $merchantId);
        if ($roleIds === []) {
            return false;
        }

        foreach ($this->getActionsByRoleIds($roleIds, $appId, $merchantId) as $action) {
            foreach ($this->permissionRoutesFromAction($action) as $allowedRoute) {
                if ($allowedRoute === $permissionRoute) {
                    return true;
                }
            }
        }

        return false;
    }

    public function saveRoleActions(
        int $roleId,
        array $actionIds,
        int $appId = RbacDefaults::DEFAULT_APP_ID,
        int $merchantId = RbacDefaults::DEFAULT_MERCHANT_ID
    ): array
    {
        $roleId = (int)$roleId;
        $actionIds = $this->normalizeIds($actionIds);
        $appId = (int)$appId;
        $merchantId = (int)$merchantId;

        if (!$this->roleExists($roleId, $appId, $merchantId)) {
            return $this->failure('角色不存在或已禁用。');
        }

        $missingActionIds = $this->diffMissingIds($actionIds, $this->activeActionIds($actionIds, $appId, $merchantId));
        if ($missingActionIds !== []) {
            return $this->failure('权限不存在或已禁用：' . implode(',', $missingActionIds));
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $existing = $this->roleActionMap($roleId);
            $targetMap = array_fill_keys($actionIds, true);
            $created = 0;
            $restored = 0;
            $disabled = 0;

            foreach ($actionIds as $actionId) {
                if (isset($existing[$actionId])) {
                    $binding = $existing[$actionId];
                    if ((int)$binding->status !== RbacDefaults::STATUS_ACTIVE) {
                        $binding->activate();
                        $this->saveModel($binding, '恢复角色权限失败。');
                        $restored++;
                    }
                    continue;
                }

                $binding = new RoleAction();
                $binding->role_id = $roleId;
                $binding->action_id = $actionId;
                $binding->status = RbacDefaults::STATUS_ACTIVE;
                $this->saveModel($binding, '新增角色权限失败。');
                $created++;
            }

            foreach ($existing as $actionId => $binding) {
                if (isset($targetMap[$actionId]) || (int)$binding->status !== RbacDefaults::STATUS_ACTIVE) {
                    continue;
                }

                $binding->deactivate();
                $this->saveModel($binding, '禁用角色权限失败。');
                $disabled++;
            }

            $transaction->commit();

            return [
                'success' => true,
                'message' => '角色授权保存成功。',
                'created' => $created,
                'restored' => $restored,
                'disabled' => $disabled,
            ];
        } catch (Throwable $e) {
            $transaction->rollBack();

            return $this->failure($e->getMessage());
        }
    }

    public function getRoleIdsByStaffId(
        int $staffId,
        int $appId = RbacDefaults::DEFAULT_APP_ID,
        int $merchantId = RbacDefaults::DEFAULT_MERCHANT_ID
    ): array
    {
        $staffId = (int)$staffId;
        $appId = (int)$appId;
        $merchantId = (int)$merchantId;
        if ($staffId <= 0 || $appId <= 0 || $merchantId < 0) {
            return [];
        }
        if (!$this->staffExists($staffId, $appId, $merchantId)) {
            return [];
        }

        $roleIds = StaffRole::find()
            ->alias('sr')
            ->select('sr.role_id')
            ->innerJoin(['s' => Staff::tableName()], 's.uid = sr.staff_id')
            ->innerJoin(['r' => Role::tableName()], 'r.id = sr.role_id')
            ->andWhere([
                'sr.staff_id' => $staffId,
                'sr.app_id' => $appId,
                'sr.status' => RbacDefaults::STATUS_ACTIVE,
                's.merchant_id' => $merchantId,
                's.status' => RbacDefaults::STATUS_ACTIVE,
                'r.merchant_id' => $merchantId,
                'r.app_id' => $appId,
                'r.status' => RbacDefaults::STATUS_ACTIVE,
            ])
            ->distinct()
            ->column();

        return $this->normalizeIds($roleIds);
    }

    public function bindStaffRole(
        int $staffId,
        array $roleIds,
        int $appId = RbacDefaults::DEFAULT_APP_ID,
        int $merchantId = RbacDefaults::DEFAULT_MERCHANT_ID
    ): array
    {
        $staffId = (int)$staffId;
        $roleIds = $this->normalizeIds($roleIds);
        $appId = (int)$appId;
        $merchantId = (int)$merchantId;

        if (!$this->staffExists($staffId, $appId, $merchantId)) {
            return $this->failure('员工不存在、已禁用或未授权当前应用。');
        }

        $missingRoleIds = $this->diffMissingIds($roleIds, $this->activeRoleIds($roleIds, $appId, $merchantId));
        if ($missingRoleIds !== []) {
            return $this->failure('角色不存在或已禁用：' . implode(',', $missingRoleIds));
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $existing = $this->staffRoleMap($staffId, $appId);
            $targetMap = array_fill_keys($roleIds, true);
            $created = 0;
            $restored = 0;
            $disabled = 0;

            foreach ($roleIds as $roleId) {
                if (isset($existing[$roleId])) {
                    $binding = $existing[$roleId];
                    if ((int)$binding->status !== RbacDefaults::STATUS_ACTIVE) {
                        $binding->activate();
                        $this->saveModel($binding, '恢复员工角色失败。');
                        $restored++;
                    }
                    continue;
                }

                $binding = new StaffRole();
                $binding->staff_id = $staffId;
                $binding->role_id = $roleId;
                $binding->app_id = $appId;
                $binding->status = RbacDefaults::STATUS_ACTIVE;
                $this->saveModel($binding, '新增员工角色失败。');
                $created++;
            }

            foreach ($existing as $roleId => $binding) {
                if (isset($targetMap[$roleId]) || (int)$binding->status !== RbacDefaults::STATUS_ACTIVE) {
                    continue;
                }

                $binding->deactivate();
                $this->saveModel($binding, '禁用员工角色失败。');
                $disabled++;
            }

            $transaction->commit();

            return [
                'success' => true,
                'message' => '员工角色绑定成功。',
                'created' => $created,
                'restored' => $restored,
                'disabled' => $disabled,
            ];
        } catch (Throwable $e) {
            $transaction->rollBack();

            return $this->failure($e->getMessage());
        }
    }

    public function getStaffByRoleId(
        int $roleId,
        int $appId = RbacDefaults::DEFAULT_APP_ID,
        int $merchantId = RbacDefaults::DEFAULT_MERCHANT_ID
    ): array
    {
        $roleId = (int)$roleId;
        $appId = (int)$appId;
        $merchantId = (int)$merchantId;
        if ($roleId <= 0 || !$this->roleExists($roleId, $appId, $merchantId)) {
            return [];
        }

        return Staff::find()
            ->alias('s')
            ->innerJoin(['sr' => StaffRole::tableName()], 'sr.staff_id = s.uid')
            ->andWhere([
                'sr.role_id' => $roleId,
                'sr.app_id' => $appId,
                'sr.status' => RbacDefaults::STATUS_ACTIVE,
                's.merchant_id' => $merchantId,
                's.status' => RbacDefaults::STATUS_ACTIVE,
            ])
            ->orderBy(['s.uid' => SORT_ASC])
            ->asArray()
            ->all();
    }

    public function getStaffByDepartmentId(
        int $departmentId,
        int $appId = RbacDefaults::DEFAULT_APP_ID,
        int $merchantId = RbacDefaults::DEFAULT_MERCHANT_ID
    ): array
    {
        $departmentId = (int)$departmentId;
        $appId = (int)$appId;
        $merchantId = (int)$merchantId;
        if ($departmentId <= 0) {
            return [];
        }

        $staffList = Staff::findActive($merchantId)
            ->andWhere(['dept_id' => $departmentId])
            ->orderBy(['uid' => SORT_ASC])
            ->all();

        $rows = [];
        foreach ($staffList as $staff) {
            if ($staff->hasAuthorizedApp($appId)) {
                $rows[] = $staff->toArray();
            }
        }

        return $rows;
    }

    private function roleExists(int $roleId, int $appId, int $merchantId): bool
    {
        return $roleId > 0 && Role::findActive($merchantId, $appId)
            ->andWhere(['id' => $roleId])
            ->exists();
    }

    private function staffExists(int $staffId, int $appId, int $merchantId): bool
    {
        if ($staffId <= 0 || $appId <= 0 || $merchantId < 0) {
            return false;
        }

        $staff = Staff::findActive($merchantId)
            ->andWhere(['uid' => $staffId])
            ->one();

        return $staff !== null && $staff->hasAuthorizedApp($appId);
    }

    private function activeActionIds(array $actionIds, int $appId, int $merchantId): array
    {
        if ($actionIds === []) {
            return [];
        }

        return $this->normalizeIds(Action::findActive($merchantId, $appId)
            ->select('id')
            ->andWhere(['id' => $actionIds])
            ->column());
    }

    private function activeRoleIds(array $roleIds, int $appId, int $merchantId): array
    {
        if ($roleIds === []) {
            return [];
        }

        return $this->normalizeIds(Role::findActive($merchantId, $appId)
            ->select('id')
            ->andWhere(['id' => $roleIds])
            ->column());
    }

    /**
     * @return RoleAction[]
     */
    private function roleActionMap(int $roleId): array
    {
        $map = [];
        $bindings = RoleAction::find()
            ->andWhere(['role_id' => $roleId])
            ->all();

        foreach ($bindings as $binding) {
            $map[(int)$binding->action_id] = $binding;
        }

        return $map;
    }

    /**
     * @return StaffRole[]
     */
    private function staffRoleMap(int $staffId, int $appId): array
    {
        $map = [];
        $bindings = StaffRole::find()
            ->andWhere([
                'staff_id' => $staffId,
                'app_id' => $appId,
            ])
            ->all();

        foreach ($bindings as $binding) {
            $map[(int)$binding->role_id] = $binding;
        }

        return $map;
    }

    private function permissionRoutesFromAction(array $action): array
    {
        $routes = [];
        foreach (preg_split('/\r\n|\r|\n/', (string)($action['url'] ?? '')) as $route) {
            $route = $this->normalizePermissionRoute($route);
            if ($route !== '') {
                $routes[$route] = $route;
            }
        }

        return array_values($routes);
    }

    public function normalizePermissionRoute(string $route): string
    {
        return RouteContextHelper::normalizePermissionRoute($route);
    }

    private function identityIntValue($identity, string $name): int
    {
        if (is_object($identity) && isset($identity->$name)) {
            return (int)$identity->$name;
        }
        if (is_array($identity) && array_key_exists($name, $identity)) {
            return (int)$identity[$name];
        }

        return 0;
    }

    private function identityIsSuperAdmin($identity): bool
    {
        return $this->identityStaffType($identity) === Staff::TYPE_ADMIN;
    }

    private function identityStaffType($identity): int
    {
        if (is_object($identity)) {
            if (method_exists($identity, 'getStaffType')) {
                return (int)$identity->getStaffType();
            }
            if (isset($identity->staff_type)) {
                return (int)$identity->staff_type;
            }
        }
        if (is_array($identity) && array_key_exists('staff_type', $identity)) {
            return (int)$identity['staff_type'];
        }

        return 0;
    }

    private function saveModel($model, string $message): void
    {
        if ($model->save(false)) {
            return;
        }

        throw new RuntimeException($message);
    }

    private function diffMissingIds(array $requestedIds, array $foundIds): array
    {
        return array_values(array_diff($requestedIds, $foundIds));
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

    private function failure(string $message): array
    {
        return [
            'success' => false,
            'message' => $message,
        ];
    }
}
