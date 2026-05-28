<?php

namespace app\common\models\auth;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * ActiveRecord model for staff third-party login bindings.
 *
 * @property int $id
 * @property int $merchant_id
 * @property int $staff_id
 * @property string $openid
 * @property string $unionid
 * @property string $type
 * @property int $status
 * @property string $created_time
 * @property string $updated_time
 */
class StaffOauthBind extends ActiveRecord
{
    public const TYPE_WECHAT_OPEN = 'wechat_open';

    public const STATUS_INACTIVE = 0;
    public const STATUS_ACTIVE = 1;

    public static function tableName()
    {
        return '{{%staff_oauth_bind}}';
    }

    public function rules()
    {
        return [
            [['merchant_id', 'staff_id'], 'default', 'value' => 0],
            [['type'], 'default', 'value' => static::TYPE_WECHAT_OPEN],
            [['status'], 'default', 'value' => static::STATUS_ACTIVE],
            [['openid', 'unionid'], 'default', 'value' => ''],
            [['merchant_id', 'staff_id', 'status'], 'integer'],
            [['status'], 'in', 'range' => [static::STATUS_INACTIVE, static::STATUS_ACTIVE]],
            [['type'], 'in', 'range' => [static::TYPE_WECHAT_OPEN]],
            [['openid', 'unionid'], 'trim'],
            [['openid', 'unionid'], 'required'],
            [['openid', 'unionid'], 'string', 'max' => 128],
            [['type'], 'string', 'max' => 32],
            [['created_time', 'updated_time'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => '绑定ID',
            'merchant_id' => '商户ID',
            'staff_id' => '员工ID',
            'openid' => '微信OpenID',
            'unionid' => '微信UnionID',
            'type' => '绑定类型',
            'status' => '状态',
            'created_time' => '创建时间',
            'updated_time' => '更新时间',
        ];
    }

    public static function findActive(): ActiveQuery
    {
        return static::find()->andWhere(['status' => static::STATUS_ACTIVE]);
    }

    public static function findActiveWechatOpen(): ActiveQuery
    {
        return static::findActive()->andWhere(['type' => static::TYPE_WECHAT_OPEN]);
    }

    public static function findActiveWechatOpenByStaff(int $staffId, ?int $merchantId = null): ActiveQuery
    {
        $query = static::findActiveWechatOpen()->andWhere(['staff_id' => $staffId]);

        if ($merchantId !== null) {
            $query->andWhere(['merchant_id' => $merchantId]);
        }

        return $query;
    }

    public static function findActiveWechatOpenByIdentity(string $openid, string $unionid): ActiveQuery
    {
        return static::findActiveWechatOpen()->andWhere([
            'openid' => $openid,
            'unionid' => $unionid,
        ]);
    }

    public function getMaskedOpenid(): string
    {
        return static::maskIdentity((string)$this->openid);
    }

    public function getMaskedUnionid(): string
    {
        return static::maskIdentity((string)$this->unionid);
    }

    private static function maskIdentity(string $value): string
    {
        $length = strlen($value);
        if ($length <= 8) {
            return $value === '' ? '' : str_repeat('*', $length);
        }

        return substr($value, 0, 4) . str_repeat('*', max(4, $length - 8)) . substr($value, -4);
    }
}
