<?php

$envInt = static function (string $name, int $default): int {
    $value = getenv($name);
    if ($value === false || $value === '') {
        return $default;
    }

    return max(0, (int)$value);
};

return [
    'systemName' => 'ICP Platform',
    'version' => 'v0.4',
    'static' => [
        'domain' => '',
    ],
    'visibleApps' => [
        'icp',
        'beian',
    ],
    'applications' => [
        1 => [
            'module' => 'icp',
            'label' => 'ICP',
            'brand' => 'ICP Platform',
            'homeUrl' => '/icp',
        ],
        2 => [
            'module' => 'beian',
            'label' => 'Beian',
            'brand' => 'Beian Platform',
            'homeUrl' => '/beian',
        ],
    ],
    'defaultMerchantId' => 'default-merchant',
    'auth' => [
        'authCookieName' => getenv('ICP_PLATFORM_AUTH_COOKIE_NAME') ?: 'icp_staff_auth',
        'captchaCookieName' => getenv('ICP_PLATFORM_CAPTCHA_COOKIE_NAME') ?: 'icp_captcha_id',
        'applicationCookieName' => getenv('ICP_PLATFORM_APP_COOKIE_NAME') ?: 'icp_current_app',
        'authTokenSalt' => getenv('ICP_PLATFORM_AUTH_TOKEN_SALT') ?: '',
        'tokenExpire' => $envInt('ICP_PLATFORM_AUTH_TOKEN_EXPIRE', 7200),
        'rememberExpire' => $envInt('ICP_PLATFORM_AUTH_REMEMBER_EXPIRE', 1209600),
        'captchaExpire' => $envInt('ICP_PLATFORM_CAPTCHA_EXPIRE', 300),
    ],
];
