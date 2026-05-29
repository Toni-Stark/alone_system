<?php

namespace app\common\models\applog;

use yii\db\ActiveRecord;

/**
 * ActiveRecord model for application access logs.
 *
 * @property int $id
 * @property int $merchant_id
 * @property int $app_id
 * @property int $staff_id
 * @property string $staff_name
 * @property string $referer_url
 * @property string $target_url
 * @property string $query_params
 * @property string $ua
 * @property string $ip
 * @property string $ip_desc
 * @property string $note
 * @property string $created_time
 */
class AppAccessLog extends ActiveRecord
{
    public static function tableName()
    {
        return '{{%app_access_log}}';
    }

    public function rules()
    {
        return [
            [['merchant_id', 'app_id', 'staff_id'], 'default', 'value' => 0],
            [['staff_name', 'referer_url', 'target_url', 'query_params', 'ua', 'ip', 'ip_desc', 'note'], 'default', 'value' => ''],
            [['merchant_id', 'app_id', 'staff_id'], 'integer'],
            [['staff_name', 'referer_url', 'target_url', 'query_params', 'ua', 'ip', 'ip_desc', 'note'], 'trim'],
            [['staff_name', 'ip_desc'], 'string', 'max' => 100],
            [['referer_url', 'target_url', 'note'], 'string', 'max' => 1000],
            [['query_params'], 'string', 'max' => 10000],
            [['ua'], 'string', 'max' => 500],
            [['ip'], 'string', 'max' => 64],
            [['created_time'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => '访问日志ID',
            'merchant_id' => '商户ID',
            'app_id' => '应用ID',
            'staff_id' => '员工ID',
            'staff_name' => '员工展示名',
            'referer_url' => '来源URL',
            'target_url' => '目标URL',
            'query_params' => '请求参数',
            'ua' => 'User-Agent',
            'ip' => '客户端IP',
            'ip_desc' => 'IP归属地描述',
            'note' => '备注',
            'created_time' => '创建时间',
        ];
    }
}
