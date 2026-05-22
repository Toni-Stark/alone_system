<?php

namespace app\common\models\rbac;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * ActiveRecord model for the RBAC action table.
 *
 * @property int $id
 * @property string $level1_name
 * @property string $level2_name
 * @property string $title
 * @property string $url
 * @property int $level1_weight
 * @property int $level2_weight
 * @property int $weight
 * @property int $status
 * @property int $merchant_id
 * @property int $app_id
 * @property string $created_time
 * @property string $updated_time
 */
class Action extends ActiveRecord
{
    public const STATUS_INACTIVE = 0;
    public const STATUS_ACTIVE = 1;

    public const DEFAULT_MERCHANT_ID = 0;
    public const DEFAULT_APP_ID = 1;

    public static function tableName()
    {
        return '{{%action}}';
    }

    public function rules()
    {
        return [
            [['level1_name', 'level2_name', 'title', 'url'], 'trim'],
            [['level1_name', 'level2_name', 'title', 'url'], 'required'],
            [['merchant_id'], 'default', 'value' => static::DEFAULT_MERCHANT_ID],
            [['app_id'], 'default', 'value' => static::DEFAULT_APP_ID],
            [['level1_weight', 'level2_weight', 'weight'], 'default', 'value' => 0],
            [['status'], 'default', 'value' => static::STATUS_ACTIVE],
            [['merchant_id', 'app_id', 'level1_weight', 'level2_weight', 'weight', 'status'], 'integer'],
            [['status'], 'in', 'range' => [static::STATUS_INACTIVE, static::STATUS_ACTIVE]],
            [['level1_name', 'level2_name'], 'string', 'max' => 100],
            [['title'], 'string', 'max' => 150],
            [['url'], 'string', 'max' => 500],
            [['url'], 'validateUrlList'],
            [['created_time', 'updated_time'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => '权限ID',
            'level1_name' => '一级菜单名称',
            'level2_name' => '二级菜单名称',
            'title' => '权限标题',
            'url' => '允许访问的URL',
            'level1_weight' => '一级菜单权重',
            'level2_weight' => '二级菜单权重',
            'weight' => '权限权重',
            'status' => '状态',
            'merchant_id' => '商户ID',
            'app_id' => '应用ID',
            'created_time' => '创建时间',
            'updated_time' => '更新时间',
        ];
    }

    public function beforeValidate()
    {
        if (parent::beforeValidate()) {
            $this->url = static::normalizeUrlList($this->url);

            return true;
        }

        return false;
    }

    public function validateUrlList($attribute, $params): void
    {
        if ($this->$attribute === '') {
            $this->addError($attribute, '至少填写一个URL。');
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

    public static function normalizeUrlList($value): string
    {
        $lines = preg_split('/\r\n|\r|\n/', (string)$value);
        $normalized = [];
        $seen = [];

        foreach ($lines as $line) {
            $url = trim($line);
            if ($url === '' || isset($seen[$url])) {
                continue;
            }

            $seen[$url] = true;
            $normalized[] = $url;
        }

        return implode("\n", $normalized);
    }

    public function getUrlItems(): array
    {
        if ($this->url === '') {
            return [];
        }

        return preg_split('/\n/', $this->url, -1, PREG_SPLIT_NO_EMPTY);
    }
}
