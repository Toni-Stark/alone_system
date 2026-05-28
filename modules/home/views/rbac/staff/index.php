<?php

use app\common\models\rbac\Staff;
use app\common\services\rbac\RbacDefaults;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var Staff[] $staffList */
/** @var array $filters */
/** @var array $departmentOptions */
/** @var array $statusOptions */
/** @var array $roleNames */
/** @var array $wechatBindMap */
/** @var callable $rbacRoute */
/** @var callable $rbacUrl */

$this->title = '员工管理';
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
                <h3 class="card-title mb-0">员工列表</h3>
                <a class="btn btn-primary btn-sm ml-auto" href="<?= Html::encode($rbacUrl('create')) ?>">
                    新增员工
                </a>
            </div>
            <div class="card-body">
                <?= Html::beginForm($rbacRoute('index'), 'get', ['class' => 'form-inline mb-3']) ?>
                    <?= Html::textInput('keyword', (string)$filters['keyword'], [
                        'class' => 'form-control mr-2 mb-2',
                        'placeholder' => '昵称 / 手机号',
                    ]) ?>
                    <?= Html::dropDownList('dept_id', (int)$filters['dept_id'], $departmentOptions, [
                        'class' => 'form-control mr-2 mb-2',
                    ]) ?>
                    <?= Html::dropDownList('status', (string)$filters['status'], $statusOptions, [
                        'class' => 'form-control mr-2 mb-2',
                    ]) ?>
                    <?= Html::submitButton('筛选', ['class' => 'btn btn-secondary mb-2']) ?>
                    <?= Html::a('重置', $rbacRoute('index'), ['class' => 'btn btn-link mb-2']) ?>
                <?= Html::endForm() ?>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover mb-0">
                        <thead>
                        <tr>
                            <th style="width: 70px;">ID</th>
                            <th>昵称</th>
                            <th>手机号</th>
                            <th>登录名</th>
                            <th>部门</th>
                            <th>角色</th>
                            <th>直属上级</th>
                            <th style="width: 100px;">微信绑定</th>
                            <th style="width: 90px;">状态</th>
                            <th style="width: 170px;">操作</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (!$staffList): ?>
                            <tr>
                                <td colspan="10" class="text-center text-muted">暂无员工。</td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($staffList as $staff): ?>
                            <?php
                            $staffId = (int)$staff->uid;
                            $isActive = (int)$staff->status === RbacDefaults::STATUS_ACTIVE;
                            $roles = $roleNames[$staffId] ?? [];
                            ?>
                            <tr>
                                <td><?= Html::encode((string)$staffId) ?></td>
                                <td><?= Html::encode((string)$staff->nickname) ?></td>
                                <td><?= Html::encode((string)$staff->mobile) ?></td>
                                <td><?= Html::encode((string)$staff->login_name) ?></td>
                                <td><?= Html::encode($staff->department ? (string)$staff->department->name : '-') ?></td>
                                <td><?= Html::encode($roles ? implode('，', $roles) : '-') ?></td>
                                <td><?= Html::encode($staff->superior ? (string)$staff->superior->nickname : '-') ?></td>
                                <td>
                                    <span class="badge <?= !empty($wechatBindMap[$staffId]) ? 'badge-success' : 'badge-secondary' ?>">
                                        <?= Html::encode(!empty($wechatBindMap[$staffId]) ? '已绑定' : '未绑定') ?>
                                    </span>
                                </td>
                                <td><?= $this->render('../_status', ['status' => (int)$staff->status]) ?></td>
                                <td>
                                    <a class="btn btn-outline-secondary btn-sm" href="<?= Html::encode($rbacUrl('update', ['id' => $staffId])) ?>">
                                        编辑
                                    </a>
                                    <?= Html::beginForm($rbacRoute('status', ['id' => $staffId]), 'post', ['class' => 'd-inline']) ?>
                                        <?= Html::hiddenInput('status', $isActive ? RbacDefaults::STATUS_INACTIVE : RbacDefaults::STATUS_ACTIVE) ?>
                                        <button type="submit" class="btn btn-sm <?= $isActive ? 'btn-outline-warning' : 'btn-outline-success' ?>" data-staff-status-submit="1">
                                            <?= Html::encode($isActive ? '禁用' : '启用') ?>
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
$this->registerJsFile('@web/js/rbac/staff.js', ['depends' => [\app\assets\AppAsset::class]], 'rbac-staff');
?>
