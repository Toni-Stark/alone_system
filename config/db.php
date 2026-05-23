<?php

return [
    'components' => [
        'db' => [
            'class' => 'yii\\db\\Connection',
            'dsn' => getenv('ICP_PLATFORM_DB_DSN') ?: '',
            'username' => getenv('ICP_PLATFORM_DB_USERNAME') ?: '',
            'password' => getenv('ICP_PLATFORM_DB_PASSWORD') ?: '',
            'charset' => getenv('ICP_PLATFORM_DB_CHARSET') ?: 'utf8mb4',
        ],
    ],
];
