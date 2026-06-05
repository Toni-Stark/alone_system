<?php

namespace app\common\config;

final class AppConfig
{
    private static ?array $applicationsForTest = null;

    public static function applications(): array
    {
        if (self::$applicationsForTest !== null) {
            return self::$applicationsForTest;
        }

        return [
            1 => [
                'app_id' => 1,
                'module' => 'icp',
                'label' => 'ICP',
                'brand' => 'ICP Platform',
                'homeUrl' => '/icp',
                'description' => '工信数据核查系统',
            ],
            'isp' => [
                'app_id' => 2,
                'module' => 'isp',
                'label' => 'ISP',
                'brand' => 'ISP Platform',
                'homeUrl' => '/isp',
                'description' => '接入商信息核查系统',
            ],
        ];
    }

    public static function setApplicationsForTest(?array $applications): void
    {
        self::$applicationsForTest = $applications;
    }
}
