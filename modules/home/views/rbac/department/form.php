<?php

use app\common\models\rbac\Department;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var Department $model */
/** @var array $parentOptions */
/** @var callable $rbacRoute */

$this->title = $model->isNewRecord ? '新增部门' : '编辑部门';
$formAction = $model->isNewRecord ? $rbacRoute('create') : $rbacRoute('update', ['id' => (int)$model->id]);
?>
<div class="row">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><?= Html::encode($this->title) ?></h3>
            </div>
            <?php $form = ActiveForm::begin(['action' => $formAction]); ?>
                <div class="card-body">
                    <div class="alert alert-light border">
                        父级部门只能选择有效部门；不能把自身或自身子部门设置为父级部门。
                    </div>

                    <?= $form->field($model, 'name')->textInput(['maxlength' => true, 'autofocus' => true]) ?>
                    <?= $form->field($model, 'pid')->dropDownList($parentOptions) ?>
                    <div class="form-group">
                        <label class="control-label">当前状态</label>
                        <div><?= $this->render('../_status', ['status' => (int)$model->status]) ?></div>
                    </div>
                </div>
                <div class="card-footer">
                    <?= Html::submitButton('保存', ['class' => 'btn btn-primary']) ?>
                    <?= Html::a('返回', $rbacRoute('index'), ['class' => 'btn btn-secondary ml-2']) ?>
                </div>
            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>
