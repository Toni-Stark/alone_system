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

<div class="row rbac-list-page rbac-staff-page">
    <div class="col-lg-12">
        <div class="card rbac-list-card rbac-staff-card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="card-title mb-0">员工列表</h3>
                <div class="admin-card-actions">
                    <a class="btn btn-primary btn-sm" href="<?= Html::encode($rbacUrl('create')) ?>">
                        <i class="fas fa-plus mr-1"></i>新增员工
                    </a>
                </div>
            </div>
            <div class="card-body">
                <?= Html::beginForm($rbacRoute('index'), 'get', ['class' => 'admin-filter-toolbar']) ?>
                    <div class="form-group">
                        <label class="sr-only" for="staff-filter-keyword">昵称 / 手机号</label>
                        <?= Html::textInput('keyword', (string)$filters['keyword'], [
                            'class' => 'form-control',
                            'id' => 'staff-filter-keyword',
                            'placeholder' => '昵称 / 手机号',
                        ]) ?>
                    </div>
                    <div class="form-group">
                        <label class="sr-only" for="staff-filter-dept">部门</label>
                        <?= Html::dropDownList('dept_id', (int)$filters['dept_id'], $departmentOptions, [
                            'class' => 'form-control',
                            'id' => 'staff-filter-dept',
                        ]) ?>
                    </div>
                    <div class="form-group">
                        <label class="sr-only" for="staff-filter-status">状态</label>
                        <?= Html::dropDownList('status', (string)$filters['status'], $statusOptions, [
                            'class' => 'form-control',
                            'id' => 'staff-filter-status',
                        ]) ?>
                    </div>
                    <div class="form-group">
                        <?= Html::submitButton('<i class="fas fa-search mr-1"></i>筛选', ['class' => 'btn btn-secondary']) ?>
                        <?= Html::a('<i class="fas fa-undo mr-1"></i>重置', $rbacRoute('index'), ['class' => 'btn btn-link']) ?>
                    </div>
                <?= Html::endForm() ?>

                <div class="table-responsive admin-table-container rbac-table-container">
                    <table class="table table-bordered table-hover table-sm mb-0 rbac-admin-table rbac-staff-table">
                        <thead>
                        <tr>
                            <th style="width: 70px;">ID</th>
                            <th>昵称</th>
                            <th>手机号</th>
                            <th>登录名</th>
                            <th>部门</th>
                            <th>岗位</th>
                            <th>直属上级</th>
                            <th style="width: 100px;">微信绑定</th>
                            <th style="width: 90px;">状态</th>
                            <th style="width: 170px;">操作</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (!$staffList): ?>
                            <tr>
                                <td colspan="10" class="admin-empty-state">暂无员工。</td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($staffList as $staff): ?>
                            <?php
                            $staffId = (int)$staff->uid;
                            $isActive = (int)$staff->status === RbacDefaults::STATUS_ACTIVE;
                            $roles = $roleNames[$staffId] ?? [];
                            ?>
                            <tr>
                                <td class="admin-nowrap-cell"><?= Html::encode((string)$staffId) ?></td>
                                <td class="admin-long-text-cell"><?= Html::encode((string)$staff->nickname) ?></td>
                                <td class="admin-nowrap-cell"><?= Html::encode((string)$staff->mobile) ?></td>
                                <td class="admin-long-text-cell"><?= Html::encode((string)$staff->login_name) ?></td>
                                <td class="admin-long-text-cell"><?= Html::encode($staff->department ? (string)$staff->department->name : '-') ?></td>
                                <td class="admin-long-text-cell"><?= Html::encode($roles ? implode('，', $roles) : '-') ?></td>
                                <td class="admin-long-text-cell"><?= Html::encode($staff->superior ? (string)$staff->superior->nickname : '-') ?></td>
                                <td class="admin-nowrap-cell">
                                    <span class="badge admin-status-badge <?= !empty($wechatBindMap[$staffId]) ? 'badge-success is-active' : 'badge-secondary is-muted' ?>">
                                        <?= Html::encode(!empty($wechatBindMap[$staffId]) ? '已绑定' : '未绑定') ?>
                                    </span>
                                </td>
                                <td class="admin-nowrap-cell"><?= $this->render('../_status', ['status' => (int)$staff->status]) ?></td>
                                <td>
                                    <div class="d-flex flex-wrap align-items-center rbac-table-actions">
                                        <a class="btn btn-outline-secondary btn-sm mr-1 mb-1" href="<?= Html::encode($rbacUrl('update', ['id' => $staffId])) ?>">
                                            编辑
                                        </a>
                                        <?= Html::beginForm($rbacRoute('status', ['id' => $staffId]), 'post', ['class' => 'd-inline-block mb-1 rbac-status-form']) ?>
                                            <?= Html::hiddenInput('status', $isActive ? RbacDefaults::STATUS_INACTIVE : RbacDefaults::STATUS_ACTIVE) ?>
                                            <button type="submit" class="btn btn-sm <?= $isActive ? 'btn-outline-warning' : 'btn-outline-success' ?>" data-staff-status-submit="1">
                                                <?= Html::encode($isActive ? '禁用' : '启用') ?>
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
$this->registerJsFile('@web/js/rbac/staff.js', ['depends' => [\app\assets\AppAsset::class]], 'rbac-staff');
?>
