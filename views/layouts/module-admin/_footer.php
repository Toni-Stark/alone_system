<?php

use yii\helpers\Html;

/** @var yii\web\View $this */

$moduleAdmin = $this->params['moduleAdmin'] ?? [];
$contextConfig = $this->params['moduleAdminContext']
    ?? $this->params['rbacModuleContext']
    ?? $this->params['rbacContext']
    ?? [];
$moduleAdmin = is_array($moduleAdmin) ? $moduleAdmin : [];
$contextConfig = is_array($contextConfig) ? $contextConfig : [];

$moduleName = $moduleAdmin['moduleName']
    ?? $moduleAdmin['module_name']
    ?? $contextConfig['moduleName']
    ?? $contextConfig['module_name']
    ?? (Yii::$app->request->get('module_name') ?: null);
$configuredContexts = Yii::$app->params['rbacModuleContexts'] ?? [];
if (is_string($moduleName) && isset($configuredContexts[$moduleName]) && is_array($configuredContexts[$moduleName])) {
    $moduleAdmin = array_replace($configuredContexts[$moduleName], $contextConfig, $moduleAdmin);
} else {
    $moduleAdmin = array_replace($contextConfig, $moduleAdmin);
}

$brand = $moduleAdmin['brand'] ?? [];
$brand = is_array($brand) ? $brand : ['label' => (string)$brand];
$footerText = $moduleAdmin['footerText']
    ?? $brand['footer']
    ?? $brand['label']
    ?? Yii::$app->name;
$footerRight = $moduleAdmin['footerRight'] ?? 'AdminLTE 3.2';
?>
<footer class="main-footer module-admin-footer">
    <strong><?= Html::encode($footerText) ?></strong>
    <span class="float-right d-none d-sm-inline"><?= Html::encode($footerRight) ?></span>
</footer>
