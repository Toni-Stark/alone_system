<?php

use yii\helpers\Html;
use yii\helpers\Json;

/** @var yii\web\View $this */
/** @var app\modules\company\models\FactoryInfo $model */
/** @var app\modules\company\models\FactoryImage[] $images */
/** @var string $uploadUrl */

$this->title = '工厂信息管理';

$success = Yii::$app->session->getFlash('success');
$error   = Yii::$app->session->getFlash('error');

$value = static function ($item, string $key, $default = '') {
    if (is_array($item)) {
        return $item[$key] ?? $default;
    }

    return $item->{$key} ?? $default;
};

$rows = array_values($images ?? []);
$config = Json::htmlEncode([
    'uploadUrl' => $uploadUrl ?: '/company/upload/image',
    'maxImages' => 10,
]);
?>
<?php if ($success): ?>
    <div class="alert alert-success"><?= Html::encode($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= Html::encode($error) ?></div>
<?php endif; ?>

<?= Html::beginForm('', 'post', ['id' => 'factory-form']) ?>
    <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title mb-0">工厂基础信息</h3>
                </div>
                <div class="card-body">
                    <div class="form-group mb-0">
                        <label for="factory-intro-image">介绍区右侧配图</label>
                        <div class="input-group">
                            <?= Html::activeTextInput($model, 'intro_image', [
                                'class' => 'form-control',
                                'id' => 'factory-intro-image',
                                'maxlength' => true,
                                'placeholder' => '图片地址',
                            ]) ?>
                            <div class="input-group-append">
                                <button type="button" class="btn btn-outline-secondary btn-upload-image"
                                        data-target="factory-intro-image"
                                        data-upload-url="<?= Html::encode($uploadUrl) ?>">上传</button>
                            </div>
                        </div>
                        <?php if ($model->intro_image): ?>
                            <img src="<?= Html::encode($model->intro_image) ?>" class="mt-2 img-thumbnail" style="height:80px;object-fit:cover;" alt="">
                        <?php endif; ?>
                        <small class="form-text text-muted">对应前台"About the Facility"右侧图片</small>
                    </div>

                    <hr>
                    <h6 class="text-muted mb-3">Factory Tour 区块图片</h6>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="factory-side-image-1">右侧上方图片</label>
                            <div class="input-group">
                                <?= Html::activeTextInput($model, 'side_image_1', [
                                    'class' => 'form-control',
                                    'id' => 'factory-side-image-1',
                                    'placeholder' => '图片地址',
                                ]) ?>
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-outline-secondary btn-upload-image"
                                            data-target="factory-side-image-1"
                                            data-upload-url="<?= Html::encode($uploadUrl) ?>">上传</button>
                                </div>
                            </div>
                            <?php if ($model->side_image_1): ?>
                                <img src="<?= Html::encode($model->side_image_1) ?>" class="mt-2 img-thumbnail" style="height:60px;object-fit:cover;" alt="">
                            <?php endif; ?>
                        </div>
                        <div class="form-group col-md-6 mb-0">
                            <label for="factory-side-image-2">右侧下方图片</label>
                            <div class="input-group">
                                <?= Html::activeTextInput($model, 'side_image_2', [
                                    'class' => 'form-control',
                                    'id' => 'factory-side-image-2',
                                    'placeholder' => '图片地址',
                                ]) ?>
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-outline-secondary btn-upload-image"
                                            data-target="factory-side-image-2"
                                            data-upload-url="<?= Html::encode($uploadUrl) ?>">上传</button>
                                </div>
                            </div>
                            <?php if ($model->side_image_2): ?>
                                <img src="<?= Html::encode($model->side_image_2) ?>" class="mt-2 img-thumbnail" style="height:60px;object-fit:cover;" alt="">
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title mb-0">上传工厂图片</h3>
                </div>
                <div class="card-body">
                    <div class="custom-file">
                        <input type="file" class="custom-file-input" id="factory-image-file" accept="image/*" multiple>
                        <label class="custom-file-label" for="factory-image-file">选择图片，最多 10 张</label>
                    </div>
                    <small class="form-text text-muted">上传后会自动加入下方图片列表，保存后生效。</small>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h3 class="card-title mb-0">工厂图片</h3>
            <?= Html::button('手动新增图片', ['class' => 'btn btn-outline-primary btn-sm', 'id' => 'factory-add-image']) ?>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover mb-0" id="factory-image-table">
                    <thead>
                    <tr>
                        <th style="width:150px;">缩略图</th>
                        <th>图片 URL / 说明</th>
                        <th style="width:120px;">Photo Gallery</th>
                        <th style="width:110px;">排序</th>
                        <th style="width:90px;">操作</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $index => $image): ?>
                        <?php
                        $url = (string)$value($image, 'url');
                        $galleryId = 'factory-gallery-' . $index;
                        ?>
                        <tr class="factory-image-row">
                            <td>
                                <img src="<?= Html::encode($url) ?>" alt="工厂图片" class="img-thumbnail factory-image-preview" style="width:120px;height:80px;object-fit:cover;<?= $url === '' ? 'display:none;' : '' ?>">
                            </td>
                            <td>
                                <?= Html::hiddenInput("FactoryImage[$index][id]", (string)$value($image, 'id')) ?>
                                <?= Html::hiddenInput("FactoryImage[$index][_delete]", '0', ['class' => 'factory-delete-input']) ?>
                                <?= Html::textInput("FactoryImage[$index][url]", $url, [
                                    'class' => 'form-control form-control-sm factory-url-input mb-2',
                                    'placeholder' => '图片 URL',
                                    'maxlength' => true,
                                ]) ?>
                                <?= Html::textInput("FactoryImage[$index][caption]", (string)$value($image, 'caption'), [
                                    'class' => 'form-control form-control-sm',
                                    'placeholder' => '图片说明',
                                    'maxlength' => true,
                                ]) ?>
                            </td>
                            <td>
                                <?= Html::hiddenInput("FactoryImage[$index][is_gallery]", '0') ?>
                                <div class="custom-control custom-switch">
                                    <?= Html::checkbox("FactoryImage[$index][is_gallery]", (int)$value($image, 'is_gallery', 1) === 1, [
                                        'class' => 'custom-control-input',
                                        'id' => $galleryId,
                                        'value' => 1,
                                    ]) ?>
                                    <label class="custom-control-label" for="<?= Html::encode($galleryId) ?>">展示</label>
                                </div>
                            </td>
                            <td>
                                <?= Html::input('number', "FactoryImage[$index][sort]", (string)$value($image, 'sort', $index * 10), [
                                    'class' => 'form-control form-control-sm',
                                    'step' => 1,
                                ]) ?>
                            </td>
                            <td>
                                <?= Html::button('删除', ['class' => 'btn btn-outline-danger btn-sm factory-remove-image']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="mt-3">
                <?= Html::submitButton('保存工厂信息', ['class' => 'btn btn-primary']) ?>
            </div>
        </div>
    </div>
<?= Html::endForm() ?>

<?php
$this->registerJs(<<<JS
// Upload button for intro_image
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

var factoryConfig = {$config};
var factoryNextIndex = document.querySelectorAll('#factory-image-table tbody tr').length;

function factoryEscapeAttr(value) {
    return String(value || '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

function factoryImageCount() {
    return document.querySelectorAll('#factory-image-table tbody tr:not([style*="display: none"])').length;
}

function factoryRowHtml(index, url) {
    var galleryId = 'factory-gallery-' + index;
    var safeUrl = factoryEscapeAttr(url || '');
    return '<td><img src="' + safeUrl + '" alt="工厂图片" class="img-thumbnail factory-image-preview" style="width:120px;height:80px;object-fit:cover;' + (url ? '' : 'display:none;') + '"></td>' +
        '<td>' +
        '<input type="hidden" name="FactoryImage[' + index + '][id]" value="">' +
        '<input type="hidden" name="FactoryImage[' + index + '][_delete]" value="0" class="factory-delete-input">' +
        '<input type="text" name="FactoryImage[' + index + '][url]" value="' + safeUrl + '" class="form-control form-control-sm factory-url-input mb-2" placeholder="图片 URL">' +
        '<input type="text" name="FactoryImage[' + index + '][caption]" value="" class="form-control form-control-sm" placeholder="图片说明">' +
        '</td>' +
        '<td>' +
        '<input type="hidden" name="FactoryImage[' + index + '][is_gallery]" value="0">' +
        '<div class="custom-control custom-switch">' +
        '<input type="checkbox" name="FactoryImage[' + index + '][is_gallery]" value="1" class="custom-control-input" id="' + factoryEscapeAttr(galleryId) + '" checked>' +
        '<label class="custom-control-label" for="' + factoryEscapeAttr(galleryId) + '">展示</label>' +
        '</div>' +
        '</td>' +
        '<td><input type="number" name="FactoryImage[' + index + '][sort]" class="form-control form-control-sm" step="1" value="' + (index * 10) + '"></td>' +
        '<td><button type="button" class="btn btn-outline-danger btn-sm factory-remove-image">删除</button></td>';
}

function factoryAddImageRow(url) {
    if (factoryImageCount() >= factoryConfig.maxImages) {
        alert('工厂图片最多上传 10 张');
        return;
    }
    var row = document.createElement('tr');
    row.className = 'factory-image-row';
    row.innerHTML = factoryRowHtml(factoryNextIndex, url || '');
    factoryNextIndex += 1;
    document.querySelector('#factory-image-table tbody').appendChild(row);
}

function factoryUploadImage(file) {
    var formData = new FormData();
    formData.append('file', file);
    formData.append('type', 'gallery');
    fetch(factoryConfig.uploadUrl, {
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
        factoryAddImageRow(result.data.url);
    }).catch(function () {
        alert('上传请求失败');
    });
}

document.getElementById('factory-add-image').addEventListener('click', function () {
    factoryAddImageRow('');
});

document.getElementById('factory-image-file').addEventListener('change', function () {
    Array.prototype.slice.call(this.files || []).forEach(function (file) {
        if (factoryImageCount() >= factoryConfig.maxImages) {
            alert('工厂图片最多上传 10 张');
            return;
        }
        factoryUploadImage(file);
    });
    this.value = '';
});

document.getElementById('factory-image-table').addEventListener('click', function (event) {
    if (!event.target.classList.contains('factory-remove-image')) {
        return;
    }
    var row = event.target.closest('tr');
    row.querySelector('.factory-delete-input').value = '1';
    row.style.display = 'none';
});

document.getElementById('factory-image-table').addEventListener('input', function (event) {
    if (!event.target.classList.contains('factory-url-input')) {
        return;
    }
    var preview = event.target.closest('tr').querySelector('.factory-image-preview');
    preview.src = event.target.value;
    preview.style.display = event.target.value ? '' : 'none';
});
JS);
?>
