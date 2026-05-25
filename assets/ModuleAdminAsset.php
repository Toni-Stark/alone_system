<?php

namespace app\assets;

use yii\web\AssetBundle;

class ModuleAdminAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';

    public $css = [
        'css/module-admin.css',
    ];

    public $depends = [
        AdminLteAsset::class,
    ];
}
