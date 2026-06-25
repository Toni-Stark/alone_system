<?php

use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var app\modules\company\models\Product $model */
/** @var app\modules\company\models\ProductCategory[] $categories */

$layoutOptions = [
    '1x1' => '正方形',
    '2x1' => '横向两格',
    '3x1' => '横向三格',
    '1x2' => '竖向两格',
    '1x3' => '竖向三格',
];

// Build flat arrays for JS: level-1, level-2, level-3
$catData = [];
foreach (($categories ?? []) as $cat) {
    $catData[] = [
        'id'        => (int)$cat->id,
        'parent_id' => (int)$cat->parent_id,
        'level'     => (int)$cat->level,
        'name'      => (string)$cat->name,
    ];
}

// Determine current selection path from model
$selectedCatId = (int)($model->category_id ?? 0);
$selectedL1 = 0;
$selectedL2 = 0;
$selectedL3 = 0;

// Walk up the tree to find L1/L2/L3
$catIndex = [];
foreach ($catData as $c) { $catIndex[$c['id']] = $c; }
$cursor = $selectedCatId;
$path = [];
while ($cursor > 0 && isset($catIndex[$cursor])) {
    array_unshift($path, $catIndex[$cursor]);
    $cursor = $catIndex[$cursor]['parent_id'];
}
if (count($path) === 1) { $selectedL1 = $path[0]['id']; }
if (count($path) === 2) { $selectedL1 = $path[0]['id']; $selectedL2 = $path[1]['id']; }
if (count($path) === 3) { $selectedL1 = $path[0]['id']; $selectedL2 = $path[1]['id']; $selectedL3 = $path[2]['id']; }
?>

<?= Html::beginForm('', 'post', ['id' => 'product-form']) ?>
    <?= Html::activeHiddenInput($model, 'category_id', ['id' => 'product-category-id']) ?>
    <?= Html::activeHiddenInput($model, 'cover_image',  ['id' => 'product-cover-image']) ?>

    <div class="form-group">
        <label>产品分类</label>
        <div class="form-row" id="cat-row-l1">
            <div class="col-md-4 mb-2">
                <select class="form-control" id="product-cat-l1">
                    <option value="">请选择一级分类</option>
                </select>
            </div>
            <div class="col-md-4 mb-2">
                <select class="form-control" id="product-cat-l2" disabled>
                    <option value="">请先选择一级分类</option>
                </select>
            </div>
            <div class="col-md-4 mb-2" id="cat-l3-wrap" style="display:none">
                <select class="form-control" id="product-cat-l3">
                    <option value="">请选择三级分类</option>
                </select>
            </div>
        </div>
        <small class="form-text text-muted">若该分类下还有子分类，必须选到最末级。</small>
    </div>

    <div class="form-group">
        <label>产品图片</label>
        <div class="input-group">
            <input type="text" class="form-control" id="product-cover-display"
                   value="<?= Html::encode((string)($model->cover_image ?? '')) ?>"
                   placeholder="图片地址" readonly>
            <div class="input-group-append">
                <button type="button" class="btn btn-outline-secondary" id="product-cover-btn">上传</button>
            </div>
        </div>
        <input type="file" id="product-cover-file" accept="image/*" style="display:none">
        <div class="mt-2" id="product-cover-preview-wrap"
             style="<?= empty($model->cover_image) ? 'display:none' : '' ?>">
            <img src="<?= Html::encode((string)($model->cover_image ?? '')) ?>"
                 id="product-cover-preview" class="img-thumbnail"
                 style="height:120px;object-fit:cover;" alt="">
        </div>
    </div>

    <div class="form-group">
        <label for="product-layout-flag">布局类型</label>
        <?= Html::activeDropDownList($model, 'layout_flag', $layoutOptions, [
            'class' => 'form-control',
            'id'    => 'product-layout-flag',
        ]) ?>
    </div>

    <div class="form-group">
        <div class="form-check">
            <?= Html::activeCheckbox($model, 'is_top', [
                'class'   => 'form-check-input',
                'id'      => 'product-is-top',
                'label'   => false,
                'uncheck' => 0,
                'value'   => 1,
                'checked' => (int)($model->is_top ?? 0) === 1,
            ]) ?>
            <label class="form-check-label" for="product-is-top">置顶显示</label>
        </div>
    </div>

    <div class="form-group mb-0">
        <?= Html::submitButton('保存', ['class' => 'btn btn-primary']) ?>
        <?= Html::a('返回', ['index'], ['class' => 'btn btn-link']) ?>
    </div>
