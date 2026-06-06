<?php

namespace app\common\models\isp;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use Throwable;

/**
 * ActiveRecord model for ISP merchant API credentials.
 *
 * @property int $id
 * @property int $merchant_id
 * @property string $merchant_name
 * @property string $app_key
 * @property string $secret
 * @property int $status
 * @property int $allow_fixture_state_fields
 * @property string $note
 * @property string $created_time
 * @property string $updated_time
 */
class IspMerchant extends ActiveRecord
{
    public const STATUS_DISABLED = 0;
    public const STATUS_ENABLED = 1;

    public static function tableName()
    {
        return '{{%isp_merchant}}';
    }

    public function rules()
    {
        return [
            [['merchant_name', 'app_key', 'secret', 'note'], 'trim'],
            [['merchant_id', 'merchant_name', 'app_key', 'secret'], 'required'],
            [['merchant_id'], 'default', 'value' => 0],
            [['merchant_name', 'app_key', 'secret', 'note'], 'default', 'value' => ''],
            [['status'], 'default', 'value' => self::STATUS_ENABLED],
            [['allow_fixture_state_fields'], 'default', 'value' => 0],
            [['merchant_id', 'status', 'allow_fixture_state_fields'], 'integer'],
            [['merchant_id'], 'integer', 'min' => 1],
            [['status'], 'in', 'range' => [self::STATUS_DISABLED, self::STATUS_ENABLED]],
            [['allow_fixture_state_fields'], 'in', 'range' => [0, 1]],
            [['created_time', 'updated_time'], 'safe'],
            [['merchant_name', 'app_key'], 'string', 'max' => 128],
            [['secret'], 'string', 'max' => 255],
            [['note'], 'string', 'max' => 2000],
            [['app_key'], 'unique', 'message' => '当前 App Key 已存在。'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => '自增ID',
            'merchant_id' => '商户ID',
            'merchant_name' => '商户名称',
            'app_key' => 'API App Key',
            'secret' => 'API Secret',
            'status' => '状态',
            'allow_fixture_state_fields' => '允许夹具状态字段',
            'note' => '备注',
            'created_time' => '创建时间',
            'updated_time' => '更新时间',
        ];
    }

    public static function findByAppKey(string $appKey): ActiveQuery
    {
        return static::find()->andWhere(['app_key' => $appKey]);
    }

    public static function enabledMerchantOptions(int $identityMerchantId = 0, bool $includeAll = false): array
    {
        $options = $includeAll ? ['0' => '全部来源'] : [];
        $query = static::find()
            ->select(['merchant_id', 'merchant_name'])
            ->andWhere(['status' => self::STATUS_ENABLED])
            ->orderBy(['merchant_id' => SORT_ASC, 'id' => SORT_ASC])
            ->asArray();

        if (!$includeAll) {
            if ($identityMerchantId <= 0) {
                return [];
            }
            $query->andWhere(['merchant_id' => $identityMerchantId]);
        }

        try {
            $rows = $query->all();
        } catch (Throwable $e) {
            return $options;
        }

        foreach ($rows as $row) {
            $merchantId = (int)($row['merchant_id'] ?? 0);
            if ($merchantId <= 0) {
                continue;
            }

            $name = trim((string)($row['merchant_name'] ?? ''));
            $options[(string)$merchantId] = $name === '' ? '商户 ' . $merchantId : $name;
        }

        return $options;
    }

    public function isEnabled(): bool
    {
        return (int)$this->status === self::STATUS_ENABLED;
    }

    public function toAuthClient(): array
    {
        return [
            'merchant_id' => (int)$this->merchant_id,
            'secret' => (string)$this->secret,
            'status' => $this->isEnabled(),
            'allow_fixture_state_fields' => (int)$this->allow_fixture_state_fields === 1,
            'source' => 'isp_merchant',
        ];
    }
}
