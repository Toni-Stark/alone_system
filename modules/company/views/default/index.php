<?php

use yii\helpers\Html;

/** @var yii\web\View $this */

$this->title = 'Company';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Company</h3>
            </div>
            <div class="card-body">
                <p class="lead mb-2">
                    <?= Html::encode('Company 管理后台已就绪。') ?>
                </p>
                <p class="text-muted mb-0">
                    <?= Html::encode('当前页面仅作为登录后的默认入口，不展示任何业务数据、统计图或快捷操作。') ?>
                </p>
            </div>
        </div>
    </div>
</div>
