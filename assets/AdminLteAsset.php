<?php

namespace app\assets;

use common\services\GlobalUrlService;
use yii\web\AssetBundle;

class LocalJqueryAsset extends AssetBundle
{
    public $js = [
        'jquery/jquery.min.js',
    ];

    public function init()
    {
        parent::init();

        $this->baseUrl = GlobalUrlService::buildStaticBaseUrl('/adminlte/' . AdminLteAsset::VERSION);
    }
}

class LocalBootstrapAsset extends AssetBundle
{
    public $css = [
        'bootstrap/css/bootstrap.min.css',
    ];
    public $js = [
        'bootstrap/js/bootstrap.bundle.min.js',
    ];
    public $depends = [
        LocalJqueryAsset::class,
    ];

    public function init()
    {
        parent::init();

        $this->baseUrl = GlobalUrlService::buildStaticBaseUrl('/adminlte/' . AdminLteAsset::VERSION);
    }
}

class LocalFontAwesomeAsset extends AssetBundle
{
    public $css = [
        'fontawesome-free/css/all.min.css',
    ];

    public function init()
    {
        parent::init();

        $this->baseUrl = GlobalUrlService::buildStaticBaseUrl('/adminlte/' . AdminLteAsset::VERSION);
    }
}

class AdminLteAsset extends AssetBundle
{
    public const VERSION = '3.2.0';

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

    public function init()
    {
        parent::init();

        $this->baseUrl = GlobalUrlService::buildStaticBaseUrl('/adminlte/' . self::VERSION);
    }
}
