<?php

use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var app\modules\company\models\Product $model */
/** @var array $categories */
/** @var array $galleryImages */

$this->title = '编辑产品：' . (string)$model->name;

$this->registerCssFile('https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs4.min.css');
$this->registerJsFile('https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs4.min.js', [
    'depends' => [\yii\web\JqueryAsset::class],
]);

$categoryValue = static function ($category, string $key, $default = null) {
    if (is_array($category)) {
        return $category[$key] ?? $default;
    }

    return $category->{$key} ?? $default;
};

$categoryMap = [];
$categoryRows = [];
foreach (($categories ?? []) as $category) {
    $id = (int)$categoryValue($category, 'id', 0);
    if ($id <= 0) {
        continue;
    }

    $row = [
        'id'        => $id,
        'parent_id' => (int)$categoryValue($category, 'parent_id', 0),
        'level'     => (int)$categoryValue($category, 'level', 1),
        'name'      => (string)$categoryValue($category, 'name', ''),
    ];
    $categoryMap[$id] = $row;
    $categoryRows[] = $row;
}

$selectedCategoryId = (int)($model->category_id ?? 0);
$selectedPath = [];
$cursor = $selectedCategoryId;
while ($cursor > 0 && isset($categoryMap[$cursor])) {
    array_unshift($selectedPath, $cursor);
    $cursor = (int)$categoryMap[$cursor]['parent_id'];
}

$postedGallery = (array)Yii::$app->request->post('ProductImage', []);
$galleryUrls = isset($galleryImages) && is_array($galleryImages) ? $galleryImages : ($postedGallery['urls'] ?? []);
$galleryUrls = array_values(array_filter(array_map('strval', (array)$galleryUrls)));

