<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\modules\company\models\HomepageStats[] $models */

$this->title = '首页统计数字';

$success = Yii::$app->session->getFlash('success');
$error   = Yii::$app->session->getFlash('error');

$value = static function ($model, string $key, $default = '') {
    if (is_array($model)) {
        return $model[$key] ?? $default;
    }

    return $model->{$key} ?? $default;
};

$rows = array_slice(array_values($models ?? []), 0, 4);
while (count($rows) < 4) {
    $rows[] = ['id' => '', 'label' => '', 'value' => '', 'sort' => count($rows) * 10];
}
?>
<?php if ($success): ?>
    <div class="alert alert-success"><?= Html::encode($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= Html::encode($error) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title mb-0">统计数字（固定 4 条）</h3>
    </div>
    <div class="card-body">
        <?= Html::beginForm('', 'post') ?>
            <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover mb-0">
                    <thead>
                    <tr>
                        <th style="width:80px;">序号</th>
                        <th>名称</th>
                        <th>展示值</th>
                        <th style="width:120px;">排序</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $index => $model): ?>
                        <tr>
                            <td class="align-middle"><?= Html::encode((string)($index + 1)) ?></td>
                            <td>
                                <?= Html::hiddenInput("HomepageStats[$index][id]", (string)$value($model, 'id')) ?>
                                <?= Html::textInput("HomepageStats[$index][label]", (string)$value($model, 'label'), [
                                    'class' => 'form-control',
                                    'placeholder' => '例如：年生产经验',
                                    'maxlength' => true,
                                ]) ?>
                            </td>
                            <td>
                                <?= Html::textInput("HomepageStats[$index][value]", (string)$value($model, 'value'), [
                                    'class' => 'form-control',
                                    'placeholder' => '例如：20+',
                                    'maxlength' => true,
                                ]) ?>
                            </td>
                            <td>
                                <?= Html::input('number', "HomepageStats[$index][sort]", (string)$value($model, 'sort', $index * 10), [
                                    'class' => 'form-control',
                                    'step' => 1,
                                ]) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="mt-3">
                <?= Html::submitButton('保存统计数字', ['class' => 'btn btn-primary']) ?>
            </div>
        <?= Html::endForm() ?>
    </div>
</div>
