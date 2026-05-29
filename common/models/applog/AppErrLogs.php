<?php

namespace app\common\models\applog;

use yii\db\ActiveRecord;

/**
 * ActiveRecord model for application error logs.
 *
 * @property int $id
 * @property string $app_name
 * @property int $merchant_id
 * @property string $request_uri
 * @property string $referer
 * @property string $content
 * @property string $ip
 * @property string $ua
 * @property string $cookies
 * @property string $created_time
 */
class AppErrLogs extends ActiveRecord
{
    public static function tableName()
    {
        return '{{%app_err_logs}}';
    }

    public function rules()
    {
        return [
            [['merchant_id'], 'default', 'value' => 0],
            [['app_name', 'request_uri', 'referer', 'content', 'ip', 'ua', 'cookies'], 'default', 'value' => ''],
            [['merchant_id'], 'integer'],
            [['app_name', 'request_uri', 'referer', 'content', 'ip', 'ua', 'cookies'], 'trim'],
            [['app_name'], 'string', 'max' => 50],
            [['request_uri', 'referer', 'ua', 'cookies'], 'string', 'max' => 1000],
            [['content'], 'string', 'max' => 5000],
            [['ip'], 'string', 'max' => 64],
            [['created_time'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => '错误日志ID',
            'app_name' => '应用或模块名称',
            'merchant_id' => '商户ID',
            'request_uri' => '请求URI',
            'referer' => '来源URL',
            'content' => '错误摘要',
            'ip' => '客户端IP',
            'ua' => 'User-Agent',
            'cookies' => 'Cookie摘要',
            'created_time' => '创建时间',
        ];
    }
}
