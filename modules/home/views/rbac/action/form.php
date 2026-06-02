<?php

use app\common\models\rbac\Action;
use yii\helpers\Html;
use yii\web\View;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var Action $model */
/** @var int $sourceId */
/** @var callable $rbacRoute */

if ($sourceId > 0) {
    $this->title = '复制权限';
} else {
    $this->title = $model->isNewRecord ? '新增权限' : '编辑权限';
}
$formAction = $sourceId > 0
    ? $rbacRoute('copy', ['id' => $sourceId])
    : ($model->isNewRecord ? $rbacRoute('create') : $rbacRoute('update', ['id' => (int)$model->id]));
$this->registerJsFile('@web/js/rbac/action.js', ['depends' => [\app\assets\AppAsset::class]], 'rbac-action');
?>
<div class="row admin-form-page">
    <div class="col-xl-8 col-lg-10">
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
                        URL 支持多行填写；保存前会 trim、去空行、去重并统一换行。有效权限之间的单条 URL 不能重复。
                    </div>

                    <?= $form->errorSummary($model) ?>
                    <?php if ($sourceId > 0): ?>
                        <div class="alert alert-info">
                            正在复制 ID <?= Html::encode((string)$sourceId) ?> 的权限，请调整标题或 URL 后保存。
                        </div>
                    <?php endif; ?>

                    <?= $form->field($model, 'level1_name')->textInput(['maxlength' => true, 'autofocus' => true]) ?>
                    <div class="row">
                        <div class="col-md-6">
                            <?= $form->field($model, 'level2_name')->textInput(['maxlength' => true]) ?>
                        </div>
                        <div class="col-md-6">
                            <?= $form->field($model, 'title')->textInput(['maxlength' => true]) ?>
                        </div>
                    </div>
                    <?= $form->field($model, 'url')->textarea([
                        'rows' => 6,
                        'maxlength' => true,
                        'data-action-url' => '1',
                        'placeholder' => "home/rbac/action/index\nhome/rbac/action/create",
                    ]) ?>
                    <div class="row">
                        <div class="col-md-4">
                            <?= $form->field($model, 'level1_weight')->textInput(['type' => 'number']) ?>
                        </div>
                        <div class="col-md-4">
                            <?= $form->field($model, 'level2_weight')->textInput(['type' => 'number']) ?>
                        </div>
                        <div class="col-md-4">
                            <?= $form->field($model, 'weight')->textInput(['type' => 'number']) ?>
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
$this->registerJs('window.rbacActionForm && window.rbacActionForm.init();', View::POS_READY, 'rbac-action-init');
?>
