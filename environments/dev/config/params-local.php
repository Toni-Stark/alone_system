<?php

return [
    'systemName' => 'ICP Platform Local',
    'version' => 'v0.4-local',
    'static' => [
        'domain' => 'http://localhost',
        'basePath' => '/component',
    ],
    'visibleApps' => [
        'icp',
        'beian',
    ],
    'defaultMerchantId' => 'local-merchant',
];
