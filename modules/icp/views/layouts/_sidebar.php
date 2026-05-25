<?php

use app\modules\icp\components\MenuHelper;
use app\common\services\rbac\ModuleMenuResolver;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */

$menu = MenuHelper::resolve(ModuleMenuResolver::load('icp'), null, null, 'icp');
$renderItems = function (array $items) use (&$renderItems) {
    foreach ($items as $item) {
        $hasChildren = !empty($item['items']);
        $isPlaceholder = !empty($item['placeholder']);
        $itemClass = 'nav-item' . ($hasChildren ? ' has-treeview' : '') . (!empty($item['open']) ? ' menu-open' : '');
        $linkClass = 'nav-link' . (!empty($item['active']) ? ' active' : '') . ($isPlaceholder ? ' disabled' : '');
        $label = $item['label'] ?? '';
        $title = $item['title'] ?? ($isPlaceholder ? $label . '（暂未接入）' : $label);
        ?>
        <li class="<?= Html::encode($itemClass) ?>">
            <a href="<?= Html::encode($item['url'] ?? '#') ?>" class="<?= Html::encode($linkClass) ?>" title="<?= Html::encode($title) ?>">
                <i class="nav-icon <?= Html::encode($item['icon'] ?? 'far fa-circle') ?>"></i>
                <p>
                    <?= Html::encode($label) ?>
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
    <a href="<?= Html::encode(Url::to(['/icp/default/index'])) ?>" class="brand-link" title="<?= Html::encode(Yii::$app->name) ?>">
        <span class="brand-text font-weight-light">ICP 管理后台</span>
    </a>
    <div class="sidebar">
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu">
                <?php $renderItems($menu['items']); ?>
            </ul>
        </nav>
    </div>
</aside>
