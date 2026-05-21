<?php

use yii\helpers\Html;
use yii\helpers\Url;

$path = trim(Yii::$app->request->pathInfo, '/');
$items = [
    [
        'label' => '首页',
        'icon' => 'fas fa-th-large',
        'url' => Url::to(['/']),
        'active' => $path === '',
    ],
    [
        'label' => 'ICP 占位',
        'icon' => 'fas fa-archive',
        'url' => Url::to(['/icp']),
        'active' => $path === 'icp',
    ],
    [
        'label' => '备案占位',
        'icon' => 'fas fa-file-alt',
        'url' => Url::to(['/beian']),
        'active' => $path === 'beian',
    ],
];
?>
<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <a href="<?= Url::to(['/']) ?>" class="brand-link">
        <span class="brand-text font-weight-light"><?= Html::encode(Yii::$app->name) ?></span>
    </a>
    <div class="sidebar">
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu">
                <?php foreach ($items as $item): ?>
                    <li class="nav-item">
                        <a href="<?= Html::encode($item['url']) ?>" class="nav-link<?= $item['active'] ? ' active' : '' ?>">
                            <i class="nav-icon <?= Html::encode($item['icon']) ?>"></i>
                            <p><?= Html::encode($item['label']) ?></p>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
    </div>
</aside>
