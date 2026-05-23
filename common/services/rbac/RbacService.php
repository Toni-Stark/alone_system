<?php

namespace app\common\services\rbac;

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
    public function getActionIdsByRoleIds(array $roleIds): array
    {
        $roleIds = $this->normalizeIds($roleIds);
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
                'r.merchant_id' => RbacDefaults::DEFAULT_MERCHANT_ID,
                'r.app_id' => RbacDefaults::DEFAULT_APP_ID,
                'r.status' => RbacDefaults::STATUS_ACTIVE,
                'a.merchant_id' => RbacDefaults::DEFAULT_MERCHANT_ID,
                'a.app_id' => RbacDefaults::DEFAULT_APP_ID,
                'a.status' => RbacDefaults::STATUS_ACTIVE,
            ])
            ->distinct()
            ->column();

        return $this->normalizeIds($actionIds);
    }

    public function getActionsByRoleIds(array $roleIds): array
    {
        $roleIds = $this->normalizeIds($roleIds);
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
                'r.merchant_id' => RbacDefaults::DEFAULT_MERCHANT_ID,
                'r.app_id' => RbacDefaults::DEFAULT_APP_ID,
                'r.status' => RbacDefaults::STATUS_ACTIVE,
                'a.merchant_id' => RbacDefaults::DEFAULT_MERCHANT_ID,
                'a.app_id' => RbacDefaults::DEFAULT_APP_ID,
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

    public function saveRoleActions(int $roleId, array $actionIds): array
    {
        $roleId = (int)$roleId;
        $actionIds = $this->normalizeIds($actionIds);

        if (!$this->roleExists($roleId)) {
            return $this->failure('角色不存在或已禁用。');
        }

        $missingActionIds = $this->diffMissingIds($actionIds, $this->activeActionIds($actionIds));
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

    public function getRoleIdsByStaffId(int $staffId): array
    {
        $staffId = (int)$staffId;
        if ($staffId <= 0) {
            return [];
        }

        $roleIds = StaffRole::find()
            ->alias('sr')
            ->select('sr.role_id')
            ->innerJoin(['s' => Staff::tableName()], 's.uid = sr.staff_id')
            ->innerJoin(['r' => Role::tableName()], 'r.id = sr.role_id')
            ->andWhere([
                'sr.staff_id' => $staffId,
                'sr.app_id' => RbacDefaults::DEFAULT_APP_ID,
                'sr.status' => RbacDefaults::STATUS_ACTIVE,
                's.merchant_id' => RbacDefaults::DEFAULT_MERCHANT_ID,
                's.app_id' => RbacDefaults::DEFAULT_APP_ID,
                's.status' => RbacDefaults::STATUS_ACTIVE,
                'r.merchant_id' => RbacDefaults::DEFAULT_MERCHANT_ID,
                'r.app_id' => RbacDefaults::DEFAULT_APP_ID,
                'r.status' => RbacDefaults::STATUS_ACTIVE,
            ])
            ->distinct()
            ->column();

        return $this->normalizeIds($roleIds);
    }

    public function bindStaffRole(int $staffId, array $roleIds): array
    {
        $staffId = (int)$staffId;
        $roleIds = $this->normalizeIds($roleIds);

        if (!$this->staffExists($staffId)) {
            return $this->failure('员工不存在或已禁用。');
        }

        $missingRoleIds = $this->diffMissingIds($roleIds, $this->activeRoleIds($roleIds));
        if ($missingRoleIds !== []) {
            return $this->failure('角色不存在或已禁用：' . implode(',', $missingRoleIds));
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $existing = $this->staffRoleMap($staffId);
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
                $binding->app_id = RbacDefaults::DEFAULT_APP_ID;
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

    public function getStaffByRoleId(int $roleId): array
    {
        $roleId = (int)$roleId;
        if ($roleId <= 0 || !$this->roleExists($roleId)) {
            return [];
        }

        return Staff::find()
            ->alias('s')
            ->innerJoin(['sr' => StaffRole::tableName()], 'sr.staff_id = s.uid')
            ->andWhere([
                'sr.role_id' => $roleId,
                'sr.app_id' => RbacDefaults::DEFAULT_APP_ID,
                'sr.status' => RbacDefaults::STATUS_ACTIVE,
                's.merchant_id' => RbacDefaults::DEFAULT_MERCHANT_ID,
                's.app_id' => RbacDefaults::DEFAULT_APP_ID,
                's.status' => RbacDefaults::STATUS_ACTIVE,
            ])
            ->orderBy(['s.uid' => SORT_ASC])
            ->asArray()
            ->all();
    }

    public function getStaffByDepartmentId(int $departmentId): array
    {
        $departmentId = (int)$departmentId;
        if ($departmentId <= 0) {
            return [];
        }

        return Staff::findActive(RbacDefaults::DEFAULT_MERCHANT_ID, RbacDefaults::DEFAULT_APP_ID)
            ->andWhere(['dept_id' => $departmentId])
            ->orderBy(['uid' => SORT_ASC])
            ->asArray()
            ->all();
    }

    private function roleExists(int $roleId): bool
    {
        return $roleId > 0 && Role::findActive(RbacDefaults::DEFAULT_MERCHANT_ID, RbacDefaults::DEFAULT_APP_ID)
            ->andWhere(['id' => $roleId])
            ->exists();
    }

    private function staffExists(int $staffId): bool
    {
        return $staffId > 0 && Staff::findActive(RbacDefaults::DEFAULT_MERCHANT_ID, RbacDefaults::DEFAULT_APP_ID)
            ->andWhere(['uid' => $staffId])
            ->exists();
    }

    private function activeActionIds(array $actionIds): array
    {
        if ($actionIds === []) {
            return [];
        }

        return $this->normalizeIds(Action::findActive(RbacDefaults::DEFAULT_MERCHANT_ID, RbacDefaults::DEFAULT_APP_ID)
            ->select('id')
            ->andWhere(['id' => $actionIds])
            ->column());
    }

    private function activeRoleIds(array $roleIds): array
    {
        if ($roleIds === []) {
            return [];
        }

        return $this->normalizeIds(Role::findActive(RbacDefaults::DEFAULT_MERCHANT_ID, RbacDefaults::DEFAULT_APP_ID)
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
    private function staffRoleMap(int $staffId): array
    {
        $map = [];
        $bindings = StaffRole::find()
            ->andWhere([
                'staff_id' => $staffId,
                'app_id' => RbacDefaults::DEFAULT_APP_ID,
            ])
            ->all();

        foreach ($bindings as $binding) {
            $map[(int)$binding->role_id] = $binding;
        }

        return $map;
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
