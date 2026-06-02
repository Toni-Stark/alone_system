<?php

namespace app\common\models\rbac;

use app\common\services\rbac\RbacDefaults;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * ActiveRecord model for the RBAC role_action table.
 *
 * @property int $id
 * @property int $role_id
 * @property int $action_id
 * @property int $status
 * @property string $created_time
 * @property string $updated_time
 */
class RoleAction extends ActiveRecord
{
    public static function tableName()
    {
        return '{{%role_action}}';
    }

    public function rules()
    {
        return [
            [['role_id', 'action_id'], 'required'],
            [['role_id', 'action_id', 'status'], 'integer'],
            [['status'], 'default', 'value' => RbacDefaults::STATUS_ACTIVE],
            [['status'], 'in', 'range' => [RbacDefaults::STATUS_INACTIVE, RbacDefaults::STATUS_ACTIVE]],
            [['role_id'], 'validateRole'],
            [['action_id'], 'validateAction'],
            [['role_id', 'action_id'], 'unique', 'targetAttribute' => ['role_id', 'action_id']],
            [['created_time', 'updated_time'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => '岗位权限ID',
            'role_id' => '岗位ID',
            'action_id' => '权限ID',
            'status' => '状态',
            'created_time' => '创建时间',
            'updated_time' => '更新时间',
        ];
    }

    public function validateRole($attribute, $params): void
    {
        $roleId = (int)$this->$attribute;
        if ($roleId <= 0) {
            $this->addError($attribute, '岗位不能为空。');

            return;
        }

        if (!Role::findActive()->andWhere(['id' => $roleId])->exists()) {
            $this->addError($attribute, '岗位不存在或已禁用。');
        }
    }

    public function validateAction($attribute, $params): void
    {
        $actionId = (int)$this->$attribute;
        if ($actionId <= 0) {
            $this->addError($attribute, '权限不能为空。');

            return;
        }

        if (!Action::findActive()->andWhere(['id' => $actionId])->exists()) {
            $this->addError($attribute, '权限不存在或已禁用。');
        }
    }

    public static function findActive(): ActiveQuery
    {
        return static::find()->andWhere(['status' => RbacDefaults::STATUS_ACTIVE]);
    }

    public function getRole(): ActiveQuery
    {
        return $this->hasOne(Role::class, ['id' => 'role_id']);
    }

    public function getAction(): ActiveQuery
    {
        return $this->hasOne(Action::class, ['id' => 'action_id']);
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
