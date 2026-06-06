<?php

return [
    'systemName' => 'ICP Platform Local',
    'version' => 'v0.4-local',
    'static' => [
        'domain' => 'http://localhost',
    ],
    'visibleApps' => [
        'icp',
        'isp',
    ],
    'defaultMerchantId' => 'local-merchant',
    'wccOpenApi' => [
        'baseUrl' => '',
        'appId' => '',
        'appKey' => '',
        'timeout' => 5,
    ],
    'infosecApi' => [
        'receiveBatchLimit' => 100,
    ],
    'infosecDns' => [
        'resultSyncDefaultLimit' => 20,
        'resultSyncMaxLimit' => 100,
        'legacySyncDefaultLimit' => 100,
        'legacySyncMaxLimit' => 100,
        'backendDefaultDateRangeDays' => 7,
        'exportLimit' => 5000,
    ],
    'infosecDnsFixture' => [
        'baseUrl' => 'http://127.0.0.1:8080',
        'receivePath' => '/api/infosec/received',
        'timeout' => 5,
        'batchLimit' => 100,
        'clients' => [
            [
                'merchant_id' => 1001,
                'app_key' => '',
                'secret' => '',
            ],
        ],
    ],
    'qiniuUpload' => [
        'defaultMerchantId' => 0,
        'violationMerchantId' => 99,
        'expires' => 3600,
        'configs' => [
            0 => [
                'ak' => '',
                'sk' => '',
                'bucket' => [
                    'default' => '',
                ],
            ],
            99 => [
                'ak' => '',
                'sk' => '',
                'bucket' => [
                    'default' => '',
                    'not-record' => '',
                ],
            ],
        ],
    ],
];
