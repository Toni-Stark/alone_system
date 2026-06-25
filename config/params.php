<?php

return [
    'systemName' => 'Company',
    'version' => 'v0.4',
    'static' => [
        'domain' => 'https://cms.static.jia10000.cn',
    ],
    'visibleApps' => [
        'company',
    ],
    'applications' => [
        1 => [
            'module' => 'company',
            'label' => 'Company',
            'brand' => 'Company',
            'homeUrl' => '/company/inquiry/index',
            'description' => 'Company 管理后台',
        ],
    ],
    'defaultMerchantId' => 'default-merchant',
    'auth' => [
        'authCookieName' => 'icp_staff_auth',
        'captchaCookieName' => 'icp_captcha_id',
        'applicationCookieName' => 'icp_current_app',
        'captchaHashKey' => '',
        'cookieDomain' => '',
        'cookieHardcodedSalt' => '',
        'loginSaltLength' => 32,
        'tokenExpire' => 7200,
        'rememberExpire' => 1209600,
        'captchaExpire' => 300,
        'captchaLength' => 4,
        'captchaWidth' => 100,
        'captchaHeight' => 37,
        'captchaFontFile' => '',
        'wechatOpenLogin' => [
            'enabled' => false,
            'appId' => '',
            'appSecret' => '',
            'loginRedirectUri' => '',
            'bindRedirectUri' => '',
            'stateTtl' => 300,
            'httpTimeout' => 5,
        ],
    ],
];
