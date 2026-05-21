<?php

require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/vendor/yiisoft/yii2/requirements/YiiRequirementChecker.php';

$requirementsChecker = new YiiRequirementChecker();

$requirements = [
    [
        'name' => 'PHP version',
        'mandatory' => true,
        'condition' => PHP_VERSION_ID >= 80000,
        'by' => 'Yii2 application',
        'memo' => 'PHP 8.0 or higher is required.',
    ],
    [
        'name' => 'Reflection extension',
        'mandatory' => true,
        'condition' => extension_loaded('reflection'),
        'by' => 'Yii2 framework',
    ],
    [
        'name' => 'PCRE extension',
        'mandatory' => true,
        'condition' => extension_loaded('pcre'),
        'by' => 'Yii2 framework',
    ],
    [
        'name' => 'SPL extension',
        'mandatory' => true,
        'condition' => extension_loaded('SPL'),
        'by' => 'Yii2 framework',
    ],
    [
        'name' => 'Intl extension',
        'mandatory' => false,
        'condition' => extension_loaded('intl'),
        'by' => 'Yii2 internationalization support',
        'memo' => 'Required only when internationalization formatting features are used.',
    ],
    [
        'name' => 'OpenSSL extension',
        'mandatory' => false,
        'condition' => extension_loaded('openssl'),
        'by' => 'Composer and secure HTTP clients',
        'memo' => 'Recommended for secure package downloads and outbound HTTPS requests.',
    ],
];

$requirementsChecker->checkYii()->check($requirements)->render();
