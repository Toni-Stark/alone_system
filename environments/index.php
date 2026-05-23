<?php
/**
 * Environment manifest for the current Yii2 Basic application.
 *
 * Each environment points to a template directory under environments/.
 * The init script copies every file from that directory to the matching
 * project-relative path, then applies the permission rules below.
 */
return [
    'Development' => [
        'path' => 'dev',
        'setWritable' => [
            'runtime',
            'web/assets',
        ],
        'setExecutable' => [
            'yii',
        ],
    ],
    'Test' => [
        'path' => 'test',
        'setWritable' => [
            'runtime',
            'web/assets',
        ],
        'setExecutable' => [
            'yii',
        ],
    ],
];
