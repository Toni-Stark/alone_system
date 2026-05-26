<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var array|null $moduleAdmin */

$moduleAdmin = $moduleAdmin ?? ($this->params['moduleAdmin'] ?? []);
$moduleAdmin = is_array($moduleAdmin) ? $moduleAdmin : [];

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
