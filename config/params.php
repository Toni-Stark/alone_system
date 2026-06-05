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

$boolValue = static function ($value): bool {
    if (is_bool($value)) {
        return $value;
    }

    if (is_int($value)) {
        return $value === 1;
    }

    if (is_string($value)) {
        return in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true);
    }

    return false;
};

$envJsonArray = static function (string $name): array {
    $value = getenv($name);
    if ($value === false || trim((string)$value) === '') {
        return [];
    }

    $decoded = json_decode((string)$value, true);

    return is_array($decoded) ? $decoded : [];
};

$normalizeInfosecApiClient = static function (array $client) use ($boolValue): array {
    return [
        'merchant_id' => max(0, (int)($client['merchant_id'] ?? 0)),
        'secret' => (string)($client['secret'] ?? ''),
        'status' => (int)($client['status'] ?? 0),
        'allow_fixture_state_fields' => $boolValue($client['allow_fixture_state_fields'] ?? false),
    ];
};

$infosecApiClientAppKey = (string)(getenv('ICP_PLATFORM_INFOSEC_API_CLIENT_APP_KEY') ?: '');
$infosecApiClients = [];
if ($infosecApiClientAppKey !== '') {
    $infosecApiClients[$infosecApiClientAppKey] = $normalizeInfosecApiClient([
        'merchant_id' => $envInt('ICP_PLATFORM_INFOSEC_API_CLIENT_MERCHANT_ID', 0),
        'secret' => getenv('ICP_PLATFORM_INFOSEC_API_CLIENT_SECRET') ?: '',
        'status' => $envInt('ICP_PLATFORM_INFOSEC_API_CLIENT_STATUS', 0),
        'allow_fixture_state_fields' => $envBool('ICP_PLATFORM_INFOSEC_API_CLIENT_ALLOW_FIXTURE_STATE_FIELDS', false),
    ]);
}

foreach ($envJsonArray('ICP_PLATFORM_INFOSEC_API_CLIENTS_JSON') as $clientKey => $clientConfig) {
    if (!is_array($clientConfig)) {
        continue;
    }

    $clientAppKey = is_int($clientKey)
        ? (string)($clientConfig['app_key'] ?? '')
        : (string)($clientConfig['app_key'] ?? $clientKey);
    $clientAppKey = trim($clientAppKey);
    if ($clientAppKey === '') {
        continue;
    }

    $infosecApiClients[$clientAppKey] = $normalizeInfosecApiClient($clientConfig);
}

$infosecApiReceiveBatchLimit = max(1, $envInt('ICP_PLATFORM_INFOSEC_API_RECEIVE_BATCH_LIMIT', 100));
$infosecApiSignatureWindow = max(1, $envInt('ICP_PLATFORM_INFOSEC_API_SIGNATURE_WINDOW', 300));
$infosecApiNonceTtl = max(1, $envInt('ICP_PLATFORM_INFOSEC_API_NONCE_TTL', 300));
$infosecDnsPluginAppKey = trim((string)(getenv('ICP_PLATFORM_INFOSEC_DNS_PLUGIN_APP_KEY') ?: 'infosec-dns-plugin'));
$infosecDnsPluginSecret = (string)(getenv('ICP_PLATFORM_INFOSEC_DNS_PLUGIN_SECRET') ?: (getenv('ICP_PLATFORM_INFOSEC_API_CLIENT_SECRET') ?: ''));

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
    'infosecApi' => [
        'signatureWindow' => $infosecApiSignatureWindow,
        'nonceTtl' => $infosecApiNonceTtl,
        'receiveBatchLimit' => $infosecApiReceiveBatchLimit,
        'clients' => $infosecApiClients,
    ],
    'infosecDns' => [
        'resultSyncDefaultLimit' => max(1, $envInt('ICP_PLATFORM_INFOSEC_DNS_RESULT_SYNC_DEFAULT_LIMIT', 20)),
        'resultSyncMaxLimit' => max(1, $envInt('ICP_PLATFORM_INFOSEC_DNS_RESULT_SYNC_MAX_LIMIT', 100)),
        'legacySyncDefaultLimit' => max(1, $envInt('ICP_PLATFORM_INFOSEC_DNS_LEGACY_SYNC_DEFAULT_LIMIT', 100)),
        'legacySyncMaxLimit' => max(1, $envInt('ICP_PLATFORM_INFOSEC_DNS_LEGACY_SYNC_MAX_LIMIT', 100)),
        'backendDefaultDateRangeDays' => max(1, $envInt('ICP_PLATFORM_INFOSEC_DNS_BACKEND_DEFAULT_DATE_RANGE_DAYS', 7)),
        'exportLimit' => max(1, $envInt('ICP_PLATFORM_INFOSEC_DNS_EXPORT_LIMIT', 5000)),
    ],
    'infosecDnsPlugin' => [
        'signatureWindow' => max(1, $envInt('ICP_PLATFORM_INFOSEC_DNS_PLUGIN_SIGNATURE_WINDOW', $infosecApiSignatureWindow)),
        'nonceTtl' => max(1, $envInt('ICP_PLATFORM_INFOSEC_DNS_PLUGIN_NONCE_TTL', $infosecApiNonceTtl)),
        'submitNonceTtl' => max(1, $envInt('ICP_PLATFORM_INFOSEC_DNS_PLUGIN_SUBMIT_NONCE_TTL', $infosecApiNonceTtl)),
        'defaultDataType' => max(1, $envInt('ICP_PLATFORM_INFOSEC_DNS_PLUGIN_DATA_TYPE', 40)),
        'appKey' => $infosecDnsPluginAppKey,
        'secret' => $infosecDnsPluginSecret,
        'openUrlBase' => rtrim((string)(getenv('ICP_PLATFORM_INFOSEC_DNS_PLUGIN_OPEN_URL_BASE') ?: ''), '/'),
        'clients' => $envJsonArray('ICP_PLATFORM_INFOSEC_DNS_PLUGIN_CLIENTS_JSON'),
    ],
    'infosecDnsFixture' => [
        'baseUrl' => rtrim((string)(getenv('ICP_PLATFORM_INFOSEC_DNS_FIXTURE_BASE_URL') ?: 'http://192.168.10.35:8080'), '/'),
        'receivePath' => (string)(getenv('ICP_PLATFORM_INFOSEC_DNS_FIXTURE_RECEIVE_PATH') ?: '/api/infosec/received'),
        'timeout' => max(1, $envInt('ICP_PLATFORM_INFOSEC_DNS_FIXTURE_TIMEOUT', 5)),
        'batchLimit' => max(1, $envInt('ICP_PLATFORM_INFOSEC_DNS_FIXTURE_BATCH_LIMIT', $infosecApiReceiveBatchLimit)),
        'clients' => $envJsonArray('ICP_PLATFORM_INFOSEC_DNS_FIXTURE_CLIENTS_JSON'),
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
            'api/infosec/received',
            'api/icp/infosec/received',
            'api/infosec/result',
            'api/icp/infosec/result',
            'api/icp/violation/info-sec-dns-sync',
            'icp/infosec-dns/plugin-task',
            'icp/infosec-dns/plugin-result',
        ],
    ],
];
