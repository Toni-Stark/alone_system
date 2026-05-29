<?php

$envInt = static function (string $name, int $default): int {
    $value = getenv($name);
    if ($value === false || $value === '') {
        return $default;
    }

    return max(0, (int)$value);
};

$envBool = static function (string $name, bool $default): bool {
    $value = getenv($name);
    if ($value === false || $value === '') {
        return $default;
    }

    return in_array(strtolower((string)$value), ['1', 'true', 'yes', 'on'], true);
};

return [
    'systemName' => 'ICP Platform',
    'version' => 'v0.4',
    'static' => [
        'domain' => '',
    ],
    'visibleApps' => [
        'icp',
        'isp',
    ],
    'applications' => [
        1 => [
            'module' => 'icp',
            'label' => 'ICP',
            'brand' => 'ICP Platform',
            'homeUrl' => '/icp',
            'description' => '工信数据核查系统',
        ],
        2 => [
            'module' => 'isp',
            'label' => 'ISP',
            'brand' => 'ISP Platform',
            'homeUrl' => '/isp',
            'description' => '接入商信息核查系统',
        ],
    ],
    'defaultMerchantId' => 'default-merchant',
    'wccOpenApi' => [
        'baseUrl' => rtrim((string)(getenv('ICP_PLATFORM_WCC_API_BASE_URL') ?: ''), '/'),
        'appId' => getenv('ICP_PLATFORM_WCC_API_APP_ID') ?: '',
        'appKey' => getenv('ICP_PLATFORM_WCC_API_APP_KEY') ?: '',
        'timeout' => max(1, $envInt('ICP_PLATFORM_WCC_API_TIMEOUT', 5)),
    ],
    'auth' => [
        'authCookieName' => getenv('ICP_PLATFORM_AUTH_COOKIE_NAME') ?: 'icp_staff_auth',
        'captchaCookieName' => getenv('ICP_PLATFORM_CAPTCHA_COOKIE_NAME') ?: 'icp_captcha_id',
        'applicationCookieName' => getenv('ICP_PLATFORM_APP_COOKIE_NAME') ?: 'icp_current_app',
        'authTokenSalt' => getenv('ICP_PLATFORM_AUTH_TOKEN_SALT') ?: '',
        'captchaHashKey' => getenv('ICP_PLATFORM_CAPTCHA_HASH_KEY') ?: '',
        'tokenExpire' => $envInt('ICP_PLATFORM_AUTH_TOKEN_EXPIRE', 7200),
        'rememberExpire' => $envInt('ICP_PLATFORM_AUTH_REMEMBER_EXPIRE', 1209600),
        'captchaExpire' => $envInt('ICP_PLATFORM_CAPTCHA_EXPIRE', 300),
        'captchaLength' => $envInt('ICP_PLATFORM_CAPTCHA_LENGTH', 4),
        'captchaWidth' => $envInt('ICP_PLATFORM_CAPTCHA_WIDTH', 100),
        'captchaHeight' => $envInt('ICP_PLATFORM_CAPTCHA_HEIGHT', 37),
        'captchaFontFile' => getenv('ICP_PLATFORM_CAPTCHA_FONT_FILE') ?: '',
        'wechatOpenLogin' => [
            'enabled' => $envBool('ICP_PLATFORM_WECHAT_OPEN_ENABLED', false),
            'appId' => getenv('ICP_PLATFORM_WECHAT_OPEN_APP_ID') ?: '',
            'appSecret' => getenv('ICP_PLATFORM_WECHAT_OPEN_APP_SECRET') ?: '',
            'loginRedirectUri' => getenv('ICP_PLATFORM_WECHAT_OPEN_LOGIN_REDIRECT_URI') ?: '',
            'bindRedirectUri' => getenv('ICP_PLATFORM_WECHAT_OPEN_BIND_REDIRECT_URI') ?: '',
            'stateTtl' => $envInt('ICP_PLATFORM_WECHAT_OPEN_STATE_TTL', 300),
            'httpTimeout' => $envInt('ICP_PLATFORM_WECHAT_OPEN_HTTP_TIMEOUT', 5),
        ],
        'publicRoutes' => [
            'home/user/login',
            'home/user/captcha',
            'home/user/wechat-open-config',
            'home/user/wechat-open-callback',
            'home/user/logout',
            'home/default/error',
        ],
    ],
];
