<?php

namespace app\common\services\rbac;

class RbacDefaults
{
    public const STATUS_ACTIVE = 1;
    public const STATUS_INACTIVE = 0;

    public const DEFAULT_MERCHANT_ID = 0;
    public const DEFAULT_APP_ID = 1;

    public static function statusMap(): array
    {
        return [
            self::STATUS_ACTIVE => 'Active',
            self::STATUS_INACTIVE => 'Inactive',
        ];
    }

    public static function defaultScope(): array
    {
        return [
            'merchant_id' => self::DEFAULT_MERCHANT_ID,
            'app_id' => self::DEFAULT_APP_ID,
        ];
    }
}
