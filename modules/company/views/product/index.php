<?php

use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\widgets\LinkPager;

$uploadUrl  = Url::to(['/company/upload/image']);
$createUrl  = Url::to(['create']);
$updateUrl  = Url::to(['update']);
$dataUrl    = Url::to(['data']);

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array $categories */

$this->title = 'Product List';

$categoryValue = static function ($category, string $key, $default = null) {
    if (is_array($category)) {
        return $category[$key] ?? $default;
    }

    return $category->{$key} ?? $default;
};

$categoryMap = [];
foreach (($categories ?? []) as $category) {
    $id = (int)$categoryValue($category, 'id', 0);
    if ($id <= 0) {
        continue;
    }

    $categoryMap[$id] = [
        'id'        => $id,
        'parent_id' => (int)$categoryValue($category, 'parent_id', 0),
        'name'      => (string)$categoryValue($category, 'name', ''),
        'level'     => (int)$categoryValue($category, 'level', 1),
    ];
}

$catData = array_values($categoryMap);

$categoryFullPath = static function (int $categoryId) use (&$categoryFullPath, $categoryMap): string {
    if ($categoryId <= 0 || !isset($categoryMap[$categoryId])) {
        return '-';
    }

    $current = $categoryMap[$categoryId];
    $parent  = (int)$current['parent_id'];
    if ($parent <= 0 || !isset($categoryMap[$parent])) {
        return $current['name'];
    }

    return $categoryFullPath($parent) . ' / ' . $current['name'];
};

$categoryOptions = ['' => 'All Categories'];
foreach ($categoryMap as $id => $category) {
    $categoryOptions[$id] = $categoryFullPath((int)$id);
}

$filterCategory = (string)Yii::$app->request->get('category_id', '');
$filterStatus   = (string)Yii::$app->request->get('status', '');
$filterKeyword  = (string)Yii::$app->request->get('keyword', '');

$statusOptions = ['' => 'All Status', '1' => 'Listed', '0' => 'Unlisted'];
$statusBadge   = [
    1 => ['text' => 'Listed',   'class' => 'badge-success'],
    0 => ['text' => 'Unlisted', 'class' => 'badge-secondary'],
];

