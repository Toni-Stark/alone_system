<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var array $departmentOptions */
/** @var string $roleByDepartmentUrl */
/** @var string $actionsUrl */
/** @var string $saveUrl */

$this->title = '岗位授权';
?>
<div class="rbac-auth-layout rbac-auth-page">
    <div class="rbac-auth-sidebar">
        <div class="card rbac-auth-card">
            <div class="card-header">
                <h3 class="card-title mb-0">选择岗位</h3>
            </div>
            <div class="card-body">
                <div class="form-group">
                    <label for="auth-department-id">部门</label>
                    <?= Html::dropDownList('dept_id', '', $departmentOptions, [
                        'id' => 'auth-department-id',
                        'class' => 'form-control',
                        'data-role-url' => $roleByDepartmentUrl,
                    ]) ?>
                </div>
                <div class="form-group mb-0">
                    <label for="auth-role-id">岗位</label>
                    <?= Html::dropDownList('role_id', '', ['' => '请先选择部门'], [
                        'id' => 'auth-role-id',
                        'class' => 'form-control',
                        'data-actions-url' => $actionsUrl,
                    ]) ?>
                </div>
            </div>
        </div>

        <div class="card mb-0 rbac-auth-card">
            <div class="card-header">
                <h3 class="card-title mb-0">员工影响范围</h3>
            </div>
            <div class="card-body p-0">
                <div id="auth-staff-list" class="list-group list-group-flush">
                    <div class="list-group-item text-muted">请选择岗位。</div>
                </div>
            </div>
        </div>
    </div>

    <div class="rbac-auth-main">
        <div class="card mb-0 rbac-auth-card rbac-auth-permission-card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="card-title mb-0">权限授权</h3>
                <div class="admin-card-actions">
                    <button type="button" id="auth-save-button" class="btn btn-primary btn-sm rbac-auth-save-button" disabled>
                        保存授权
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div id="auth-message" class="alert d-none" role="alert"></div>
                <div id="auth-action-tree"
                     data-save-url="<?= Html::encode($saveUrl) ?>"
                     data-role-field="role_id"
                     data-actions-field="action_ids">
                    <div class="admin-empty-state mb-0">请选择部门和岗位后加载权限树。</div>
                </div>
                <div id="auth-checked-count" class="text-muted small mt-3" data-checked="0">
                    已选 0 个权限。
                </div>
            </div>
        </div>
    </div>
</div>
<?php
$this->registerJsFile('@web/js/rbac/auth.js', ['depends' => [\app\assets\AppAsset::class]], 'rbac-auth');
?>
