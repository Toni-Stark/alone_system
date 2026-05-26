<?php

namespace app\common\models\rbac;

use app\common\services\auth\StaffPasswordService;
use app\common\services\rbac\RbacDefaults;
use Yii;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * ActiveRecord model for the RBAC staff table.
 *
 * @property int $uid
 * @property int $merchant_id
 * @property int $app_id
 * @property string $app_ids
 * @property int $type
 * @property string $nickname
 * @property string $mobile
 * @property string $email
 * @property int $sex
 * @property string $avatar
 * @property string $login_name
 * @property string $login_pwd
 * @property string $login_salt
 * @property int $dept_id
 * @property int $status
 * @property int $superior_id
 * @property string $superior_id_str
 * @property string $created_time
 * @property string $updated_time
 */
class Staff extends ActiveRecord
{
    public const TYPE_NORMAL = 1;
    public const TYPE_ADMIN = 99;

    public const SEX_UNKNOWN = 0;
    public const SEX_MALE = 1;
    public const SEX_FEMALE = 2;

    public $password = '';

    public static function tableName()
    {
        return '{{%staff}}';
    }

    public static function primaryKey()
    {
        return ['uid'];
    }

    public function rules()
    {
        return [
            [['nickname', 'mobile', 'login_name', 'app_ids'], 'trim'],
            [['email', 'avatar', 'password'], 'trim'],
            [['nickname', 'mobile', 'login_name'], 'required'],
            [['password'], 'required', 'when' => function (self $model) {
                return $model->isNewRecord;
            }],
            [['merchant_id'], 'default', 'value' => RbacDefaults::DEFAULT_MERCHANT_ID],
            [['app_id'], 'default', 'value' => RbacDefaults::DEFAULT_APP_ID],
            [['app_ids'], 'default', 'value' => ''],
            [['type'], 'default', 'value' => static::TYPE_NORMAL],
            [['sex'], 'default', 'value' => static::SEX_UNKNOWN],
            [['dept_id', 'superior_id'], 'default', 'value' => 0],
            [['status'], 'default', 'value' => RbacDefaults::STATUS_ACTIVE],
            [['login_pwd', 'login_salt', 'avatar', 'superior_id_str'], 'default', 'value' => ''],
            [['merchant_id', 'app_id', 'type', 'sex', 'dept_id', 'status', 'superior_id'], 'integer'],
            [['type'], 'in', 'range' => [static::TYPE_NORMAL, static::TYPE_ADMIN]],
            [['sex'], 'in', 'range' => [static::SEX_UNKNOWN, static::SEX_MALE, static::SEX_FEMALE]],
            [['status'], 'in', 'range' => [RbacDefaults::STATUS_INACTIVE, RbacDefaults::STATUS_ACTIVE]],
            [['nickname', 'email'], 'string', 'max' => 100],
            [['mobile'], 'string', 'max' => 20],
            [['login_name'], 'string', 'max' => 50],
            [['login_pwd', 'avatar'], 'string', 'max' => 255],
            [['login_salt'], 'string', 'max' => 64],
            [['superior_id_str', 'app_ids'], 'string', 'max' => 500],
            [['password'], 'string', 'min' => 6, 'max' => 72],
            [['email'], 'email'],
            [['app_ids'], 'validateAuthorizedAppIds'],
            [['dept_id'], 'validateDepartment'],
            [['superior_id'], 'validateSuperior'],
            [['login_name'], 'unique'],
            [['merchant_id', 'app_id', 'mobile'], 'unique', 'targetAttribute' => ['merchant_id', 'app_id', 'mobile']],
            [['created_time', 'updated_time'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'uid' => '员工ID',
            'merchant_id' => '商户ID',
            'app_id' => '应用ID',
            'app_ids' => '授权应用',
            'type' => '员工类型',
            'nickname' => '昵称',
            'mobile' => '手机号',
            'email' => '邮箱',
            'sex' => '性别',
            'avatar' => '头像',
            'login_name' => '登录名',
            'password' => '密码',
            'login_pwd' => '密码Hash',
            'login_salt' => '密码盐',
            'dept_id' => '所属部门',
            'status' => '状态',
            'superior_id' => '直属上级',
            'superior_id_str' => '上级路径',
            'created_time' => '创建时间',
            'updated_time' => '更新时间',
        ];
    }

    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }

        $this->app_ids = static::normalizeAuthorizedAppIds($this->app_ids, (int)$this->app_id);

        if (trim((string)$this->password) !== '') {
            $this->setPassword((string)$this->password);
        }

        $this->superior_id_str = $this->buildSuperiorPath((int)$this->superior_id);

        return true;
    }

    public function setPassword(string $password): void
    {
        $this->login_pwd = Yii::$app->security->generatePasswordHash($password);
        $this->login_salt = '';
    }

