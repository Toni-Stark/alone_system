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

<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="card-title mb-0">菜单权限列表</h3>
                <a class="btn btn-primary btn-sm ml-auto" href="<?= Html::encode($rbacUrl('create')) ?>">
                    新增权限
                </a>
            </div>
            <div class="card-body">
                <?= Html::beginForm($rbacRoute('index'), 'get', ['class' => 'form-inline mb-3']) ?>
                    <?= Html::dropDownList('level1_name', (string)$filters['level1_name'], $level1Options, [
                        'class' => 'form-control mr-2 mb-2',
                    ]) ?>
                    <?= Html::dropDownList('level2_name', (string)$filters['level2_name'], $level2Options, [
                        'class' => 'form-control mr-2 mb-2',
                    ]) ?>
                    <?= Html::textInput('title', (string)$filters['title'], [
                        'class' => 'form-control mr-2 mb-2',
                        'placeholder' => '权限标题',
                    ]) ?>
                    <?= Html::submitButton('筛选', ['class' => 'btn btn-secondary mb-2']) ?>
                    <?= Html::a('重置', $rbacRoute('index'), ['class' => 'btn btn-link mb-2']) ?>
                <?= Html::endForm() ?>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover mb-0">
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
                                <td colspan="10" class="text-center text-muted">暂无权限。</td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($actions as $action): ?>
                            <?php
                            $actionId = (int)$action->id;
                            $isActive = (int)$action->status === Action::STATUS_ACTIVE;
                            ?>
                            <tr>
                                <td><?= Html::encode((string)$actionId) ?></td>
                                <td><?= Html::encode((string)$action->level1_name) ?></td>
                                <td><?= Html::encode((string)$action->level2_name) ?></td>
                                <td><?= Html::encode((string)$action->title) ?></td>
                                <td>
                                    <?php foreach ($action->getUrlItems() as $url): ?>
                                        <div><code><?= Html::encode($url) ?></code></div>
                                    <?php endforeach; ?>
                                </td>
                                <td><?= Html::encode((string)(int)$action->level1_weight) ?></td>
                                <td><?= Html::encode((string)(int)$action->level2_weight) ?></td>
                                <td><?= Html::encode((string)(int)$action->weight) ?></td>
                                <td><?= $this->render('../_status', ['status' => (int)$action->status]) ?></td>
                                <td>
                                    <a class="btn btn-outline-secondary btn-sm" href="<?= Html::encode($rbacUrl('update', ['id' => $actionId])) ?>">
                                        编辑
                                    </a>
                                    <a class="btn btn-outline-info btn-sm" href="<?= Html::encode($rbacUrl('copy', ['id' => $actionId])) ?>">
                                        复制
                                    </a>
                                    <?= Html::beginForm($rbacRoute('status', ['id' => $actionId]), 'post', ['class' => 'd-inline']) ?>
                                        <?= Html::hiddenInput('status', $isActive ? Action::STATUS_INACTIVE : Action::STATUS_ACTIVE) ?>
                                        <button type="submit" class="btn btn-sm <?= $isActive ? 'btn-outline-warning' : 'btn-outline-success' ?>" data-action-status-submit="1">
                                            <?= Html::encode($isActive ? '停用' : '恢复') ?>
                                        </button>
                                    <?= Html::endForm() ?>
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
