<?php

namespace app\common\models\rbac;

use app\common\services\rbac\RbacDefaults;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * ActiveRecord model for the RBAC staff_role table.
 *
 * staff_role.app_id is the role binding context. It is not an application
 * access grant for the staff account.
 *
 * @property int $id
 * @property int $staff_id
 * @property int $role_id
 * @property int $app_id
 * @property int $status
 * @property string $created_time
 * @property string $updated_time
 */
class StaffRole extends ActiveRecord
{
    public static function tableName()
    {
        return '{{%staff_role}}';
    }

    public function rules()
    {
        return [
            [['staff_id', 'role_id'], 'required'],
            [['staff_id', 'role_id', 'app_id', 'status'], 'integer'],
            [['app_id'], 'default', 'value' => RbacDefaults::DEFAULT_APP_ID],
            [['status'], 'default', 'value' => RbacDefaults::STATUS_ACTIVE],
            [['status'], 'in', 'range' => [RbacDefaults::STATUS_INACTIVE, RbacDefaults::STATUS_ACTIVE]],
            [['staff_id'], 'validateStaff'],
            [['role_id'], 'validateRole'],
            [['staff_id', 'role_id', 'app_id'], 'unique', 'targetAttribute' => ['staff_id', 'role_id', 'app_id']],
            [['created_time', 'updated_time'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => '主键ID',
            'staff_id' => '员工ID',
            'role_id' => '角色ID',
            'app_id' => '角色上下文应用ID',
            'status' => '状态',
            'created_time' => '创建时间',
            'updated_time' => '更新时间',
        ];
    }

    public function validateStaff($attribute, $params): void
    {
        $staffId = (int)$this->$attribute;
        if ($staffId <= 0) {
            $this->addError($attribute, '员工不能为空。');

            return;
        }

        $staff = Staff::findActive()
            ->andWhere(['uid' => $staffId])
            ->one();
        if ($staff === null) {
            $this->addError($attribute, '员工不存在或已禁用。');

            return;
        }

        if (!$staff->hasAuthorizedApp((int)$this->app_id)) {
            $this->addError($attribute, '员工未授权当前应用。');
        }
    }

    public function validateRole($attribute, $params): void
    {
        $roleId = (int)$this->$attribute;
        if ($roleId <= 0) {
            $this->addError($attribute, '角色不能为空。');

            return;
        }

        if (!Role::findActive(null, (int)$this->app_id)->andWhere(['id' => $roleId])->exists()) {
            $this->addError($attribute, '角色不存在或已禁用。');
        }
    }

    public static function findActive($appId = null): ActiveQuery
    {
        $query = static::find()->andWhere(['status' => RbacDefaults::STATUS_ACTIVE]);

        if ($appId !== null) {
            $query->andWhere(['app_id' => $appId]);
        }

        return $query;
    }

    public function getStaff(): ActiveQuery
    {
        return $this->hasOne(Staff::class, ['uid' => 'staff_id']);
    }

    public function getRole(): ActiveQuery
    {
        return $this->hasOne(Role::class, ['id' => 'role_id']);
    }

    public function activate(): void
    {
        $this->status = RbacDefaults::STATUS_ACTIVE;
    }

    public function deactivate(): void
    {
        $this->status = RbacDefaults::STATUS_INACTIVE;
    }
}