$models  = $dataProvider->getModels();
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
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title mb-0">Product List</h3>
            </div>
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-3" style="gap:6px;">
                    <?= Html::beginForm(['index'], 'get', ['class' => 'd-flex align-items-center', 'style' => 'gap:6px;flex-wrap:nowrap;']) ?>
                        <?= Html::hiddenInput('category_id', $filterCategory, ['id' => 'filter-category-id']) ?>
                        <select class="form-control form-control-sm" id="filter-cat-l1" style="width:120px;">
                            <option value="">Level 1</option>
                        </select>
                        <select class="form-control form-control-sm" id="filter-cat-l2" style="width:120px;" disabled>
                            <option value="">Level 2</option>
                        </select>
                        <select class="form-control form-control-sm" id="filter-cat-l3" style="width:110px;display:none;">
                            <option value="">Level 3</option>
                        </select>
                        <?= Html::dropDownList('status', $filterStatus, $statusOptions, [
                            'class' => 'form-control form-control-sm',
                            'style' => 'width:100px;',
                        ]) ?>
                        <?= Html::textInput('keyword', $filterKeyword, [
                            'class'       => 'form-control form-control-sm',
                            'placeholder' => 'Keyword',
                            'style'       => 'width:140px;',
                        ]) ?>
                        <?= Html::submitButton('Filter', ['class' => 'btn btn-secondary btn-sm', 'style' => 'white-space:nowrap;']) ?>
                        <?= Html::a('Reset', ['index'], ['class' => 'btn btn-outline-secondary btn-sm', 'style' => 'white-space:nowrap;']) ?>
                    <?= Html::endForm() ?>
                    <div class="d-flex align-items-center" style="gap:6px;flex-shrink:0;">
                        <?= Html::button('List', ['class' => 'btn btn-outline-secondary btn-sm', 'id' => 'product-on-shelf', 'type' => 'button']) ?>
                        <?= Html::button('Unlist', ['class' => 'btn btn-outline-secondary btn-sm', 'id' => 'product-off-shelf', 'type' => 'button']) ?>
                        <?= Html::button('Delete', ['class' => 'btn btn-outline-secondary btn-sm', 'id' => 'product-delete', 'type' => 'button']) ?>
                        <?= Html::button('Add Product', ['class' => 'btn btn-primary btn-sm', 'id' => 'pm-add-btn', 'type' => 'button']) ?>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-sm mb-0">
                        <thead>
                        <tr>
                            <th style="width:42px;"></th>
                            <th style="width:90px;">Cover</th>
                            <th>Category</th>
                            <th style="width:80px;">Status</th>
                            <th style="width:80px;">Sort</th>
                            <th style="width:150px;">Created</th>
                            <th style="width:140px;">Actions</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($models)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-3">No products found.</td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($models as $product): ?>
                            <?php
                            $status = (int)$product->status;
                            $badge  = $statusBadge[$status] ?? ['text' => 'Unknown', 'class' => 'badge-secondary'];
                            ?>
                            <tr>
                                <td class="text-center align-middle">
                                    <input type="checkbox" class="product-row-checkbox" value="<?= Html::encode((string)$product->id) ?>" aria-label="Select product">
                                </td>
                                <td>
                                    <?php if (!empty($product->cover_image)): ?>
                                        <?= Html::img((string)$product->cover_image, [
                                            'alt'   => Html::encode((string)$product->name),
                                            'class' => 'img-thumbnail',
                                            'style' => 'width:70px;height:52px;object-fit:cover;',
                                        ]) ?>
                                    <?php else: ?>
                                        <span class="text-muted">No image</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= Html::encode($categoryFullPath((int)$product->category_id)) ?></td>
                                <td>
                                    <span class="badge <?= Html::encode($badge['class']) ?>">
                                        <?= Html::encode($badge['text']) ?>
                                    </span>
                                </td>
                                <td><?= Html::encode((string)$product->sort) ?></td>
                                <td><?= Html::encode(date('Y-m-d H:i', (int)$product->created_at)) ?></td>
                                <td>
                                    <?= Html::button('Edit', ['class' => 'btn btn-outline-secondary btn-sm pm-edit-btn', 'type' => 'button', 'data-id' => $product->id]) ?>
                                    <?= Html::beginForm(['delete'], 'post', [
                                        'class'    => 'd-inline',
                                        'onsubmit' => "return confirm('Delete this product? This cannot be undone.');",
                                    ]) ?>
                                        <?= Html::hiddenInput('id', (string)$product->id) ?>
                                        <?= Html::submitButton('Delete', ['class' => 'btn btn-outline-danger btn-sm']) ?>
                                    <?= Html::endForm() ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    <?= LinkPager::widget(['pagination' => $dataProvider->pagination]) ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$batchUrl  = Url::to(['batch']);
$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->csrfToken;

$filterInitCatId = (int)$filterCategory;
$filterCatData   = Json::htmlEncode($catData);
$batchUrlEncoded = Html::encode($batchUrl);
$csrfTokenEnc    = Html::encode($csrfToken);

