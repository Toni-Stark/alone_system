<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\modules\company\models\ProductCategory $model */
/** @var array $categories */

$categoryValue = static function ($category, string $key, $default = null) {
    if (is_array($category)) {
        return $category[$key] ?? $default;
    }

    return $category->{$key} ?? $default;
};

$parentOptions = [0 => '顶级分类'];
$currentId     = (int)($model->id ?? 0);

foreach (($categories ?? []) as $category) {
    $id = (int)$categoryValue($category, 'id', 0);
    if ($id === 0 || $id === $currentId) {
        continue;
    }

    $level  = (int)$categoryValue($category, 'level', 1);
    $prefix = str_repeat('— ', max(0, $level - 1));
    $parentOptions[$id] = $prefix . (string)$categoryValue($category, 'name', '');
}

$statusOptions = [
    1 => '启用',
    0 => '禁用',
];
?>

<?= Html::beginForm('', 'post', ['enctype' => 'multipart/form-data']) ?>
    <div class="form-group">
        <label for="product-category-parent-id">上级分类</label>
        <?= Html::activeDropDownList($model, 'parent_id', $parentOptions, [
            'class' => 'form-control',
            'id'    => 'product-category-parent-id',
        ]) ?>
    </div>

    <div class="form-group">
        <label for="product-category-name">分类名称</label>
        <?= Html::activeTextInput($model, 'name', [
            'class'       => 'form-control',
            'id'          => 'product-category-name',
            'maxlength'   => true,
            'placeholder' => '请输入分类名称',
        ]) ?>
    </div>

    <div class="form-group">
        <label for="product-category-image">分类图片</label>
        <?= Html::activeFileInput($model, 'image', [
            'class' => 'form-control-file',
            'id'    => 'product-category-image',
        ]) ?>
        <?php if (!empty($model->image)): ?>
            <small class="form-text text-muted">当前图片：<?= Html::encode((string)$model->image) ?></small>
        <?php endif; ?>
        <small class="form-text text-muted">二级、三级分类必填。</small>
    </div>

    <div class="form-row">
        <div class="form-group col-md-3">
            <label for="product-category-panel-columns">面板列数</label>
            <?= Html::activeInput('number', $model, 'panel_columns', [
                'class' => 'form-control',
                'id'    => 'product-category-panel-columns',
                'min'   => 1,
                'max'   => 4,
                'step'  => 1,
            ]) ?>
        </div>

        <div class="form-group col-md-3">
            <label for="product-category-sort">排序值</label>
            <?= Html::activeInput('number', $model, 'sort', [
                'class' => 'form-control',
                'id'    => 'product-category-sort',
                'step'  => 1,
            ]) ?>
        </div>

        <div class="form-group col-md-3">
            <label for="product-category-status">状态</label>
            <?= Html::activeDropDownList($model, 'status', $statusOptions, [
                'class' => 'form-control',
                'id'    => 'product-category-status',
            ]) ?>
        </div>

        <div class="form-group col-md-3 d-flex align-items-end">
            <div class="form-check mb-2">
                <?= Html::activeCheckbox($model, 'full_width', [
                    'class'         => 'form-check-input',
                    'id'            => 'product-category-full-width',
                    'label'         => false,
                    'uncheck'       => 0,
                    'value'         => 1,
                    'checked'       => (int)($model->full_width ?? 0) === 1,
                    'labelOptions'  => ['class' => 'form-check-label'],
                ]) ?>
                <label class="form-check-label" for="product-category-full-width">全宽展示</label>
            </div>
        </div>
    </div>

    <div class="form-group mb-0">
        <?= Html::submitButton('保存', ['class' => 'btn btn-primary']) ?>
        <?= Html::a('返回', ['index'], ['class' => 'btn btn-link']) ?>
    </div>
<?= Html::endForm() ?>
