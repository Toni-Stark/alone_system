<?php

namespace app\common\config;

final class PublicRouteConfig
{
    public static function pageRoutes(): array
    {
        return [
            'home/user/login',
            'home/user/captcha',
            'home/user/wechat-open-config',
            'home/user/wechat-open-callback',
            'home/user/logout',
            'home/default/error',
        ];
    }

    public static function apiRoutes(): array
    {
        return [
            'api/infosec/received',
            'api/icp/infosec/received',
            'api/infosec/result',
            'api/icp/infosec/result',
            'api/icp/violation/info-sec-dns-sync',
        ];
    }

    public static function pluginJsonRoutes(): array
    {
        return [
            'icp/infosec-dns/plugin-task',
            'icp/infosec-dns/plugin-result',
        ];
    }

    public static function publicRoutes(): array
    {
        return array_values(array_unique(array_merge(
            self::pageRoutes(),
            self::apiRoutes()
        )));
    }

    public static function jsonPublicRoutes(): array
    {
        return array_values(array_unique(array_merge(
            self::apiRoutes(),
            self::pluginJsonRoutes()
        )));
    }

    public static function publicPrefixes(): array
    {
        return [];
    }
}