$this->registerJs(<<<JS
// ── 筛选栏分类级联 ──────────────────────────────────────────
(function () {
    var CAT    = {$filterCatData};
    var INIT   = {$filterInitCatId};
    var fL1    = document.getElementById('filter-cat-l1');
    var fL2    = document.getElementById('filter-cat-l2');
    var fL3    = document.getElementById('filter-cat-l3');
    var fL3W   = fL3;
    var fHid   = document.getElementById('filter-category-id');

    function kids(pid) { return CAT.filter(function(c){ return c.parent_id === pid; }); }
    function fill(sel, items, ph, selId) {
        sel.innerHTML = '<option value="">' + ph + '</option>';
        items.forEach(function(c) {
            var o = document.createElement('option');
            o.value = c.id; o.textContent = c.name;
            if (c.id === selId) { o.selected = true; }
            sel.appendChild(o);
        });
    }
    function syncHid() {
        fHid.value = (fL3W.style.display !== 'none' ? fL3.value : fL2.value) || '';
    }
    function changeL2(l3Id) {
        var l2 = parseInt(fL2.value, 10) || 0;
        var ch = kids(l2);
        if (ch.length > 0) { fill(fL3, ch, 'Level 3', l3Id || 0); fL3W.style.display = ''; }
        else { fL3W.style.display = 'none'; fL3.innerHTML = '<option value="">Level 3</option>'; }
        syncHid();
    }
    function changeL1(l2Id, l3Id) {
        var l1 = parseInt(fL1.value, 10) || 0;
        var ch = kids(l1);
        fill(fL2, ch, 'Level 2', l2Id || 0);
        fL2.disabled = ch.length === 0;
        fL3W.style.display = 'none';
        if (l2Id && ch.length > 0) { changeL2(l3Id); } else { syncHid(); }
    }
    function init(catId) {
        var idx = {}; CAT.forEach(function(c){ idx[c.id]=c; });
        var path = []; var cur = catId;
        while (cur > 0 && idx[cur]) { path.unshift(idx[cur]); cur = idx[cur].parent_id; }
        var l1 = path.length>=1?path[0].id:0, l2 = path.length>=2?path[1].id:0, l3 = path.length>=3?path[2].id:0;
        fill(fL1, CAT.filter(function(c){ return c.level===1; }), 'Level 1', l1);
        if (l1) { changeL1(l2, l3); } else { fL2.disabled = true; fL3W.style.display='none'; }
    }
    init(INIT);
    fL1.addEventListener('change', function(){ changeL1(0,0); });
    fL2.addEventListener('change', function(){ changeL2(0); });
    fL3.addEventListener('change', function(){ syncHid(); });
})();

// ── 上架 / 下架 / 删除 直接操作按钮 ─────────────────────────
(function () {
    var BATCH_URL   = '{$batchUrlEncoded}';
    var CSRF_TOKEN  = '{$csrfTokenEnc}';

    function checkedIds() {
        return Array.prototype.slice.call(document.querySelectorAll('.product-row-checkbox:checked'))
            .map(function(cb){ return parseInt(cb.value, 10); });
    }

    function doAction(action, confirmMsg) {
        var ids = checkedIds();
        if (ids.length === 0) { alert('Please select at least one product'); return; }
        if (confirmMsg && !confirm(confirmMsg)) { return; }
        fetch(BATCH_URL, {
            method:  'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF_TOKEN },
            body:    JSON.stringify({ ids: ids, action: action })
        }).then(function(r){ return r.json().then(function(d){ return {ok:r.ok,data:d}; }); })
        .then(function(res){
            if (!res.ok || !res.data.success) { alert(res.data.message || 'Operation failed'); return; }
            window.location.reload();
        }).catch(function(){ alert('Request failed'); });
    }

    document.getElementById('product-on-shelf').addEventListener('click',  function(){ doAction('on_shelf', null); });
    document.getElementById('product-off-shelf').addEventListener('click', function(){ doAction('off_shelf', null); });
    document.getElementById('product-delete').addEventListener('click',    function(){ doAction('delete', 'Delete selected products? This cannot be undone.'); });
})();
JS);

$pmCatData   = Json::htmlEncode($catData);
$pmCreateUrl = Html::encode($createUrl);
$pmUpdateUrl = Html::encode($updateUrl);
$pmDataUrl   = Html::encode($dataUrl);
$pmUploadUrl = Html::encode($uploadUrl);
$pmCsrfParam = Html::encode($csrfParam);
$pmCsrfToken = Html::encode($csrfToken);
?>

