<?php

namespace app\common\models\infosec;

use app\common\services\infosec\InfosecDnsStatus;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * ActiveRecord model for infosec DNS/IP coverage gap data.
 *
 * @property int $id
 * @property int $merchant_id
 * @property int|string $third_id
 * @property string $dns_index
 * @property string $batch_no
 * @property string|null $check_date
 * @property string $ip
 * @property int $ip_type
 * @property string $province_name
 * @property string $city_name
 * @property string $isp
 * @property int $is_basis
 * @property int $is_active
 * @property int $port_active_num
 * @property string $port_active_list
 * @property int $domain_num
 * @property string $domain_list
 * @property int $is_cdn
 * @property int $is_cloud
 * @property int $is_export
 * @property int $filter_status
 * @property int $reachable_status
 * @property string $audit_image_url
 * @property int $image_status
 * @property int $status
 * @property string $note
 * @property string $created_time
 * @property string $updated_time
 */
class InfosecDns extends ActiveRecord
{
    public static function tableName()
    {
        return '{{%infosec_dns}}';
    }

    public function rules()
    {
        return [
            [['dns_index', 'batch_no', 'ip', 'province_name', 'city_name', 'isp', 'port_active_list', 'domain_list', 'audit_image_url', 'note'], 'trim'],
            [['merchant_id', 'third_id'], 'required'],
            [['merchant_id'], 'default', 'value' => 0],
            [['third_id'], 'default', 'value' => 0],
            [['dns_index', 'batch_no', 'ip', 'province_name', 'city_name', 'isp', 'port_active_list', 'domain_list', 'audit_image_url', 'note'], 'default', 'value' => ''],
            [['ip_type'], 'default', 'value' => InfosecDnsStatus::IP_TYPE_UNKNOWN],
            [['is_basis', 'is_active', 'is_cdn', 'is_cloud', 'is_export', 'reachable_status'], 'default', 'value' => InfosecDnsStatus::BOOLEAN_NO],
            [['port_active_num', 'domain_num'], 'default', 'value' => 0],
            [['filter_status'], 'default', 'value' => InfosecDnsStatus::FILTER_PENDING],
            [['image_status'], 'default', 'value' => InfosecDnsStatus::IMAGE_PENDING],
            [['status'], 'default', 'value' => InfosecDnsStatus::STATUS_NORMAL],
            [['merchant_id', 'third_id', 'ip_type', 'is_basis', 'is_active', 'port_active_num', 'domain_num', 'is_cdn', 'is_cloud', 'is_export', 'filter_status', 'reachable_status', 'image_status', 'status'], 'integer'],
            [['merchant_id', 'third_id', 'port_active_num', 'domain_num'], 'integer', 'min' => 0],
            [['ip_type'], 'in', 'range' => InfosecDnsStatus::ipTypeOptions()],
            [['is_basis', 'is_active', 'is_cdn', 'is_cloud', 'is_export', 'reachable_status'], 'in', 'range' => InfosecDnsStatus::booleanOptions()],
            [['filter_status'], 'in', 'range' => InfosecDnsStatus::filterStatusOptions()],
            [['image_status'], 'in', 'range' => InfosecDnsStatus::imageStatusOptions()],
            [['status'], 'in', 'range' => InfosecDnsStatus::statusOptions()],
            [['check_date', 'created_time', 'updated_time'], 'safe'],
            [['dns_index', 'batch_no', 'ip', 'province_name', 'city_name'], 'string', 'max' => 64],
            [['isp'], 'string', 'max' => 32],
            [['port_active_list'], 'string', 'max' => 500],
            [['domain_list', 'audit_image_url'], 'string', 'max' => 1000],
            [['note'], 'string', 'max' => 2000],
            [['ip', 'domain_list'], 'validateIpOrDomain'],
            [['merchant_id', 'third_id'], 'unique', 'targetAttribute' => ['merchant_id', 'third_id'], 'message' => '当前商户下外部数据ID已存在。'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => '自增ID',
            'merchant_id' => '商户ID',
            'third_id' => '外部系统数据ID',
            'dns_index' => 'DNS文档编号',
            'batch_no' => '批次号',
            'check_date' => '核查日期',
            'ip' => 'IP',
            'ip_type' => 'IP类型',
            'province_name' => '省份名称',
            'city_name' => '城市名称',
            'isp' => '运营商',
            'is_basis' => '基础数据命中',
            'is_active' => '活跃数据命中',
            'port_active_num' => '存活端口数量',
            'port_active_list' => '存活端口明细',
            'domain_num' => '域名数量',
            'domain_list' => '域名明细',
            'is_cdn' => '疑似CDN',
            'is_cloud' => '疑似云',
            'is_export' => '导出状态',
            'filter_status' => '处理状态',
            'reachable_status' => '可访问状态',
            'audit_image_url' => '研判截图地址',
            'image_status' => '截图状态',
            'status' => '业务状态',
            'note' => '备注',
            'created_time' => '创建时间',
            'updated_time' => '更新时间',
        ];
    }

    public function validateIpOrDomain($attribute, $params): void
    {
        if (trim((string)$this->ip) === '' && trim((string)$this->domain_list) === '') {
            $this->addError($attribute, 'IP 和域名明细至少填写一项。');
        }
    }

    public static function findByMerchantThirdId(int $merchantId, $thirdId): ActiveQuery
    {
        return static::find()->andWhere([
            'merchant_id' => $merchantId,
            'third_id' => $thirdId,
        ]);
    }

    public static function findNormalByMerchant(int $merchantId): ActiveQuery
    {
        return static::find()->andWhere([
            'merchant_id' => $merchantId,
            'status' => InfosecDnsStatus::STATUS_NORMAL,
        ]);
    }

    public function markExported(): void
    {
        $this->is_export = InfosecDnsStatus::EXPORT_YES;
    }

    public function markHandled(): void
    {
        $this->filter_status = InfosecDnsStatus::FILTER_HANDLED;
    }

    public function markFailed(): void
    {
        $this->filter_status = InfosecDnsStatus::FILTER_FAILED;
    }

    public function canPluginJudge(): bool
    {
        return (int)$this->status === InfosecDnsStatus::STATUS_NORMAL
            && in_array((int)$this->filter_status, InfosecDnsStatus::pluginMutableFilterStatuses(), true);
    }
}
