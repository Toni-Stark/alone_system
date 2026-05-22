<?php

namespace app\common\models\rbac;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * ActiveRecord model for the RBAC role table.
 *
 * @property int $id
 * @property int $merchant_id
 * @property int $app_id
 * @property string $name
 * @property int $pid
 * @property int $dept_id
 * @property int $status
 * @property string $created_time
 * @property string $updated_time
 */
class Role extends ActiveRecord
{
    public const STATUS_INACTIVE = 0;
    public const STATUS_ACTIVE = 1;

    public const DEFAULT_MERCHANT_ID = 0;
    public const DEFAULT_APP_ID = 1;

    public static function tableName()
    {
        return '{{%role}}';
    }

    public function rules()
    {
        return [
            [['name'], 'trim'],
            [['name'], 'required'],
            [['merchant_id'], 'default', 'value' => static::DEFAULT_MERCHANT_ID],
            [['app_id'], 'default', 'value' => static::DEFAULT_APP_ID],
            [['pid', 'dept_id'], 'default', 'value' => 0],
            [['status'], 'default', 'value' => static::STATUS_ACTIVE],
            [['merchant_id', 'app_id', 'pid', 'dept_id', 'status'], 'integer'],
            [['status'], 'in', 'range' => [static::STATUS_INACTIVE, static::STATUS_ACTIVE]],
            [['name'], 'string', 'max' => 100],
            [['pid'], 'validateParent'],
            [['dept_id'], 'validateDepartment'],
            [['merchant_id', 'app_id', 'dept_id', 'pid', 'name', 'status'], 'unique', 'targetAttribute' => ['merchant_id', 'app_id', 'dept_id', 'pid', 'name', 'status']],
            [['created_time', 'updated_time'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => '角色ID',
            'merchant_id' => '商户ID',
            'app_id' => '应用ID',
            'name' => '角色名称',
            'pid' => '父级角色',
            'dept_id' => '所属部门',
            'status' => '状态',
            'created_time' => '创建时间',
            'updated_time' => '更新时间',
        ];
    }

    public function validateParent($attribute, $params): void
    {
        $parentId = (int)$this->$attribute;
        if ($parentId <= 0 || $this->isNewRecord) {
            return;
        }

        $id = (int)$this->id;
        if ($parentId === $id) {
            $this->addError($attribute, '父级角色不能是当前角色。');

            return;
        }

        if ($this->isDescendantId($parentId)) {
            $this->addError($attribute, '父级角色不能是当前角色的子角色。');
        }
    }

    public function validateDepartment($attribute, $params): void
    {
        $departmentId = (int)$this->$attribute;
        if ($departmentId <= 0) {
            return;
        }

        $exists = Department::findActive((int)$this->merchant_id, (int)$this->app_id)
            ->andWhere(['id' => $departmentId])
            ->exists();

        if (!$exists) {
            $this->addError($attribute, '所属部门不存在或已禁用。');
        }
    }

    public static function findActive($merchantId = null, $appId = null): ActiveQuery
    {
        $query = static::find()->andWhere(['status' => static::STATUS_ACTIVE]);

        if ($merchantId !== null) {
            $query->andWhere(['merchant_id' => $merchantId]);
        }
        if ($appId !== null) {
            $query->andWhere(['app_id' => $appId]);
        }

        return $query;
    }

    public function getDepartment(): ActiveQuery
    {
        return $this->hasOne(Department::class, ['id' => 'dept_id']);
    }

    public function getParent(): ActiveQuery
    {
        return $this->hasOne(static::class, ['id' => 'pid']);
    }

    public function getChildren(): ActiveQuery
    {
        return $this->hasMany(static::class, ['pid' => 'id']);
    }

    public function getActiveChildren(): ActiveQuery
    {
        return $this->getChildren()->andWhere(['status' => static::STATUS_ACTIVE]);
    }

    public function isDescendantId(int $candidateId): bool
    {
        if ($candidateId <= 0 || $this->isNewRecord) {
            return false;
        }

        $rows = static::find()
            ->select(['id', 'pid'])
            ->asArray()
            ->all();

        return static::containsDescendant((int)$this->id, $candidateId, $rows);
    }

    private static function containsDescendant(int $rootId, int $candidateId, array $rows): bool
    {
        $childrenByPid = [];
        foreach ($rows as $row) {
            $childrenByPid[(int)$row['pid']][] = (int)$row['id'];
        }

        $stack = $childrenByPid[$rootId] ?? [];
        while ($stack) {
            $id = array_pop($stack);
            if ($id === $candidateId) {
                return true;
            }

            foreach ($childrenByPid[$id] ?? [] as $childId) {
                $stack[] = $childId;
            }
        }

        return false;
    }
}