<!-- 产品新增/编辑弹窗 -->
<div class="modal fade" id="pm-modal" tabindex="-1" role="dialog" aria-labelledby="pm-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="pm-modal-title">Add Product</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="pm-alert" class="alert" style="display:none"></div>
                <div class="form-group">
                    <label>Category</label>
                    <div class="form-row">
                        <div class="col-md-4 mb-2">
                            <select class="form-control" id="pm-cat-l1">
                                <option value="">Select Level 1</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-2">
                            <select class="form-control" id="pm-cat-l2" disabled>
                                <option value="">Select Level 1 first</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-2" id="pm-cat-l3-wrap" style="display:none">
                            <select class="form-control" id="pm-cat-l3">
                                <option value="">Select Level 3</option>
                            </select>
                        </div>
                    </div>
                    <input type="hidden" id="pm-category-id">
                    <small class="form-text text-muted">If sub-categories exist, select down to the deepest level.</small>
                </div>
                <div class="form-group">
                    <label>Product Image</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="pm-cover-display" placeholder="Image URL" readonly>
                        <div class="input-group-append">
                            <button type="button" class="btn btn-outline-secondary" id="pm-cover-btn">Upload</button>
                        </div>
                    </div>
                    <input type="file" id="pm-cover-file" accept="image/*" style="display:none">
                    <input type="hidden" id="pm-cover-image">
                    <div class="mt-2" id="pm-cover-preview-wrap" style="display:none">
                        <img src="" id="pm-cover-preview" class="img-thumbnail" style="height:120px;object-fit:cover;" alt="">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="pm-save-btn">Save</button>
            </div>
        </div>
    </div>
</div>

