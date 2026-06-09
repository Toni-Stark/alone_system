<?php

use app\common\models\rbac\Action;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var Action[] $actions */
/** @var array $filters */
/** @var array $level1Options */
/** @var array $level2Options */
/** @var callable $rbacRoute */
/** @var callable $rbacUrl */

$this->title = '权限管理';
$success = Yii::$app->session->getFlash('success');
$error = Yii::$app->session->getFlash('error');
?>
<?php if ($success): ?>
    <div class="alert alert-success"><?= Html::encode($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= Html::encode($error) ?></div>
<?php endif; ?>

<div class="row rbac-list-page rbac-action-page">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="card-title mb-0">菜单权限列表</h3>
                <div class="admin-card-actions">
                    <a class="btn btn-primary btn-sm" href="<?= Html::encode($rbacUrl('create')) ?>">
                        <i class="fas fa-plus mr-1"></i>新增权限
                    </a>
                </div>
            </div>
            <div class="card-body">
                <?= Html::beginForm($rbacRoute('index'), 'get', ['class' => 'admin-filter-toolbar']) ?>
                    <div class="form-group">
                        <label class="sr-only" for="action-filter-level1">一级菜单</label>
                        <?= Html::dropDownList('level1_name', (string)$filters['level1_name'], $level1Options, [
                            'class' => 'form-control',
                            'id' => 'action-filter-level1',
                        ]) ?>
                    </div>
                    <div class="form-group">
                        <label class="sr-only" for="action-filter-level2">二级菜单</label>
                        <?= Html::dropDownList('level2_name', (string)$filters['level2_name'], $level2Options, [
                            'class' => 'form-control',
                            'id' => 'action-filter-level2',
                        ]) ?>
                    </div>
                    <div class="form-group">
                        <label class="sr-only" for="action-filter-title">权限标题</label>
                        <?= Html::textInput('title', (string)$filters['title'], [
                            'class' => 'form-control',
                            'id' => 'action-filter-title',
                            'placeholder' => '权限标题',
                        ]) ?>
                    </div>
                    <div class="form-group">
                        <?= Html::submitButton('<i class="fas fa-search mr-1"></i>筛选', ['class' => 'btn btn-secondary']) ?>
                        <?= Html::a('<i class="fas fa-undo mr-1"></i>重置', $rbacRoute('index'), ['class' => 'btn btn-link']) ?>
                    </div>
                <?= Html::endForm() ?>

                <div class="table-responsive admin-table-container rbac-table-container">
                    <table class="table table-bordered table-hover table-sm mb-0 rbac-admin-table rbac-action-table">
                        <thead>
                        <tr>
                            <th style="width: 70px;">ID</th>
                            <th>一级菜单</th>
                            <th>二级菜单</th>
                            <th>权限标题</th>
                            <th>URL</th>
                            <th style="width: 90px;">一级权重</th>
                            <th style="width: 90px;">二级权重</th>
                            <th style="width: 80px;">权重</th>
                            <th style="width: 90px;">状态</th>
                            <th style="width: 210px;">操作</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (!$actions): ?>
                            <tr>
                                <td colspan="10" class="admin-empty-state">暂无权限。</td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($actions as $action): ?>
                            <?php
                            $actionId = (int)$action->id;
                            $isActive = (int)$action->status === Action::STATUS_ACTIVE;
                            ?>
                            <tr>
                                <td class="admin-nowrap-cell"><?= Html::encode((string)$actionId) ?></td>
                                <td class="admin-long-text-cell"><?= Html::encode((string)$action->level1_name) ?></td>
                                <td class="admin-long-text-cell"><?= Html::encode((string)$action->level2_name) ?></td>
                                <td class="admin-long-text-cell"><?= Html::encode((string)$action->title) ?></td>
                                <td class="admin-long-text-cell">
                                    <?php foreach ($action->getUrlItems() as $url): ?>
                                        <div><code><?= Html::encode($url) ?></code></div>
                                    <?php endforeach; ?>
                                </td>
                                <td class="admin-nowrap-cell"><?= Html::encode((string)(int)$action->level1_weight) ?></td>
                                <td class="admin-nowrap-cell"><?= Html::encode((string)(int)$action->level2_weight) ?></td>
                                <td class="admin-nowrap-cell"><?= Html::encode((string)(int)$action->weight) ?></td>
                                <td class="admin-nowrap-cell"><?= $this->render('../_status', ['status' => (int)$action->status]) ?></td>
                                <td>
                                    <div class="d-flex flex-wrap align-items-center">
                                        <a class="btn btn-outline-secondary btn-sm mr-1 mb-1" href="<?= Html::encode($rbacUrl('update', ['id' => $actionId])) ?>">
                                            编辑
                                        </a>
                                        <a class="btn btn-outline-info btn-sm mr-1 mb-1" href="<?= Html::encode($rbacUrl('copy', ['id' => $actionId])) ?>">
                                            复制
                                        </a>
                                        <?= Html::beginForm($rbacRoute('status', ['id' => $actionId]), 'post', ['class' => 'd-inline-block mb-1']) ?>
                                            <?= Html::hiddenInput('status', $isActive ? Action::STATUS_INACTIVE : Action::STATUS_ACTIVE) ?>
                                            <button type="submit" class="btn btn-sm <?= $isActive ? 'btn-outline-warning' : 'btn-outline-success' ?>" data-action-status-submit="1">
                                                <?= Html::encode($isActive ? '停用' : '恢复') ?>
                                            </button>
                                        <?= Html::endForm() ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php
$this->registerJsFile('@web/js/rbac/action.js', ['depends' => [\app\assets\AppAsset::class]], 'rbac-action');
?>
