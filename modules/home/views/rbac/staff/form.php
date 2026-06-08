<?php

use app\common\models\rbac\Staff;
use yii\helpers\Html;
use yii\web\View;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var Staff $model */
/** @var array $roleIds */
/** @var array $departmentOptions */
/** @var array $applicationOptions */
/** @var array $roleOptions */
/** @var array $superiorOptions */
/** @var array $sexOptions */
/** @var callable $rbacRoute */

$this->title = $model->isNewRecord ? '新增员工' : '编辑员工';
$selectedAuthorizedApps = array_fill_keys(array_map('intval', $model->getAuthorizedAppIds()), true);
$selectedRoles = array_fill_keys(array_map('intval', $roleIds), true);
$formAction = $model->isNewRecord ? $rbacRoute('create') : $rbacRoute('update', ['id' => (int)$model->uid]);
$this->registerJsFile('@web/js/rbac/staff.js', ['depends' => [\app\assets\AppAsset::class]], 'rbac-staff');
?>
<div class="row admin-form-page rbac-staff-form-page">
    <div class="col-xl-8 col-lg-10">
        <div class="card rbac-staff-form-card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="card-title mb-0"><?= Html::encode($this->title) ?></h3>
                <div class="admin-card-actions">
                    <?= Html::a('返回', $rbacRoute('index'), ['class' => 'btn btn-outline-secondary btn-sm']) ?>
                </div>
            </div>
            <?php $form = ActiveForm::begin([
                'action' => $formAction,
                'options' => ['class' => 'rbac-staff-form'],
            ]); ?>
                <div class="card-body">
                    <div class="alert alert-info rbac-staff-form-tip">
                        新增员工必须设置密码；编辑员工时密码留空则保持不变。直属上级不能选择当前员工或其下级员工。
                    </div>

                    <?= $form->errorSummary($model) ?>
                    <div class="row">
                        <div class="col-md-6">
                            <?= $form->field($model, 'nickname')->textInput(['maxlength' => true, 'autofocus' => true]) ?>
                        </div>
                        <div class="col-md-6">
                            <?= $form->field($model, 'mobile')->textInput(['maxlength' => true]) ?>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <?= $form->field($model, 'login_name')->textInput(['maxlength' => true]) ?>
                        </div>
                        <div class="col-md-6">
                            <?= $form->field($model, 'email')->textInput(['maxlength' => true]) ?>
                        </div>
                    </div>
                    <?= $form->field($model, 'password')->passwordInput([
                        'maxlength' => true,
                        'value' => '',
                        'autocomplete' => 'new-password',
                        'placeholder' => $model->isNewRecord ? '请输入至少 6 位密码' : '留空则不修改密码',
                    ]) ?>
                    <div class="row">
                        <div class="col-md-4">
                            <?= $form->field($model, 'sex')->dropDownList($sexOptions) ?>
                        </div>
                        <div class="col-md-4">
                            <?= $form->field($model, 'dept_id')->dropDownList($departmentOptions, [
                                'id' => 'staff-dept-id',
                            ]) ?>
                        </div>
                        <div class="col-md-4">
                            <?= $form->field($model, 'superior_id')->dropDownList($superiorOptions) ?>
                        </div>
                    </div>

                    <div class="form-group field-staff-app_ids<?= $model->hasErrors('app_ids') ? ' has-error' : '' ?>">
                        <label class="control-label">授权应用</label>
                        <div class="admin-form-check-list rbac-staff-check-list border rounded p-2">
                            <?php foreach ($applicationOptions as $appId => $label): ?>
                                <?php $appId = (int)$appId; ?>
                                <label class="d-block mb-1">
                                    <?= Html::checkbox($model->formName() . '[app_ids][]', isset($selectedAuthorizedApps[$appId]), [
                                        'value' => $appId,
                                    ]) ?>
                                    <span><?= Html::encode((string)$label) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <div class="help-block">
                            授权应用用于控制员工可登录和切换的应用；不会自动绑定岗位。
                            <?= Html::error($model, 'app_ids', ['tag' => 'span']) ?>
                        </div>
                    </div>

                    <div class="form-group field-staff-role_id">
                        <label class="control-label">当前应用岗位</label>
                        <div id="staff-role-list" class="admin-form-check-list rbac-staff-check-list border rounded p-2">
                            <?php if (!$roleOptions): ?>
                                <div class="text-muted">暂无可绑定岗位。</div>
                            <?php endif; ?>
                            <?php foreach ($roleOptions as $role): ?>
                                <?php $roleId = (int)$role['id']; ?>
                                <label class="d-block mb-1" data-role-dept-id="<?= Html::encode((string)(int)$role['dept_id']) ?>">
                                    <?= Html::checkbox('role_id[]', isset($selectedRoles[$roleId]), [
                                        'value' => $roleId,
                                    ]) ?>
                                    <span><?= Html::encode((string)$role['label']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <div class="help-block">仅绑定当前 RBAC 管理应用上下文内的岗位，并继续按所属部门过滤。</div>
                    </div>

                    <div class="form-group">
                        <label class="control-label">当前状态</label>
                        <div><?= $this->render('../_status', ['status' => (int)$model->status]) ?></div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center rbac-staff-form-actions">
                    <?= Html::submitButton('保存', ['class' => 'btn btn-primary']) ?>
                    <?= Html::a('返回', $rbacRoute('index'), ['class' => 'btn btn-link ml-2']) ?>
                </div>
            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>
<?php
$this->registerJs('window.rbacStaffForm && window.rbacStaffForm.init();', View::POS_READY, 'rbac-staff-init');
?>
