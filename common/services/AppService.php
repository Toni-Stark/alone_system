<?php

namespace app\common\services;

class AppService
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
                'module' => 'company',
                'label' => 'Company',
                'brand' => 'Company',
                'homeUrl' => '/company/inquiry/index',
                'description' => 'Company 管理后台',
            ],
        ];
    }

    public static function setApplicationsForTest(?array $applications): void
    {
        self::$applicationsForTest = $applications;
    }
}
