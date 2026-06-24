<?php

use yii\helpers\Html;
use yii\helpers\Json;

/** @var yii\web\View $this */
/** @var app\modules\company\models\HomepageBanner[] $models */
/** @var string $uploadUrl */

$this->title = '首页横幅管理';

$success = Yii::$app->session->getFlash('success');
$error   = Yii::$app->session->getFlash('error');

$value = static function ($model, string $key, $default = '') {
    if (is_array($model)) {
        return $model[$key] ?? $default;
    }

    return $model->{$key} ?? $default;
};

$rows = array_values($models ?? []);
$config = Json::htmlEncode([
    'uploadUrl' => $uploadUrl ?: '/company/upload/image',
]);
?>
<?php if ($success): ?>
    <div class="alert alert-success"><?= Html::encode($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= Html::encode($error) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <h3 class="card-title mb-0">轮播横幅</h3>
        <?= Html::button('新增横幅', ['class' => 'btn btn-primary btn-sm', 'id' => 'banner-add-row']) ?>
    </div>
    <div class="card-body">
        <?= Html::beginForm('', 'post', ['id' => 'banner-form']) ?>
            <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" id="banner-table">
                    <thead>
                    <tr>
                        <th style="width:160px;">缩略图</th>
                        <th>标题 / 副标题 / 链接</th>
                        <th style="width:110px;">排序</th>
                        <th style="width:110px;">状态</th>
                        <th style="width:90px;">操作</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $index => $model): ?>
                        <?php
                        $image = (string)$value($model, 'image');
                        $rowId = 'banner-image-file-' . $index;
                        ?>
                        <tr class="banner-row">
                            <td>
                                <?= Html::hiddenInput("HomepageBanner[$index][id]", (string)$value($model, 'id')) ?>
                                <?= Html::hiddenInput("HomepageBanner[$index][_delete]", '0', ['class' => 'banner-delete-input']) ?>
                                <?= Html::hiddenInput("HomepageBanner[$index][image]", $image, ['class' => 'banner-image-input']) ?>
                                <img src="<?= Html::encode($image) ?>" alt="横幅缩略图" class="img-thumbnail banner-preview mb-2" style="width:130px;height:80px;object-fit:cover;<?= $image === '' ? 'display:none;' : '' ?>">
                                <div class="custom-file custom-file-sm">
                                    <input type="file" class="custom-file-input banner-image-file" id="<?= Html::encode($rowId) ?>" accept="image/*">
                                    <label class="custom-file-label" for="<?= Html::encode($rowId) ?>">上传图片</label>
                                </div>
                            </td>
                            <td>
                                <?= Html::textInput("HomepageBanner[$index][title]", (string)$value($model, 'title'), [
                                    'class' => 'form-control form-control-sm mb-2',
                                    'placeholder' => '标题',
                                    'maxlength' => true,
                                ]) ?>
                                <?= Html::textInput("HomepageBanner[$index][subtitle]", (string)$value($model, 'subtitle'), [
                                    'class' => 'form-control form-control-sm mb-2',
                                    'placeholder' => '副标题',
                                    'maxlength' => true,
                                ]) ?>
                                <?= Html::textInput("HomepageBanner[$index][link]", (string)$value($model, 'link'), [
                                    'class' => 'form-control form-control-sm',
                                    'placeholder' => '跳转链接',
                                    'maxlength' => true,
                                ]) ?>
                            </td>
                            <td>
                                <?= Html::input('number', "HomepageBanner[$index][sort]", (string)$value($model, 'sort', $index * 10), [
                                    'class' => 'form-control form-control-sm',
                                    'step' => 1,
                                ]) ?>
                            </td>
                            <td>
                                <?= Html::hiddenInput("HomepageBanner[$index][status]", '0') ?>
                                <div class="custom-control custom-switch">
                                    <?= Html::checkbox("HomepageBanner[$index][status]", (int)$value($model, 'status', 1) === 1, [
                                        'class' => 'custom-control-input',
                                        'id' => 'banner-status-' . $index,
                                        'value' => 1,
                                    ]) ?>
                                    <label class="custom-control-label" for="banner-status-<?= Html::encode((string)$index) ?>">启用</label>
                                </div>
                            </td>
                            <td>
                                <?= Html::button('删除', ['class' => 'btn btn-outline-danger btn-sm banner-remove-row']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="mt-3">
                <?= Html::submitButton('保存横幅', ['class' => 'btn btn-primary']) ?>
            </div>
        <?= Html::endForm() ?>
    </div>
</div>

<?php
$this->registerJs(<<<JS
var homepageBannerConfig = {$config};
var bannerNextIndex = document.querySelectorAll('#banner-table tbody tr').length;

function bannerEscapeAttr(value) {
    return String(value || '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

function bannerRowHtml(index) {
    var fileId = 'banner-image-file-' + index;
    var statusId = 'banner-status-' + index;
    return '<td>' +
        '<input type="hidden" name="HomepageBanner[' + index + '][id]" value="">' +
        '<input type="hidden" name="HomepageBanner[' + index + '][_delete]" value="0" class="banner-delete-input">' +
        '<input type="hidden" name="HomepageBanner[' + index + '][image]" value="" class="banner-image-input">' +
        '<img src="" alt="横幅缩略图" class="img-thumbnail banner-preview mb-2" style="width:130px;height:80px;object-fit:cover;display:none;">' +
        '<div class="custom-file custom-file-sm">' +
        '<input type="file" class="custom-file-input banner-image-file" id="' + bannerEscapeAttr(fileId) + '" accept="image/*">' +
        '<label class="custom-file-label" for="' + bannerEscapeAttr(fileId) + '">上传图片</label>' +
        '</div>' +
        '</td>' +
        '<td>' +
        '<input type="text" name="HomepageBanner[' + index + '][title]" class="form-control form-control-sm mb-2" placeholder="标题">' +
        '<input type="text" name="HomepageBanner[' + index + '][subtitle]" class="form-control form-control-sm mb-2" placeholder="副标题">' +
        '<input type="text" name="HomepageBanner[' + index + '][link]" class="form-control form-control-sm" placeholder="跳转链接">' +
        '</td>' +
        '<td><input type="number" name="HomepageBanner[' + index + '][sort]" class="form-control form-control-sm" step="1" value="' + (index * 10) + '"></td>' +
        '<td>' +
        '<input type="hidden" name="HomepageBanner[' + index + '][status]" value="0">' +
        '<div class="custom-control custom-switch">' +
        '<input type="checkbox" name="HomepageBanner[' + index + '][status]" value="1" class="custom-control-input" id="' + bannerEscapeAttr(statusId) + '" checked>' +
        '<label class="custom-control-label" for="' + bannerEscapeAttr(statusId) + '">启用</label>' +
        '</div>' +
        '</td>' +
        '<td><button type="button" class="btn btn-outline-danger btn-sm banner-remove-row">删除</button></td>';
}

function bannerUploadImage(file, row) {
    var formData = new FormData();
    formData.append('file', file);
    formData.append('type', 'cover');
    fetch(homepageBannerConfig.uploadUrl, {
        method: 'POST',
        body: formData
    }).then(function (response) {
        return response.json().then(function (data) {
            return {ok: response.ok, data: data};
        });
    }).then(function (result) {
        if (!result.ok || !result.data.success) {
            alert(result.data.message || '上传失败');
            return;
        }
        row.querySelector('.banner-image-input').value = result.data.url;
        var preview = row.querySelector('.banner-preview');
        preview.src = result.data.url;
        preview.style.display = '';
    }).catch(function () {
        alert('上传请求失败');
    });
}

document.getElementById('banner-add-row').addEventListener('click', function () {
    var row = document.createElement('tr');
    row.className = 'banner-row';
    row.innerHTML = bannerRowHtml(bannerNextIndex);
    bannerNextIndex += 1;
    document.querySelector('#banner-table tbody').appendChild(row);
});

document.getElementById('banner-table').addEventListener('click', function (event) {
    if (!event.target.classList.contains('banner-remove-row')) {
        return;
    }
    var row = event.target.closest('tr');
    row.querySelector('.banner-delete-input').value = '1';
    row.style.display = 'none';
});

document.getElementById('banner-table').addEventListener('change', function (event) {
    if (!event.target.classList.contains('banner-image-file')) {
        return;
    }
    var file = event.target.files && event.target.files[0];
    if (!file) {
        return;
    }
    bannerUploadImage(file, event.target.closest('tr'));
    event.target.value = '';
});
JS);
?>
