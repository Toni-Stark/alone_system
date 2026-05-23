<?php

namespace app\assets;

use common\services\GlobalUrlService;
use yii\web\AssetBundle;

class LocalJqueryAsset extends AssetBundle
{
    public $js = [
        'plugins/jquery/jquery-3.6.1.min.js',
    ];

    public function init()
    {
        parent::init();

        $this->baseUrl = GlobalUrlService::buildStaticBaseUrl('/');
    }
}

class LocalBootstrapAsset extends AssetBundle
{
    public $css = [
        'bootstrap/v4/css/bootstrap.min.css',
    ];
    public $js = [
        'bootstrap/v4/js/bootstrap.bundle.min.js',
    ];
    public $depends = [
        LocalJqueryAsset::class,
    ];

    public function init()
    {
        parent::init();

        $this->baseUrl = GlobalUrlService::buildStaticBaseUrl('/');
    }
}

class LocalFontAwesomeAsset extends AssetBundle
{
    public $css = [
        'font-awesome/v6.4.2/css/all.min.css',
    ];

    public function init()
    {
        parent::init();

        $this->baseUrl = GlobalUrlService::buildStaticBaseUrl('/');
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

        $this->baseUrl = GlobalUrlService::buildStaticBaseUrl('/AdminLTE/v3.2.0');
    }
}
