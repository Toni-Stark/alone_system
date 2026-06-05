<?php

namespace app\common\config;

final class UrlRules
{
    public static function homeRules(): array
    {
        return [
            '' => 'home/default/application',
            'home/user/login' => 'home/user/login',
            'home/user/captcha' => 'home/user/captcha',
            'home/user/wechat-open-config' => 'home/user/wechat-open-config',
            'home/user/wechat-open-callback' => 'home/user/wechat-open-callback',
            'home/user/profile' => 'home/user/profile',
            'home/user/wechat-open-bind-config' => 'home/user/wechat-open-bind-config',
            'home/user/wechat-open-bind-callback' => 'home/user/wechat-open-bind-callback',
            'home/user/wechat-open-unbind' => 'home/user/wechat-open-unbind',
            'home/user/logout' => 'home/user/logout',
            'home/default/application' => 'home/default/application',
            'home/default/forbidden' => 'home/default/forbidden',
        ];
    }

    public static function rbacRules(): array
    {
        return [
            'home/<module_name>/rbac/<controller>/<action>' => 'home/rbac/<controller>/<action>',
        ];
    }

    public static function icpCompatibilityRules(): array
    {
        return [
            'icp' => 'icp/default/index',
            'icp/infosec/dns/<action>' => 'icp/infosec-dns/<action>',
            'icp/infosec-dns/verify-iframe' => 'icp/infosec-dns/verify-iframe',
        ];
    }

    public static function infosecPluginRules(): array
    {
        return [
            'GET,POST icp/infosec-dns/plugin-task' => 'icp/infosec-dns/plugin-task',
            'POST icp/infosec-dns/plugin-result' => 'icp/infosec-dns/plugin-result',
        ];
    }

    public static function icpRules(): array
    {
        return self::icpCompatibilityRules()
            + self::infosecPluginRules()
            + [
                'icp/infosec-dns/<action>' => 'icp/infosec-dns/<action>',
            ];
    }

    public static function apiRules(): array
    {
        return [
            'POST api/infosec/received' => 'api/infosec/received',
            'GET,POST api/infosec/result' => 'api/infosec/result',
            'POST api/icp/infosec/received' => 'api/infosec/received',
            'GET,POST api/icp/infosec/result' => 'api/infosec/result',
            'GET,POST api/icp/violation/info-sec-dns-sync' => 'api/infosec/info-sec-dns-sync',
        ];
    }

    public static function moduleRules(): array
    {
        return [
            'isp' => 'isp/default/index',
        ];
    }

    public static function defaultModuleRules(): array
    {
        return [
            'api' => 'api/default/index',
        ];
    }

    public static function rules(): array
    {
        return self::homeRules()
            + self::rbacRules()
            + self::icpRules()
            + self::moduleRules()
            + self::apiRules()
            + self::defaultModuleRules();
    }
}
