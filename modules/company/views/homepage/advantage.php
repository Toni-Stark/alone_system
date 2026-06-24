<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\modules\company\models\HomepageAdvantage[] $models */

$this->title = '首页优势管理';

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
        <h3 class="card-title mb-0">优势卡片</h3>
        <?= Html::button('新增优势', ['class' => 'btn btn-primary btn-sm', 'id' => 'advantage-add-row']) ?>
    </div>
    <div class="card-body">
        <?= Html::beginForm('', 'post', ['id' => 'advantage-form']) ?>
            <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover mb-0" id="advantage-table">
                    <thead>
                    <tr>
                        <th style="width:24%;">标题</th>
                        <th>描述</th>
                        <th style="width:18%;">图标</th>
                        <th style="width:110px;">排序</th>
                        <th style="width:90px;">操作</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $index => $model): ?>
                        <tr>
                            <td>
                                <?= Html::hiddenInput("HomepageAdvantage[$index][id]", (string)$value($model, 'id')) ?>
                                <?= Html::hiddenInput("HomepageAdvantage[$index][_delete]", '0', ['class' => 'advantage-delete-input']) ?>
                                <?= Html::textInput("HomepageAdvantage[$index][title]", (string)$value($model, 'title'), [
                                    'class' => 'form-control form-control-sm',
                                    'placeholder' => '卡片标题',
                                    'maxlength' => true,
                                ]) ?>
                            </td>
                            <td>
                                <?= Html::textarea("HomepageAdvantage[$index][description]", (string)$value($model, 'description'), [
                                    'class' => 'form-control form-control-sm',
                                    'rows' => 2,
                                    'placeholder' => '卡片描述',
                                ]) ?>
                            </td>
                            <td>
                                <?= Html::textInput("HomepageAdvantage[$index][icon]", (string)$value($model, 'icon'), [
                                    'class' => 'form-control form-control-sm',
                                    'placeholder' => '图标 URL 或 class',
                                    'maxlength' => true,
                                ]) ?>
                            </td>
                            <td>
                                <?= Html::input('number', "HomepageAdvantage[$index][sort]", (string)$value($model, 'sort', $index * 10), [
                                    'class' => 'form-control form-control-sm',
                                    'step' => 1,
                                ]) ?>
                            </td>
                            <td>
                                <?= Html::button('删除', ['class' => 'btn btn-outline-danger btn-sm advantage-remove-row']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="mt-3">
                <?= Html::submitButton('保存优势', ['class' => 'btn btn-primary']) ?>
            </div>
        <?= Html::endForm() ?>
    </div>
</div>

<?php
$this->registerJs(<<<JS
var advantageNextIndex = document.querySelectorAll('#advantage-table tbody tr').length;

function advantageRowHtml(index) {
    return '<td>' +
        '<input type="hidden" name="HomepageAdvantage[' + index + '][id]" value="">' +
        '<input type="hidden" name="HomepageAdvantage[' + index + '][_delete]" value="0" class="advantage-delete-input">' +
        '<input type="text" name="HomepageAdvantage[' + index + '][title]" class="form-control form-control-sm" placeholder="卡片标题">' +
        '</td>' +
        '<td><textarea name="HomepageAdvantage[' + index + '][description]" class="form-control form-control-sm" rows="2" placeholder="卡片描述"></textarea></td>' +
        '<td><input type="text" name="HomepageAdvantage[' + index + '][icon]" class="form-control form-control-sm" placeholder="图标 URL 或 class"></td>' +
        '<td><input type="number" name="HomepageAdvantage[' + index + '][sort]" class="form-control form-control-sm" step="1" value="' + (index * 10) + '"></td>' +
        '<td><button type="button" class="btn btn-outline-danger btn-sm advantage-remove-row">删除</button></td>';
}

document.getElementById('advantage-add-row').addEventListener('click', function () {
    var row = document.createElement('tr');
    row.innerHTML = advantageRowHtml(advantageNextIndex);
    advantageNextIndex += 1;
    document.querySelector('#advantage-table tbody').appendChild(row);
});

document.getElementById('advantage-table').addEventListener('click', function (event) {
    if (!event.target.classList.contains('advantage-remove-row')) {
        return;
    }
    var row = event.target.closest('tr');
    row.querySelector('.advantage-delete-input').value = '1';
    row.style.display = 'none';
});
JS);
?>
