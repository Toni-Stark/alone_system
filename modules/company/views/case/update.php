<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\modules\company\models\ClientCase $model */
/** @var string $uploadUrl */

$this->title = '编辑客户案例';
?>
<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">编辑客户案例</h3>
            </div>
            <div class="card-body">
                <?php if ($error = Yii::$app->session->getFlash('error')): ?>
                    <div class="alert alert-danger"><?= Html::encode($error) ?></div>
                <?php endif; ?>

                <?= Html::beginForm(['update', 'id' => $model->id], 'post') ?>
                    <div class="form-group">
                        <label for="case-title">标题 <span class="text-danger">*</span></label>
                        <?= Html::activeTextInput($model, 'title', ['class' => 'form-control', 'id' => 'case-title', 'placeholder' => '案例标题']) ?>
                        <?= Html::error($model, 'title', ['class' => 'text-danger small']) ?>
                    </div>

                    <div class="form-group">
                        <label for="case-image">图片 URL <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <?= Html::activeTextInput($model, 'image', ['class' => 'form-control', 'id' => 'case-image', 'placeholder' => '图片地址']) ?>
                            <div class="input-group-append">
                                <button type="button" class="btn btn-outline-secondary btn-upload-image" data-target="case-image" data-upload-url="<?= Html::encode($uploadUrl) ?>">上传</button>
                            </div>
                        </div>
                        <?= Html::error($model, 'image', ['class' => 'text-danger small']) ?>
                    </div>

                    <div class="form-group">
                        <label for="case-layout">布局类型</label>
                        <?= Html::activeDropDownList($model, 'layout_type', [
                            '1x1' => '正方形',
                            '2x1' => '横向两格',
                            '3x1' => '横向三格',
                            '1x2' => '竖向两格',
                            '1x3' => '竖向三格',
                        ], ['class' => 'form-control', 'id' => 'case-layout']) ?>
                    </div>

                    <div class="form-group">
                        <label for="case-sort">排序</label>
                        <?= Html::activeInput('number', $model, 'sort', ['class' => 'form-control', 'id' => 'case-sort', 'min' => 0]) ?>
                    </div>

                    <div class="form-group">
                        <div class="form-check">
                            <?= Html::activeCheckbox($model, 'is_top', [
                                'class'   => 'form-check-input',
                                'id'      => 'case-is-top',
                                'label'   => false,
                                'uncheck' => '0',
                                'value'   => '1',
                            ]) ?>
                            <label class="form-check-label" for="case-is-top">首页展示（最多 6 个）</label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="case-status">状态</label>
                        <?= Html::activeDropDownList($model, 'status', ['1' => '显示', '0' => '隐藏'], ['class' => 'form-control', 'id' => 'case-status']) ?>
                    </div>

                    <div class="form-group mt-4">
                        <?= Html::submitButton('保存', ['class' => 'btn btn-primary']) ?>
                        <?= Html::a('取消', ['index'], ['class' => 'btn btn-secondary ml-2']) ?>
                    </div>
                <?= Html::endForm() ?>
            </div>
        </div>
    </div>
</div>
<?php
$this->registerJs(<<<JS
document.querySelectorAll('.btn-upload-image').forEach(function(btn) {
    btn.addEventListener('click', function() {
        var input = document.createElement('input');
        input.type = 'file';
        input.accept = 'image/*';
        input.onchange = function() {
            var file = input.files && input.files[0];
            if (!file) return;
            var fd = new FormData();
            fd.append('file', file);
            fd.append('type', 'cover');
            fetch(btn.getAttribute('data-upload-url'), {method:'POST', body:fd})
                .then(function(r){ return r.json(); })
                .then(function(data) {
                    if (!data.success) { alert(data.message || '上传失败'); return; }
                    document.getElementById(btn.getAttribute('data-target')).value = data.url;
                })
                .catch(function(){ alert('上传请求失败'); });
        };
        input.click();
    });
});
JS);
?>
