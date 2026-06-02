<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */

$this->title = Yii::$app->name;

$cards = [
    [
        'title' => 'ICP',
        'href' => Url::to(['/icp']),
        'summary' => '工信数据核查系统',
        'module' => 'icp',
        'status' => '已接入',
        'icon' => 'fas fa-archive',
    ],
    [
        'title' => 'ISP',
        'href' => Url::to(['/isp']),
        'summary' => '接入商信息核查系统',
        'module' => 'isp',
        'status' => '已接入',
        'icon' => 'fas fa-file-alt',
    ],
];
?>
<div class="row">
    <div class="col-lg-10">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">应用入口</h3>
            </div>
            <div class="card-body">
                <div class="application-entry-grid" aria-label="后台业务入口">
                    <?php foreach ($cards as $card): ?>
                        <a class="application-entry-card" href="<?= Html::encode($card['href']) ?>">
                            <span class="application-entry-card__main">
                                <span class="application-entry-icon" aria-hidden="true">
                                    <i class="<?= Html::encode($card['icon']) ?>"></i>
                                </span>
                                <span class="application-entry-copy">
                                    <span class="application-entry-title"><?= Html::encode($card['title']) ?></span>
                                    <span class="application-entry-summary"><?= Html::encode($card['summary']) ?></span>
                                </span>
                            </span>
                            <span class="application-entry-meta">
                                <span class="application-entry-module"><?= Html::encode($card['module']) ?></span>
                                <span class="application-entry-status"><?= Html::encode($card['status']) ?></span>
                            </span>
                            <span class="application-entry-action">进入应用</span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>