<?php $this->registerJs(<<<JS
(function () {
    var CAT_DATA   = {$pmCatData};
    var CREATE_URL = '{$pmCreateUrl}';
    var UPDATE_URL = '{$pmUpdateUrl}';
    var DATA_URL   = '{$pmDataUrl}';
    var UPLOAD_URL = '{$pmUploadUrl}';
    var CSRF_PARAM = '{$pmCsrfParam}';
    var CSRF_TOKEN = '{$pmCsrfToken}';

    var currentId = 0;

    var modal      = document.getElementById('pm-modal');
    var modalTitle = document.getElementById('pm-modal-title');
    var alertBox   = document.getElementById('pm-alert');
    var selL1      = document.getElementById('pm-cat-l1');
    var selL2      = document.getElementById('pm-cat-l2');
    var selL3      = document.getElementById('pm-cat-l3');
    var l3Wrap     = document.getElementById('pm-cat-l3-wrap');
    var hidCat     = document.getElementById('pm-category-id');
    var coverBtn   = document.getElementById('pm-cover-btn');
    var coverFile  = document.getElementById('pm-cover-file');
    var coverHid   = document.getElementById('pm-cover-image');
    var coverDisp  = document.getElementById('pm-cover-display');
    var coverPrev  = document.getElementById('pm-cover-preview');
    var coverWrap  = document.getElementById('pm-cover-preview-wrap');
    var saveBtn    = document.getElementById('pm-save-btn');

    function catChildren(parentId) {
        return CAT_DATA.filter(function (c) { return c.parent_id === parentId; });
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
        if (l3Wrap.style.display !== 'none') {
            hidCat.value = selL3.value || '';
        } else {
            hidCat.value = selL2.value || '';
        }
    }

    function onL2Change(selL3Id) {
        var l2Id = parseInt(selL2.value, 10) || 0;
        var kids = catChildren(l2Id);
        if (kids.length > 0) {
            fillSelect(selL3, kids, 'Select Level 3', selL3Id || 0);
            l3Wrap.style.display = '';
        } else {
            l3Wrap.style.display = 'none';
            selL3.innerHTML = '<option value="">Select Level 3</option>';
        }
        updateHidden();
    }

    function onL1Change(selL2Id, selL3Id) {
        var l1Id = parseInt(selL1.value, 10) || 0;
        var kids = catChildren(l1Id);
        fillSelect(selL2, kids, 'Select Level 2', selL2Id || 0);
        selL2.disabled = kids.length === 0;
        l3Wrap.style.display = 'none';
        selL3.innerHTML = '<option value="">Select Level 3</option>';
        if (selL2Id && kids.length > 0) {
            onL2Change(selL3Id);
        } else {
            updateHidden();
        }
    }

    function initCategory(catId) {
        var idx = {};
        CAT_DATA.forEach(function (c) { idx[c.id] = c; });
        var path = [];
        var cur  = catId;
        while (cur > 0 && idx[cur]) {
            path.unshift(idx[cur]);
            cur = idx[cur].parent_id;
        }
        var l1 = path.length >= 1 ? path[0].id : 0;
        var l2 = path.length >= 2 ? path[1].id : 0;
        var l3 = path.length >= 3 ? path[2].id : 0;
        fillSelect(selL1, CAT_DATA.filter(function (c) { return c.level === 1; }), 'Select Level 1', l1);
        if (l1) {
            onL1Change(l2, l3);
        } else {
            fillSelect(selL2, [], 'Select Level 1 first', 0);
            selL2.disabled = true;
            l3Wrap.style.display = 'none';
            hidCat.value = '';
        }
    }

    function resetModal() {
        alertBox.style.display = 'none';
        alertBox.className = 'alert';
        coverDisp.value = '';
        coverHid.value  = '';
        coverPrev.src   = '';
        coverWrap.style.display = 'none';
        initCategory(0);
    }

    function fillModal(data) {
        coverHid.value  = data.cover_image || '';
        coverDisp.value = data.cover_image || '';
        if (data.cover_image) {
            coverPrev.src = data.cover_image;
            coverWrap.style.display = '';
        } else {
            coverPrev.src = '';
            coverWrap.style.display = 'none';
        }
        initCategory(parseInt(data.category_id, 10) || 0);
    }

    function showAlert(msg, isError) {
        alertBox.className = 'alert ' + (isError ? 'alert-danger' : 'alert-success');
        alertBox.textContent = msg;
        alertBox.style.display = '';
    }

    // 新增按钮
    document.getElementById('pm-add-btn').addEventListener('click', function () {
        currentId = 0;
        modalTitle.textContent = 'Add Product';
        resetModal();
        \$(modal).modal('show');
    });

    // 编辑按钮（事件委托）
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.pm-edit-btn');
        if (!btn) { return; }
        var id = parseInt(btn.getAttribute('data-id'), 10);
        if (!id) { return; }
        currentId = id;
        modalTitle.textContent = 'Edit Product';
        resetModal();
        \$(modal).modal('show');

        fetch(DATA_URL + '?id=' + id, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (data) { fillModal(data); })
            .catch(function () { showAlert('Failed to load product data', true); });
    });

    // 保存按钮
    saveBtn.addEventListener('click', function () {
        alertBox.style.display = 'none';
        var body = new URLSearchParams();
        body.append(CSRF_PARAM, CSRF_TOKEN);
        body.append('Product[category_id]', hidCat.value);
        body.append('Product[cover_image]',  coverHid.value);

        var url = currentId > 0 ? UPDATE_URL + '?id=' + currentId : CREATE_URL;

        fetch(url, {
            method:  'POST',
            headers: {
                'Content-Type':     'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-Token':     CSRF_TOKEN,
            },
            body: body.toString(),
        })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.success) {
                    \$(modal).modal('hide');
                    window.location.reload();
                } else {
                    showAlert(data.message || 'Save failed', true);
                }
            })
            .catch(function () { showAlert('Request failed, please retry', true); });
    });

    // 图片上传
    coverBtn.addEventListener('click', function () { coverFile.click(); });
    coverFile.addEventListener('change', function () {
        var file = this.files && this.files[0];
        if (!file) { return; }
        var fd = new FormData();
        fd.append('file', file);
        fd.append('type', 'cover');
        fetch(UPLOAD_URL, {
            method:  'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body:    fd,
        })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.success) { showAlert(data.message || 'Upload failed', true); return; }
                coverHid.value  = data.url;
                coverDisp.value = data.url;
                coverPrev.src   = data.url;
                coverWrap.style.display = '';
            })
            .catch(function () { showAlert('Upload request failed', true); });
        coverFile.value = '';
    });

    // 分类联动事件
    selL1.addEventListener('change', function () { onL1Change(0, 0); });
    selL2.addEventListener('change', function () { onL2Change(0); });
    selL3.addEventListener('change', function () { updateHidden(); });
})();
JS); ?>
