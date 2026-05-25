<?php

use app\assets\IcpAsset;

/** @var yii\web\View $this */
/** @var string $content */

$this->title = $this->title ?: Yii::$app->name;

$this->params['moduleAdmin'] = array_replace([
    'assetClass' => IcpAsset::class,
    'moduleName' => 'icp',
    'label' => 'ICP',
    'navbarLabel' => $this->title,
    'bodyClass' => 'icp-admin',
    'menuConfig' => '@app/modules/icp/config/menu.php',
    'defaultRoute' => ['/icp/default/index'],
    'footerText' => Yii::$app->name . ' ICP 管理后台',
    'brand' => [
        'label' => 'ICP 管理后台',
        'url' => ['/icp/default/index'],
        'title' => Yii::$app->name,
    ],
], is_array($this->params['moduleAdmin'] ?? null) ? $this->params['moduleAdmin'] : []);

echo $this->renderFile(Yii::getAlias('@app/views/layouts/module-admin.php'), [
    'content' => $content,
]);
