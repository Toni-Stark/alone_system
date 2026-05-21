<?php

use yii\helpers\Html;

/** @var yii\web\View $this */

$this->title = 'ICP 占位';
$this->params['breadcrumbs'][] = $this->title;

$futureItems = [
    '备案查询',
    'IP 查询',
    '机构查询',
    '信安漏覆盖',
];
?>
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1><?= Html::encode($this->title) ?></h1>
            </div>
        </div>
    </div>
</section>

<section class="content">
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">ICP 业务入口</h3>
                    </div>
                    <div class="card-body">
                        <p class="lead mb-3">
                            当前版本只提供 ICP 应用占位首页，用于验证模块路由和统一 AdminLTE 布局。
                        </p>
                        <p class="text-muted mb-4">
                            备案查询、IP 查询、机构查询、信安漏覆盖等旧逻辑会在后续版本按业务边界逐步恢复。
                        </p>

                        <div class="row">
                            <?php foreach ($futureItems as $item): ?>
                                <div class="col-md-6 mb-3">
                                    <div class="border rounded p-3 h-100 bg-light">
                                        <div class="font-weight-bold"><?= Html::encode($item) ?></div>
                                        <div class="text-muted small">后续恢复，当前不提供查询、筛选或状态操作。</div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
