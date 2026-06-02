<?php

use app\common\models\rbac\Role;
use yii\helpers\Html;
use yii\web\View;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var Role $model */
/** @var array $departmentOptions */
/** @var array $parentOptions */
/** @var string $byDepartmentUrl */
/** @var callable $rbacRoute */

$this->title = $model->isNewRecord ? '新增角色' : '编辑角色';
$formAction = $model->isNewRecord ? $rbacRoute('create') : $rbacRoute('update', ['id' => (int)$model->id]);
$this->registerJsFile('@web/js/rbac/role.js', ['depends' => [\app\assets\AppAsset::class]], 'rbac-role');
?>
<div class="row admin-form-page">
    <div class="col-xl-7 col-lg-9">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="card-title mb-0"><?= Html::encode($this->title) ?></h3>
                <div class="admin-card-actions">
                    <?= Html::a('返回', $rbacRoute('index'), ['class' => 'btn btn-outline-secondary btn-sm']) ?>
                </div>
            </div>
            <?php $form = ActiveForm::begin(['action' => $formAction]); ?>
                <div class="card-body">
                    <div class="alert alert-info">
                        同部门同父级下角色名称不能重复；父级角色只能选择同部门有效角色，不能选择自身或自身子角色。
                    </div>

                    <?= $form->field($model, 'name')->textInput(['maxlength' => true, 'autofocus' => true]) ?>
                    <div class="row">
                        <div class="col-md-6">
                            <?= $form->field($model, 'dept_id')->dropDownList($departmentOptions, [
                                'id' => 'role-department-id',
                                'data-role-department' => '1',
                                'data-by-department-url' => $byDepartmentUrl,
                                'data-current-parent' => (string)(int)$model->pid,
                            ]) ?>
                        </div>
                        <div class="col-md-6">
                            <?= $form->field($model, 'pid')->dropDownList($parentOptions, [
                                'id' => 'role-parent-id',
                                'data-current-role' => $model->isNewRecord ? '0' : (string)(int)$model->id,
                            ]) ?>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="control-label">当前状态</label>
                        <div><?= $this->render('../_status', ['status' => (int)$model->status]) ?></div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center">
                    <?= Html::submitButton('保存', ['class' => 'btn btn-primary']) ?>
                    <?= Html::a('返回', $rbacRoute('index'), ['class' => 'btn btn-link ml-2']) ?>
                </div>
            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>
<?php
$this->registerJs('window.rbacRoleForm && window.rbacRoleForm.init();', View::POS_READY, 'rbac-role-init');
?>
