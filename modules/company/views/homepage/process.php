<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\modules\company\models\HomepageProcess[] $models */

$this->title = '合作流程管理';

$success = Yii::$app->session->getFlash('success');
$error   = Yii::$app->session->getFlash('error');

$value = static function ($model, string $key, $default = '') {
    if (is_array($model)) {
        return $model[$key] ?? $default;
    }

    return $model->{$key} ?? $default;
};

$rows = array_values($models ?? []);
?>
<?php if ($success): ?>
    <div class="alert alert-success"><?= Html::encode($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= Html::encode($error) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <h3 class="card-title mb-0">合作流程</h3>
        <?= Html::button('新增步骤', ['class' => 'btn btn-primary btn-sm', 'id' => 'process-add-row']) ?>
    </div>
    <div class="card-body">
        <?= Html::beginForm('', 'post', ['id' => 'process-form']) ?>
            <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover mb-0" id="process-table">
                    <thead>
                    <tr>
                        <th style="width:95px;">步骤</th>
                        <th style="width:22%;">标题</th>
                        <th>说明</th>
                        <th style="width:18%;">图标</th>
                        <th style="width:110px;">排序</th>
                        <th style="width:90px;">操作</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $index => $model): ?>
                        <tr>
                            <td>
                                <?= Html::hiddenInput("HomepageProcess[$index][id]", (string)$value($model, 'id')) ?>
                                <?= Html::hiddenInput("HomepageProcess[$index][_delete]", '0', ['class' => 'process-delete-input']) ?>
                                <?= Html::input('number', "HomepageProcess[$index][step]", (string)$value($model, 'step', $index + 1), [
                                    'class' => 'form-control form-control-sm',
                                    'step' => 1,
                                ]) ?>
                            </td>
                            <td>
                                <?= Html::textInput("HomepageProcess[$index][title]", (string)$value($model, 'title'), [
                                    'class' => 'form-control form-control-sm',
                                    'placeholder' => '步骤标题',
                                    'maxlength' => true,
                                ]) ?>
                            </td>
                            <td>
                                <?= Html::textarea("HomepageProcess[$index][description]", (string)$value($model, 'description'), [
                                    'class' => 'form-control form-control-sm',
                                    'rows' => 2,
                                    'placeholder' => '步骤说明',
                                ]) ?>
                            </td>
                            <td>
                                <?= Html::textInput("HomepageProcess[$index][icon]", (string)$value($model, 'icon'), [
                                    'class' => 'form-control form-control-sm',
                                    'placeholder' => '图标 URL 或 class',
                                    'maxlength' => true,
                                ]) ?>
                            </td>
                            <td>
                                <?= Html::input('number', "HomepageProcess[$index][sort]", (string)$value($model, 'sort', $index * 10), [
                                    'class' => 'form-control form-control-sm',
                                    'step' => 1,
                                ]) ?>
                            </td>
                            <td>
                                <?= Html::button('删除', ['class' => 'btn btn-outline-danger btn-sm process-remove-row']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="mt-3">
                <?= Html::submitButton('保存流程', ['class' => 'btn btn-primary']) ?>
            </div>
        <?= Html::endForm() ?>
    </div>
</div>

<?php
$this->registerJs(<<<JS
var processNextIndex = document.querySelectorAll('#process-table tbody tr').length;

function processRowHtml(index) {
    return '<td>' +
        '<input type="hidden" name="HomepageProcess[' + index + '][id]" value="">' +
        '<input type="hidden" name="HomepageProcess[' + index + '][_delete]" value="0" class="process-delete-input">' +
        '<input type="number" name="HomepageProcess[' + index + '][step]" class="form-control form-control-sm" step="1" value="' + (index + 1) + '">' +
        '</td>' +
        '<td><input type="text" name="HomepageProcess[' + index + '][title]" class="form-control form-control-sm" placeholder="步骤标题"></td>' +
        '<td><textarea name="HomepageProcess[' + index + '][description]" class="form-control form-control-sm" rows="2" placeholder="步骤说明"></textarea></td>' +
        '<td><input type="text" name="HomepageProcess[' + index + '][icon]" class="form-control form-control-sm" placeholder="图标 URL 或 class"></td>' +
        '<td><input type="number" name="HomepageProcess[' + index + '][sort]" class="form-control form-control-sm" step="1" value="' + (index * 10) + '"></td>' +
        '<td><button type="button" class="btn btn-outline-danger btn-sm process-remove-row">删除</button></td>';
}

document.getElementById('process-add-row').addEventListener('click', function () {
    var row = document.createElement('tr');
    row.innerHTML = processRowHtml(processNextIndex);
    processNextIndex += 1;
    document.querySelector('#process-table tbody').appendChild(row);
});

document.getElementById('process-table').addEventListener('click', function (event) {
    if (!event.target.classList.contains('process-remove-row')) {
        return;
    }
    var row = event.target.closest('tr');
    row.querySelector('.process-delete-input').value = '1';
    row.style.display = 'none';
});
JS);
?>
