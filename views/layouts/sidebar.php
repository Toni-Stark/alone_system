<?php

use app\modules\icp\components\MenuHelper;
use yii\helpers\Html;
use yii\helpers\Url;

$menu = MenuHelper::resolve(require Yii::getAlias('@app/modules/icp/config/menu.php'));
$renderItems = function (array $items) use (&$renderItems) {
    foreach ($items as $item) {
        $hasChildren = !empty($item['items']);
        $itemClass = 'nav-item' . ($hasChildren ? ' has-treeview' : '') . (!empty($item['open']) ? ' menu-open' : '');
        $linkClass = 'nav-link' . (!empty($item['active']) ? ' active' : '') . (!empty($item['placeholder']) ? ' disabled' : '');
        ?>
        <li class="<?= Html::encode($itemClass) ?>">
            <a href="<?= Html::encode($item['url']) ?>" class="<?= Html::encode($linkClass) ?>">
                <i class="nav-icon <?= Html::encode($item['icon'] ?? 'far fa-circle') ?>"></i>
                <p>
                    <?= Html::encode($item['label'] ?? '') ?>
                    <?php if ($hasChildren): ?>
                        <i class="right fas fa-angle-left"></i>
                    <?php endif; ?>
                </p>
            </a>
            <?php if ($hasChildren): ?>
                <ul class="nav nav-treeview">
                    <?php $renderItems($item['items']); ?>
                </ul>
            <?php endif; ?>
        </li>
        <?php
    }
};
?>
<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <a href="<?= Url::to(['/']) ?>" class="brand-link">
        <span class="brand-text font-weight-light"><?= Html::encode(Yii::$app->name) ?></span>
    </a>
    <div class="sidebar">
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu">
                <?php $renderItems($menu['items']); ?>
            </ul>
        </nav>
    </div>
</aside>
