<?php

use yii\helpers\Html;
use yii\widgets\LinkPager;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = '工单管理';

$filterName     = (string)Yii::$app->request->get('name', '');
$filterStatus   = (string)Yii::$app->request->get('status', '');
$filterDateFrom = (string)Yii::$app->request->get('date_from', '');
$filterDateTo   = (string)Yii::$app->request->get('date_to', '');

$statusOptions = ['' => '全部状态', '0' => '待处理', '1' => '跟进中', '2' => '已成交', '3' => '已关闭'];

$statusBadge = [
    0 => ['text' => '待处理', 'class' => 'badge-warning'],
    1 => ['text' => '跟进中', 'class' => 'badge-info'],
    2 => ['text' => '已成交', 'class' => 'badge-success'],
    3 => ['text' => '已关闭', 'class' => 'badge-secondary'],
];

$models  = $dataProvider->getModels();
$success = Yii::$app->session->getFlash('success');
$error   = Yii::$app->session->getFlash('error');
?>
<?php if ($success): ?>
    <div class="alert alert-success"><?= Html::encode($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= Html::encode($error) ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="card-title mb-0">工单列表</h3>
            </div>
            <div class="card-body">
                <?= Html::beginForm(['index'], 'get', ['class' => 'admin-filter-toolbar']) ?>
                    <div class="form-group">
                        <label class="sr-only" for="inq-filter-name">关键词</label>
                        <?= Html::textInput('name', $filterName, [
                            'class'       => 'form-control',
                            'id'          => 'inq-filter-name',
                            'placeholder' => '姓名 / 关键词',
                        ]) ?>
                    </div>
                    <div class="form-group">
                        <label class="sr-only" for="inq-filter-status">状态</label>
                        <?= Html::dropDownList('status', $filterStatus, $statusOptions, [
                            'class' => 'form-control',
                            'id'    => 'inq-filter-status',
                        ]) ?>
                    </div>
                    <div class="form-group">
                        <label class="sr-only" for="inq-filter-date-from">开始日期</label>
                        <?= Html::input('date', 'date_from', $filterDateFrom, [
                            'class' => 'form-control',
                            'id'    => 'inq-filter-date-from',
                        ]) ?>
                    </div>
                    <div class="form-group">
                        <label class="sr-only" for="inq-filter-date-to">结束日期</label>
                        <?= Html::input('date', 'date_to', $filterDateTo, [
                            'class' => 'form-control',
                            'id'    => 'inq-filter-date-to',
                        ]) ?>
                    </div>
                    <div class="form-group">
                        <?= Html::submitButton('<i class="fas fa-search mr-1"></i>筛选', ['class' => 'btn btn-secondary']) ?>
                        <?= Html::a('<i class="fas fa-undo mr-1"></i>重置', ['index'], ['class' => 'btn btn-link']) ?>
                    </div>
                <?= Html::endForm() ?>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-sm mb-0">
                        <thead>
                        <tr>
                            <th style="width:70px;">ID</th>
                            <th>姓名</th>
                            <th>邮箱</th>
                            <th>WhatsApp</th>
                            <th>国家</th>
                            <th style="width:100px;">状态</th>
                            <th style="width:160px;">创建时间</th>
                            <th style="width:80px;">操作</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($models)): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-3">暂无工单。</td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($models as $inquiry): ?>
                            <?php
                            $sid   = (int)$inquiry->status;
                            $badge = $statusBadge[$sid] ?? ['text' => '未知', 'class' => 'badge-secondary'];
                            ?>
                            <tr>
                                <td><?= Html::encode((string)$inquiry->id) ?></td>
                                <td><?= Html::encode((string)$inquiry->name) ?></td>
                                <td><?= Html::encode((string)$inquiry->email) ?></td>
                                <td><?= Html::encode((string)($inquiry->whatsapp ?? '')) ?></td>
                                <td><?= Html::encode((string)($inquiry->country ?? '')) ?></td>
                                <td>
                                    <span class="badge <?= Html::encode($badge['class']) ?>">
                                        <?= Html::encode($badge['text']) ?>
                                    </span>
                                </td>
                                <td><?= Html::encode(date('Y-m-d H:i', (int)$inquiry->created_at)) ?></td>
                                <td>
                                    <?= Html::a('查看', ['view', 'id' => $inquiry->id], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    <?= LinkPager::widget(['pagination' => $dataProvider->pagination]) ?>
                </div>
            </div>
        </div>
    </div>
</div>
