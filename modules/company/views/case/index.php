<?php

use yii\helpers\Html;
use yii\widgets\LinkPager;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = '客户案例';

$filterKeyword = (string)Yii::$app->request->get('keyword', '');
$filterStatus  = (string)Yii::$app->request->get('status', '');

$statusOptions = ['' => '全部状态', '1' => '显示', '0' => '隐藏'];
$statusBadge   = [
    1 => ['text' => '显示', 'class' => 'badge-success'],
    0 => ['text' => '隐藏', 'class' => 'badge-secondary'],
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
                <h3 class="card-title mb-0">客户案例列表</h3>
                <?= Html::a('<i class="fas fa-plus mr-1"></i>新增案例', ['create'], ['class' => 'btn btn-primary btn-sm']) ?>
            </div>
            <div class="card-body">
                <?= Html::beginForm(['index'], 'get', ['class' => 'admin-filter-toolbar']) ?>
                    <div class="form-group">
                        <label class="sr-only" for="case-filter-keyword">关键词</label>
                        <?= Html::textInput('keyword', $filterKeyword, [
                            'class'       => 'form-control',
                            'id'          => 'case-filter-keyword',
                            'placeholder' => '案例标题',
                        ]) ?>
                    </div>
                    <div class="form-group">
                        <label class="sr-only" for="case-filter-status">状态</label>
                        <?= Html::dropDownList('status', $filterStatus, $statusOptions, [
                            'class' => 'form-control',
                            'id'    => 'case-filter-status',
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
                            <th>标题</th>
                            <th style="width:100px;">图片</th>
                            <th style="width:100px;">布局</th>
                            <th style="width:80px;">置顶</th>
                            <th style="width:70px;">排序</th>
                            <th style="width:80px;">状态</th>
                            <th style="width:120px;">操作</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($models)): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-3">暂无案例。</td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($models as $case): ?>
                            <?php $badge = $statusBadge[(int)$case->status] ?? ['text' => '未知', 'class' => 'badge-secondary']; ?>
                            <tr>
                                <td><?= Html::encode((string)$case->id) ?></td>
                                <td><?= Html::encode((string)$case->title) ?></td>
                                <td>
                                    <?php if ($case->image): ?>
                                        <img src="<?= Html::encode($case->image) ?>" style="height:40px;max-width:80px;object-fit:cover;" alt="">
                                    <?php endif; ?>
                                </td>
                                <td><?= Html::encode((string)$case->layout_type) ?></td>
                                <td><?= $case->is_top ? '<span class="badge badge-warning">置顶</span>' : '' ?></td>
                                <td><?= Html::encode((string)$case->sort) ?></td>
                                <td><span class="badge <?= Html::encode($badge['class']) ?>"><?= Html::encode($badge['text']) ?></span></td>
                                <td>
                                    <?= Html::a('编辑', ['update', 'id' => $case->id], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
                                    <?= Html::beginForm(['delete'], 'post', ['style' => 'display:inline']) ?>
                                        <?= Html::hiddenInput('id', $case->id) ?>
                                        <?= Html::submitButton('删除', [
                                            'class'   => 'btn btn-outline-danger btn-sm',
                                            'onclick' => 'return confirm("确认删除？")',
                                        ]) ?>
                                    <?= Html::endForm() ?>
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