    public function validatePassword(string $password): bool
    {
        return StaffPasswordService::validateStaffPassword($this, $password);
    }

    public function validateAuthorizedAppIds($attribute, $params): void
    {
        $appIds = (string)$this->$attribute;
        if ($appIds !== '' && !preg_match('/^[1-9]\d*(,[1-9]\d*)*$/', $appIds)) {
            $this->addError($attribute, '授权应用必须是英文逗号分隔的正整数。');
        }
    }

    public function getAuthorizedAppIds(): array
    {
        return static::parseAuthorizedAppIds($this->app_ids, (int)$this->app_id);
    }

    public function setAuthorizedAppIds($appIds): void
    {
        $this->app_ids = static::normalizeAuthorizedAppIds($appIds);
    }

    public function hasAuthorizedApp(int $appId): bool
    {
        if ($appId <= 0) {
            return false;
        }

        return in_array($appId, $this->getAuthorizedAppIds(), true);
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

    public function validateSuperior($attribute, $params): void
    {
        $superiorId = (int)$this->$attribute;
        if ($superiorId <= 0) {
            return;
        }

        if (!$this->isNewRecord && $superiorId === (int)$this->uid) {
            $this->addError($attribute, '直属上级不能是当前员工。');

            return;
        }

        $exists = static::findActive((int)$this->merchant_id, (int)$this->app_id)
            ->andWhere(['uid' => $superiorId])
            ->exists();

        if (!$exists) {
            $this->addError($attribute, '直属上级不存在或已禁用。');

            return;
        }

        if (!$this->isNewRecord && $this->isDescendantId($superiorId)) {
            $this->addError($attribute, '直属上级不能是当前员工的下级。');
        }
    }

    public static function findActive($merchantId = null, $appId = null): ActiveQuery
    {
        $query = static::find()->andWhere(['status' => RbacDefaults::STATUS_ACTIVE]);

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

    public function getSuperior(): ActiveQuery
    {
        return $this->hasOne(static::class, ['uid' => 'superior_id']);
    }

    public function getSubordinates(): ActiveQuery
    {
        return $this->hasMany(static::class, ['superior_id' => 'uid']);
    }

    public function getStaffRoles(): ActiveQuery
    {
        return $this->hasMany(StaffRole::class, ['staff_id' => 'uid']);
    }

    public function getRoles(): ActiveQuery
    {
        return $this->hasMany(Role::class, ['id' => 'role_id'])
            ->via('staffRoles');
    }

    public function isDescendantId(int $candidateId): bool
    {
        if ($candidateId <= 0 || $this->isNewRecord) {
            return false;
        }

        $rows = static::find()
            ->select(['uid', 'superior_id'])
            ->asArray()
            ->all();

        return static::containsDescendant((int)$this->uid, $candidateId, $rows);
    }

    private static function parseAuthorizedAppIds($value, int $fallbackAppId = 0): array
    {
        $ids = [];
        $items = is_array($value) ? $value : explode(',', (string)$value);
        foreach ($items as $item) {
            if (is_int($item)) {
                $id = $item;
            } else {
                $item = trim((string)$item);
                if ($item === '' || !ctype_digit($item)) {
                    continue;
                }
                $id = (int)$item;
            }

            if ($id > 0) {
                $ids[$id] = $id;
            }
        }

        if ($ids === [] && $fallbackAppId > 0) {
            $ids[$fallbackAppId] = $fallbackAppId;
        }

        ksort($ids);

        return array_values($ids);
    }

    private static function normalizeAuthorizedAppIds($value, int $fallbackAppId = 0): string
    {
        return implode(',', static::parseAuthorizedAppIds($value, $fallbackAppId));
    }

    private function buildSuperiorPath(int $superiorId): string
    {
        if ($superiorId <= 0) {
            return '';
        }

        $superior = static::find()
            ->select(['uid', 'superior_id_str'])
            ->where(['uid' => $superiorId])
            ->asArray()
            ->one();

        if (!$superior) {
            return '';
        }

        $path = trim((string)$superior['superior_id_str'], ',');
        $ids = $path === '' ? [] : explode(',', $path);
        $ids[] = (string)$superior['uid'];

        return implode(',', array_filter($ids, static function ($id) {
            return $id !== '';
        }));
    }

    private static function containsDescendant(int $rootId, int $candidateId, array $rows): bool
    {
        $childrenBySuperior = [];
        foreach ($rows as $row) {
            $childrenBySuperior[(int)$row['superior_id']][] = (int)$row['uid'];
        }

        $stack = $childrenBySuperior[$rootId] ?? [];
        while ($stack) {
            $id = array_pop($stack);
            if ($id === $candidateId) {
                return true;
            }

            foreach ($childrenBySuperior[$id] ?? [] as $childId) {
                $stack[] = $childId;
            }
        }

        return false;
    }
}