<?= Html::endForm() ?>

<script>
(function () {
    var ALL     = <?= Json::htmlEncode($catData) ?>;
    var INIT_L1 = <?= $selectedL1 ?>;
    var INIT_L2 = <?= $selectedL2 ?>;
    var INIT_L3 = <?= $selectedL3 ?>;

    var selL1    = document.getElementById('product-cat-l1');
    var selL2    = document.getElementById('product-cat-l2');
    var selL3    = document.getElementById('product-cat-l3');
    var l3Wrap   = document.getElementById('cat-l3-wrap');
    var hidCat   = document.getElementById('product-category-id');
    var coverBtn = document.getElementById('product-cover-btn');
    var coverFile = document.getElementById('product-cover-file');
    var coverHid = document.getElementById('product-cover-image');
    var coverDisp = document.getElementById('product-cover-display');
    var coverPrev = document.getElementById('product-cover-preview');
    var coverWrap = document.getElementById('product-cover-preview-wrap');

    function children(parentId) {
        return ALL.filter(function (c) { return c.parent_id === parentId; });
    }

    function fillSelect(sel, items, placeholder, selectedId) {
        sel.innerHTML = '<option value="">' + placeholder + '</option>';
        items.forEach(function (c) {
            var opt = document.createElement('option');
            opt.value = c.id;
            opt.textContent = c.name;
            if (c.id === selectedId) { opt.selected = true; }
            sel.appendChild(opt);
        });
    }

    function updateHidden() {
        var v = '';
        if (l3Wrap.style.display !== 'none') {
            v = selL3.value;
        } else {
            v = selL2.value;
        }
        hidCat.value = v || '';
    }

    function onL2Change(selectedL3) {
        var l2Id = parseInt(selL2.value, 10) || 0;
        var kids = children(l2Id);
        if (kids.length > 0) {
            fillSelect(selL3, kids, '请选择三级分类', selectedL3 || 0);
            l3Wrap.style.display = '';
        } else {
            l3Wrap.style.display = 'none';
            selL3.innerHTML = '<option value="">请选择三级分类</option>';
        }
        updateHidden();
    }

    function onL1Change(selectedL2, selectedL3) {
        var l1Id = parseInt(selL1.value, 10) || 0;
        var kids = children(l1Id);
        fillSelect(selL2, kids, '请选择二级分类', selectedL2 || 0);
        selL2.disabled = kids.length === 0;
        l3Wrap.style.display = 'none';
        selL3.innerHTML = '<option value="">请选择三级分类</option>';
        if (selectedL2 && kids.length > 0) {
            onL2Change(selectedL3);
        } else {
            updateHidden();
        }
    }

    // Init: populate L1, then restore selection
    fillSelect(selL1, ALL.filter(function (c) { return c.level === 1; }), '请选择一级分类', INIT_L1);
    if (INIT_L1) {
        onL1Change(INIT_L2, INIT_L3);
    }

    selL1.addEventListener('change', function () { onL1Change(0, 0); });
    selL2.addEventListener('change', function () { onL2Change(0); });
    selL3.addEventListener('change', function () { updateHidden(); });

    // Image upload
    coverBtn.addEventListener('click', function () { coverFile.click(); });
    coverFile.addEventListener('change', function () {
        var file = this.files && this.files[0];
        if (!file) { return; }
        var fd = new FormData();
        fd.append('file', file);
        fd.append('type', 'cover');
        fetch('<?= Html::encode(Url::to(['/company/upload/image'])) ?>', { method: 'POST', body: fd })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.success) { alert(data.message || '上传失败'); return; }
                coverHid.value = data.url;
                coverDisp.value = data.url;
                coverPrev.src = data.url;
                coverWrap.style.display = '';
            })
            .catch(function () { alert('上传请求失败'); });
    });
})();
</script>
