<?php

namespace app\assets;

use yii\web\AssetBundle;

class IcpAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';

    public $css = [
        'css/icp/admin.css',
    ];

    public $depends = [
        ModuleAdminAsset::class,
    ];
}
