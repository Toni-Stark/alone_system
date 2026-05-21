<?php

use yii\helpers\Html;

/** @var yii\web\View $this */

$this->title = '备案占位';
$this->params['breadcrumbs'][] = $this->title;

$futureItems = [
    [
        'title' => '备案主体',
        'summary' => '后续恢复主体档案、主体资质、负责人信息等业务管理能力。',
    ],
    [
        'title' => '备案网站',
        'summary' => '后续恢复网站备案信息、域名归属、网站状态等查询与维护入口。',
    ],
    [
        'title' => '地区管理',
        'summary' => '后续恢复省市区地区字典、归属关系和备案地区维护能力。',
    ],
    [
        'title' => '导入任务',
        'summary' => '后续恢复备案数据导入、任务进度、结果核验和异常处理流程。',
    ],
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
            <div class="col-lg-9">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">备案业务入口</h3>
                    </div>
                    <div class="card-body">
                        <p class="lead mb-3">
                            当前版本只提供备案应用占位首页，用于验证模块路由、首页入口、侧边栏入口和统一 AdminLTE 布局。
                        </p>
                        <p class="text-muted mb-4">
                            备案主体、备案网站、地区管理、导入任务等真实业务会在后续版本按边界逐步恢复；当前不提供业务查询、编辑、导入或状态处理。
                        </p>

                        <div class="row">
                            <?php foreach ($futureItems as $item): ?>
                                <div class="col-md-6 mb-3">
                                    <div class="border rounded p-3 h-100 bg-light">
                                        <div class="font-weight-bold"><?= Html::encode($item['title']) ?></div>
                                        <div class="text-muted small"><?= Html::encode($item['summary']) ?></div>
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
