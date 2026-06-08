<?php

return [
    'systemName' => 'ICP Platform',
    'version' => 'v0.4',
    'static' => [
        'domain' => 'https://cms.static.jia10000.cn',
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
    'auth' => [
        'authCookieName' => 'icp_staff_auth',
        'captchaCookieName' => 'icp_captcha_id',
        'applicationCookieName' => 'icp_current_app',
        'authTokenSalt' => '',
        'captchaHashKey' => '',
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