$success = Yii::$app->session->getFlash('success');
$error   = Yii::$app->session->getFlash('error');
?>
<?php if ($success): ?>
    <div class="alert alert-success"><?= Html::encode($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= Html::encode($error) ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-10">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title mb-0"><?= Html::encode($this->title) ?></h3>
            </div>
            <div class="card-body">
                <?= Html::beginForm('', 'post', ['id' => 'product-form']) ?>
                    <?= Html::activeHiddenInput($model, 'category_id', ['id' => 'product-category-id']) ?>
                    <?= Html::activeHiddenInput($model, 'cover_image', ['id' => 'product-cover-image']) ?>

                    <div class="form-group">
                        <label for="product-name">产品名称</label>
                        <?= Html::activeTextInput($model, 'name', [
                            'class'       => 'form-control',
                            'id'          => 'product-name',
                            'maxlength'   => true,
                            'placeholder' => '请输入产品名称',
                        ]) ?>
                    </div>

                    <div class="form-group">
                        <label>产品分类</label>
                        <div class="form-row">
                            <div class="col-md-4 mb-2">
                                <select class="form-control product-category-select" id="product-category-level-1" data-level="1">
                                    <option value="">请选择一级分类</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-2">
                                <select class="form-control product-category-select" id="product-category-level-2" data-level="2">
                                    <option value="">请选择二级分类</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-2">
                                <select class="form-control product-category-select" id="product-category-level-3" data-level="3">
                                    <option value="">请选择三级分类</option>
                                </select>
                            </div>
                        </div>
                        <small class="form-text text-muted">请选择无下级的末级分类；父分类变更时会通过 AJAX 加载子分类。</small>
                    </div>

                    <div class="form-group">
                        <label for="product-cover-file">主图</label>
                        <div class="custom-file">
                            <input type="file" class="custom-file-input" id="product-cover-file" accept="image/*">
                            <label class="custom-file-label" for="product-cover-file">选择主图</label>
                        </div>
                        <div class="mt-2" id="product-cover-preview-wrap" style="<?= empty($model->cover_image) ? 'display:none;' : '' ?>">
                            <img src="<?= Html::encode((string)$model->cover_image) ?>" alt="主图预览" id="product-cover-preview" class="img-thumbnail" style="width:160px;height:110px;object-fit:cover;">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="product-gallery-file">相册图片</label>
                        <div class="custom-file">
                            <input type="file" class="custom-file-input" id="product-gallery-file" accept="image/*" multiple>
                            <label class="custom-file-label" for="product-gallery-file">选择相册图片，最多 10 张</label>
                        </div>
                        <div class="product-gallery-list mt-2" id="product-gallery-list"></div>
                    </div>

                    <div class="form-group">
                        <label for="product-spec-tags">规格标签</label>
                        <?= Html::activeTextInput($model, 'spec_tags', [
                            'class'       => 'form-control',
                            'id'          => 'product-spec-tags',
                            'maxlength'   => true,
                            'placeholder' => '多个标签用英文逗号分隔',
                        ]) ?>
                    </div>

                    <div class="form-group">
                        <label for="product-description">产品描述</label>
                        <!-- description is output via Html::activeTextarea; controller purifies rich text before save. -->
                        <?= Html::activeTextarea($model, 'description', [
                            'class' => 'form-control',
                            'id'    => 'product-description',
                            'rows'  => 8,
                        ]) ?>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-3">
                            <label for="product-layout-flag">布局标记</label>
                            <?= Html::activeTextInput($model, 'layout_flag', [
                                'class'       => 'form-control',
                                'id'          => 'product-layout-flag',
                                'maxlength'   => true,
                                'placeholder' => '可选',
                            ]) ?>
                        </div>
                        <div class="form-group col-md-3">
                            <label for="product-status">状态</label>
                            <?= Html::activeDropDownList($model, 'status', [1 => '上架', 0 => '下架'], [
                                'class' => 'form-control',
                                'id'    => 'product-status',
                            ]) ?>
                        </div>
                        <div class="form-group col-md-3">
                            <label for="product-sort">排序值</label>
                            <?= Html::activeInput('number', $model, 'sort', [
                                'class' => 'form-control',
                                'id'    => 'product-sort',
                                'step'  => 1,
                            ]) ?>
                        </div>
                        <div class="form-group col-md-3 d-flex align-items-end">
                            <div class="form-check mb-2">
                                <?= Html::activeCheckbox($model, 'is_top', [
                                    'class'   => 'form-check-input',
                                    'id'      => 'product-is-top',
                                    'label'   => false,
                                    'uncheck' => 0,
                                    'value'   => 1,
                                    'checked' => (int)($model->is_top ?? 0) === 1,
                                ]) ?>
                                <label class="form-check-label" for="product-is-top">置顶产品</label>
                            </div>
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <?= Html::submitButton('保存', ['class' => 'btn btn-primary']) ?>
                        <?= Html::a('返回', ['index'], ['class' => 'btn btn-link']) ?>
                    </div>
                <?= Html::endForm() ?>
            </div>
        </div>
    </div>
</div>

<?php
$pageConfig = Json::htmlEncode([
    'categories'       => $categoryRows,
    'selectedPath'     => $selectedPath,
    'selectedCategory' => $selectedCategoryId,
    'childrenUrl'      => Url::to(['children']),
    'uploadUrl'        => Url::to(['/company/upload/image']),
    'galleryUrls'      => $galleryUrls,
    'maxGallery'       => 10,
]);

$this->registerJs(<<<JS
var productFormConfig = {$pageConfig};

function productChildrenFromCache(parentId) {
    return productFormConfig.categories.filter(function (item) {
        return parseInt(item.parent_id, 10) === parseInt(parentId, 10);
    });
}

function productSetOptions(select, items, placeholder, selectedId) {
    select.innerHTML = '';
    var empty = document.createElement('option');
    empty.value = '';
    empty.textContent = placeholder;
    select.appendChild(empty);
    items.forEach(function (item) {
        var option = document.createElement('option');
        option.value = item.id;
        option.textContent = item.name;
        if (parseInt(selectedId || 0, 10) === parseInt(item.id, 10)) {
            option.selected = true;
        }
        select.appendChild(option);
    });
}

function productLoadChildren(parentId, level, selectedId) {
    var select = document.getElementById('product-category-level-' + level);
    if (!select) {
        return Promise.resolve([]);
    }

    var placeholder = '请选择' + ['一', '二', '三'][level - 1] + '级分类';
    productSetOptions(select, productChildrenFromCache(parentId), placeholder, selectedId);

    return fetch(productFormConfig.childrenUrl + '?parent_id=' + encodeURIComponent(parentId), {
        headers: {'X-Requested-With': 'XMLHttpRequest'}
    }).then(function (response) {
        if (!response.ok) {
            return productChildrenFromCache(parentId);
        }
        return response.json();
    }).then(function (items) {
        productSetOptions(select, items, placeholder, selectedId);
        return items;
    }).catch(function () {
        return productChildrenFromCache(parentId);
    });
}

function productClearLevel(level) {
    for (var i = level; i <= 3; i += 1) {
        productSetOptions(document.getElementById('product-category-level-' + i), [], '请选择' + ['一', '二', '三'][i - 1] + '级分类', '');
    }
}

function productUpdateCategoryId() {
    var chosen = '';
    for (var i = 3; i >= 1; i -= 1) {
        var select = document.getElementById('product-category-level-' + i);
        if (select && select.value) {
            chosen = select.value;
            break;
        }
    }
    document.getElementById('product-category-id').value = chosen;
}

productLoadChildren(0, 1, productFormConfig.selectedPath[0] || '').then(function () {
    if (productFormConfig.selectedPath[0]) {
        return productLoadChildren(productFormConfig.selectedPath[0], 2, productFormConfig.selectedPath[1] || '');
    }
}).then(function () {
    if (productFormConfig.selectedPath[1]) {
        return productLoadChildren(productFormConfig.selectedPath[1], 3, productFormConfig.selectedPath[2] || '');
    }
}).then(productUpdateCategoryId);

document.querySelectorAll('.product-category-select').forEach(function (select) {
    select.addEventListener('change', function () {
        var level = parseInt(select.getAttribute('data-level'), 10);
        productClearLevel(level + 1);
        productUpdateCategoryId();
        if (select.value && level < 3) {
            productLoadChildren(select.value, level + 1, '').then(productUpdateCategoryId);
        }
    });
});

function productUploadImage(file, type, onSuccess) {
    var formData = new FormData();
    formData.append('file', file);
    formData.append('type', type);
    fetch(productFormConfig.uploadUrl, {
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
        onSuccess(result.data.url);
    }).catch(function () {
        alert('上传请求失败');
    });
}

document.getElementById('product-cover-file').addEventListener('change', function () {
    var file = this.files && this.files[0];
    if (!file) {
        return;
    }
    productUploadImage(file, 'cover', function (url) {
        document.getElementById('product-cover-image').value = url;
        document.getElementById('product-cover-preview').src = url;
        document.getElementById('product-cover-preview-wrap').style.display = '';
    });
});

function productGalleryCount() {
    return document.querySelectorAll('#product-gallery-list .product-gallery-item').length;
}

function productAddGalleryImage(url) {
    if (productGalleryCount() >= productFormConfig.maxGallery) {
        alert('相册最多上传 10 张图片');
        return;
    }

    var item = document.createElement('div');
    item.className = 'product-gallery-item d-inline-block mr-2 mb-2 text-center';
    item.innerHTML = '<img class="img-thumbnail d-block mb-1" style="width:110px;height:82px;object-fit:cover;" alt="相册图片">' +
        '<input type="hidden" name="ProductImage[urls][]" value="">' +
        '<button type="button" class="btn btn-outline-danger btn-xs product-gallery-remove">删除</button>';
    item.querySelector('img').src = url;
    item.querySelector('input').value = url;
    item.querySelector('.product-gallery-remove').addEventListener('click', function () {
        item.remove();
    });
    document.getElementById('product-gallery-list').appendChild(item);
}

productFormConfig.galleryUrls.forEach(productAddGalleryImage);

document.getElementById('product-gallery-file').addEventListener('change', function () {
    Array.prototype.slice.call(this.files || []).forEach(function (file) {
        if (productGalleryCount() >= productFormConfig.maxGallery) {
            alert('相册最多上传 10 张图片');
            return;
        }
        productUploadImage(file, 'gallery', productAddGalleryImage);
    });
    this.value = '';
});

var summernoteUploadInput = $('<input type="file" accept="image/*" style="display:none;">').appendTo('body');
var productDescriptionEditor = $('#product-description');
productDescriptionEditor.summernote({
    height: 280,
    toolbar: [
        ['style', ['style']],
        ['font', ['bold', 'italic', 'underline', 'clear']],
        ['para', ['ul', 'ol', 'paragraph']],
        ['insert', ['link', 'picture', 'uploadProductImage']],
        ['view', ['fullscreen', 'codeview']]
    ],
    buttons: {
        uploadProductImage: function (context) {
            var ui = $.summernote.ui;
            return ui.button({
                contents: '<i class="note-icon-picture"></i>',
                tooltip: '上传图片',
                click: function () {
                    summernoteUploadInput.val('').trigger('click');
                }
            }).render();
        }
    },
    callbacks: {
        onImageUpload: function (files) {
            if (files && files[0]) {
                productUploadImage(files[0], 'gallery', function (url) {
                    productDescriptionEditor.summernote('insertImage', url);
                });
            }
        }
    }
});
summernoteUploadInput.on('change', function () {
    var file = this.files && this.files[0];
    if (!file) {
        return;
    }
    productUploadImage(file, 'gallery', function (url) {
        productDescriptionEditor.summernote('insertImage', url);
    });
});
JS);
?>
