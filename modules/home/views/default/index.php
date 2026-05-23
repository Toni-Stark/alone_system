<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */

$this->title = Yii::$app->name;

$cards = [
    [
        'title' => 'ICP',
        'href' => Url::to(['/icp']),
        'summary' => 'ICP 模块占位入口已就绪，后续逐步恢复备案查询、IP 查询和机构查询能力。',
        'icon' => 'fas fa-archive',
    ],
    [
        'title' => '备案',
        'href' => Url::to(['/beian']),
        'summary' => '备案模块占位入口已就绪，后续逐步恢复主体、网站、地区和导入任务管理。',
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
                <p class="lead mb-3">
                    当前版本完成基础路由、统一布局和模块占位入口，不包含登录、权限拦截或真实业务操作。
                </p>
                <p class="text-muted mb-4">
                    请从左侧导航或下方入口进入已开放的占位模块。
                </p>

                <div class="row">
                    <?php foreach ($cards as $card): ?>
                        <div class="col-md-6 mb-3">
                            <a class="d-block border rounded p-3 h-100 bg-light text-reset" href="<?= Html::encode($card['href']) ?>">
                                <div class="d-flex align-items-center mb-2">
                                    <i class="<?= Html::encode($card['icon']) ?> mr-2 text-primary"></i>
                                    <span class="font-weight-bold"><?= Html::encode($card['title']) ?></span>
                                </div>
                                <div class="text-muted small"><?= Html::encode($card['summary']) ?></div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>
