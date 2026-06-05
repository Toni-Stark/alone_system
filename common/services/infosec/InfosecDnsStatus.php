<?php

namespace app\common\services\infosec;

class InfosecDnsStatus
{
    public const IP_TYPE_UNKNOWN = 0;
    public const IP_TYPE_V4 = 4;
    public const IP_TYPE_V6 = 6;

    public const BOOLEAN_NO = 0;
    public const BOOLEAN_YES = 1;

    public const EXPORT_NO = 0;
    public const EXPORT_YES = 1;

    public const FILTER_PENDING = -20;
    public const FILTER_ROBOT_PENDING = -10;
    public const FILTER_FAILED = 0;
    public const FILTER_HANDLED = 1;

    public const REACHABLE_UNKNOWN = 0;
    public const REACHABLE_YES = 1;

    public const IMAGE_PENDING = -2;
    public const IMAGE_FAILED = 0;
    public const IMAGE_SUCCESS = 1;

    public const STATUS_DELETED = -2;
    public const STATUS_DISCARDED = 0;
    public const STATUS_NORMAL = 1;

    public const PLUGIN_RESULT_HANDLED = 'handled';
    public const PLUGIN_RESULT_IP_MISMATCH = 'ip_mismatch_discarded';
    public const PLUGIN_RESULT_NETWORK_ERROR = 'network_error';

    public static function ipTypeMap(): array
    {
        return [
            self::IP_TYPE_UNKNOWN => '未知',
            self::IP_TYPE_V4 => 'IPv4',
            self::IP_TYPE_V6 => 'IPv6',
        ];
    }

    public static function booleanMap(): array
    {
        return [
            self::BOOLEAN_NO => '否',
            self::BOOLEAN_YES => '是',
        ];
    }

    public static function exportStatusMap(): array
    {
        return [
            self::EXPORT_NO => '未导出',
            self::EXPORT_YES => '已导出',
        ];
    }

    public static function filterStatusMap(): array
    {
        return [
            self::FILTER_PENDING => '待处理',
            self::FILTER_ROBOT_PENDING => '机器人待判定',
            self::FILTER_FAILED => '处理失败',
            self::FILTER_HANDLED => '已处理',
        ];
    }

    public static function reachableStatusMap(): array
    {
        return [
            self::REACHABLE_UNKNOWN => '不可访问或未知',
            self::REACHABLE_YES => '可访问',
        ];
    }

    public static function imageStatusMap(): array
    {
        return [
            self::IMAGE_PENDING => '待截图',
            self::IMAGE_FAILED => '截图失败',
            self::IMAGE_SUCCESS => '截图成功',
        ];
    }

    public static function statusMap(): array
    {
        return [
            self::STATUS_DELETED => '人工删除',
            self::STATUS_DISCARDED => '废弃',
            self::STATUS_NORMAL => '正常',
        ];
    }

    public static function filterStatusOptions(): array
    {
        return array_keys(self::filterStatusMap());
    }

    public static function imageStatusOptions(): array
    {
        return array_keys(self::imageStatusMap());
    }

    public static function statusOptions(): array
    {
        return array_keys(self::statusMap());
    }

    public static function pluginMutableFilterStatuses(): array
    {
        return [
            self::FILTER_PENDING,
            self::FILTER_ROBOT_PENDING,
            self::FILTER_FAILED,
        ];
    }

    public static function exportStatusOptions(): array
    {
        return array_keys(self::exportStatusMap());
    }

    public static function booleanOptions(): array
    {
        return array_keys(self::booleanMap());
    }

    public static function ipTypeOptions(): array
    {
        return array_keys(self::ipTypeMap());
    }
}
