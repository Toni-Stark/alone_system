<?php

namespace app\assets;

use yii\web\AssetBundle;

class LoginAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';

    public $css = [
        'css/auth/login.css',
    ];

    public $js = [
        'js/auth/login.js',
    ];
}
