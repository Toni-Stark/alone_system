<?php

use yii\helpers\Html;

/** @var yii\web\View $this */

$this->title = '接入商信息核查系统';
$this->params['breadcrumbs'][] = $this->title;

$futureItems = [
    [
        'title' => 'ISP 主体信息',
        'summary' => '后续提供接入商主体档案、资质状态和联系人信息核查能力。',
    ],
    [
        'title' => 'ISP 接入资源',
        'summary' => '后续提供接入资源、服务范围和资源归属关系的核验入口。',
    ],
    [
        'title' => '核查任务',
        'summary' => '后续提供接入商信息核查任务、处理进度和结果确认流程。',
    ],
    [
        'title' => '数据校验',
        'summary' => '后续提供接入商数据导入校验、异常提示和修正记录能力。',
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
                        <h3 class="card-title">ISP 信息核查入口</h3>
                    </div>
                    <div class="card-body">
                        <p class="lead mb-3">
                            当前版本提供接入商信息核查系统占位首页，用于验证 ISP 模块路由、首页入口、侧边栏入口和统一 AdminLTE 布局。
                        </p>
                        <p class="text-muted mb-4">
                            接入商主体信息、接入资源、核查任务和数据校验等真实业务会在后续版本按边界逐步接入；当前不提供业务查询、编辑、导入或状态处理。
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
