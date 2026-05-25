<?php

use app\assets\IcpAsset;
use app\common\services\rbac\ModuleAdminContextResolver;

/** @var yii\web\View $this */
/** @var string $content */

$context = ModuleAdminContextResolver::resolve('icp') ?? [];
$pageConfig = $this->params['moduleAdmin'] ?? [];
$pageConfig = is_array($pageConfig) ? $pageConfig : [];
$brandConfig = $pageConfig['brand'] ?? [];
$brandConfig = is_array($brandConfig) ? $brandConfig : [];

$this->title = $this->title ?: Yii::$app->name;

$icpConfig = [
    'assetClass' => IcpAsset::class,
    'moduleName' => 'icp',
    'module_name' => 'icp',
    'label' => 'ICP',
    'navbarLabel' => $this->title,
    'bodyClass' => 'icp-admin',
    'defaultRoute' => ['/icp/default/index'],
    'footerText' => Yii::$app->name . ' ICP 管理后台',
    'brand' => [
        'label' => 'ICP 管理后台',
        'shortLabel' => 'ICP',
        'url' => ['/icp/default/index'],
        'title' => Yii::$app->name,
    ],
];

$moduleAdmin = array_replace($context, $icpConfig, $pageConfig);
$moduleAdmin['brand'] = array_replace(
    is_array($context['brand'] ?? null) ? $context['brand'] : [],
    $icpConfig['brand'],
    $brandConfig
);

$this->params['moduleAdmin'] = $moduleAdmin;

echo $this->renderFile(Yii::getAlias('@app/views/layouts/module-admin.php'), [
    'content' => $content,
]);
