<?php

namespace app\assets;

use yii\web\AssetBundle;

class LocalJqueryAsset extends AssetBundle
{
    public $sourcePath = '@npm/jquery/dist';
    public $js = [
        'jquery.min.js',
    ];
}

class LocalBootstrapAsset extends AssetBundle
{
    public $sourcePath = '@npm/bootstrap/dist';
    public $css = [
        'css/bootstrap.min.css',
    ];
    public $js = [
        'js/bootstrap.bundle.min.js',
    ];
    public $depends = [
        LocalJqueryAsset::class,
    ];
}

class LocalFontAwesomeAsset extends AssetBundle
{
    public $sourcePath = '@npm/@fortawesome/fontawesome-free';
    public $css = [
        'css/all.min.css',
    ];
}

class AdminLteAsset extends AssetBundle
{
    public $sourcePath = '@npm/admin-lte/dist';
    public $css = [
        'css/adminlte.min.css',
    ];
    public $js = [
        'js/adminlte.min.js',
    ];
    public $depends = [
        LocalBootstrapAsset::class,
        LocalFontAwesomeAsset::class,
    ];
}
