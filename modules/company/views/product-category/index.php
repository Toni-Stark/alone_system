<?php

use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var array $tree */
/** @var array $categories */

$this->title = 'Product Categories';

$uploadUrl  = Url::to(['/company/upload/image']);
$createUrl  = Url::to(['create']);
$updateUrl  = Url::to(['update']);
$dataUrl    = Url::to(['data']);
$csrfParam  = Yii::$app->request->csrfParam;
$csrfToken  = Yii::$app->request->csrfToken;

$value = static function ($node, string $key, $default = null) {
    if (is_array($node)) {
        return $node[$key] ?? $default;
    }
    return $node->{$key} ?? $default;
};

// 构建 parentOptions 供弹窗选择（level 1/2）
$parentOptions = [0 => 'Top Level (Level 1)'];
foreach (($categories ?? []) as $cat) {
    $id    = (int)$value($cat, 'id', 0);
    $level = (int)$value($cat, 'level', 1);
    $name  = (string)$value($cat, 'name', '');
    if ($id === 0) {
        continue;
    }
    $prefix = $level === 2 ? '— ' : '';
    $parentOptions[$id] = $prefix . $name;
}

$statusLabels = [
    0 => ['text' => 'Disabled', 'class' => 'badge-secondary'],
    1 => ['text' => 'Enabled',  'class' => 'badge-success'],
];

$renderTree = static function (array $nodes, int $depth = 0) use (&$renderTree, $value, $statusLabels): string {
    $html = '<ul class="pct-tree pct-level-' . $depth . '">';

    foreach ($nodes as $index => $node) {
        $id       = (int)$value($node, 'id', 0);
        $name     = (string)$value($node, 'name', '');
        $level    = (int)$value($node, 'level', $depth + 1);
        $sort     = (int)$value($node, 'sort', 0);
        $status   = (int)$value($node, 'status', 0);
        $image    = (string)$value($node, 'image', '');
        $children = (array)$value($node, 'children', []);
        $badge    = $statusLabels[$status] ?? ['text' => 'Unknown', 'class' => 'badge-secondary'];
        $colId    = 'pct-children-' . $depth . '-' . $index . '-' . $id;

        $html .= '<li class="pct-node">';
        $html .= '<div class="pct-row">';

        // 折叠按钮
        if (!empty($children)) {
            $html .= Html::button('<i class="fas fa-chevron-down"></i>', [
                'type'          => 'button',
                'class'         => 'btn btn-link btn-sm pct-toggle',
                'data-target'   => '#' . $colId,
                'aria-expanded' => 'true',
            ]);
        } else {
            $html .= '<span class="pct-toggle-placeholder"></span>';
        }

        // 缩略图（只有有图时才显示）
        if ($image !== '') {
            $html .= '<img src="' . Html::encode($image) . '" class="pct-thumb" alt="">';
        } else {
            $html .= '<span class="pct-thumb-empty"></span>';
        }

        $html .= '<span class="pct-name">' . Html::encode($name) . '</span>';
        $html .= '<span class="text-muted pct-meta">L' . Html::encode((string)$level) . ' · Sort: ' . Html::encode((string)$sort) . '</span>';
        $html .= '<span class="badge ' . Html::encode($badge['class']) . '">' . Html::encode($badge['text']) . '</span>';

        $html .= '<span class="pct-actions">';
        $html .= Html::button('Edit', [
            'type'    => 'button',
            'class'   => 'btn btn-outline-secondary btn-sm pct-edit-btn',
            'data-id' => $id,
        ]);
        $html .= Html::beginForm(['delete'], 'post', [
            'class'    => 'd-inline',
            'onsubmit' => "return confirm('Delete this category? This cannot be undone.');",
        ]);
        $html .= Html::hiddenInput('id', (string)$id);
        $html .= Html::submitButton('Delete', ['class' => 'btn btn-outline-secondary btn-sm']);
        $html .= Html::endForm();
        $html .= '</span>';

        $html .= '</div>';

        if (!empty($children)) {
            $html .= '<div id="' . Html::encode($colId) . '" class="pct-children">';
            $html .= $renderTree($children, $depth + 1);
            $html .= '</div>';
        }

        $html .= '</li>';
    }

    $html .= '</ul>';
    return $html;
};

$success = Yii::$app->session->getFlash('success');
$error   = Yii::$app->session->getFlash('error');
?>
<?php if ($success): ?>
    <div class="alert alert-success"><?= Html::encode($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= Html::encode($error) ?></div>
<?php endif; ?>

<style>
.pct-tree { list-style: none; margin: 0; padding: 0; }
.pct-tree .pct-tree { padding-left: 1.5rem; margin-top: .25rem; }
.pct-node { margin-bottom: .25rem; }
.pct-row {
    display: flex; align-items: center; gap: .5rem;
    padding: .4rem .75rem;
    border: 1px solid #e9ecef;
    border-radius: 4px;
    background: #fff;
}
.pct-row:hover { background: #f8f9fa; }
.pct-toggle, .pct-toggle-placeholder { flex: 0 0 24px; width: 24px; height: 24px; padding: 0; }
.pct-thumb { width: 36px; height: 28px; object-fit: cover; border-radius: 3px; flex-shrink: 0; }
.pct-thumb-empty { width: 36px; flex-shrink: 0; }
.pct-name { flex: 1 1 auto; font-weight: 500; min-width: 80px; }
.pct-meta { font-size: .8rem; white-space: nowrap; }
.pct-actions { display: inline-flex; gap: .35rem; flex-shrink: 0; }
.pct-children.is-collapsed { display: none; }
.pct-toggle.is-collapsed .fas { transform: rotate(-90deg); }
</style>

<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header d-flex align-items-center">
                <h3 class="card-title mb-0">Product Categories</h3>
                <div class="admin-card-actions">
                    <?= Html::button('Add Category', ['class' => 'btn btn-primary btn-sm', 'id' => 'pct-add-btn', 'type' => 'button']) ?>
                </div>
            </div>
            <div class="card-body p-2">
                <?php if (empty($tree)): ?>
                    <div class="text-center text-muted py-4">No categories yet. Click Add Category to get started.</div>
                <?php else: ?>
                    <?= $renderTree($tree) ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- 新增/编辑弹窗 -->
<div class="modal fade" id="pct-modal" tabindex="-1" role="dialog" aria-labelledby="pct-modal-title" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="pct-modal-title">Add Category</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="pct-alert" class="alert" style="display:none"></div>

                <div class="form-group">
                    <label>Parent Category</label>
                    <select class="form-control" id="pct-parent-id">
                        <?php foreach ($parentOptions as $optId => $optName): ?>
                            <option value="<?= Html::encode((string)$optId) ?>"><?= Html::encode($optName) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Category Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="pct-name" maxlength="200" placeholder="Enter category name">
                </div>

                <div class="form-group">
                    <label>Category Image <small class="text-muted">(required for sub-categories)</small></label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="pct-image-display" placeholder="Image URL" readonly>
                        <div class="input-group-append">
                            <button type="button" class="btn btn-outline-secondary" id="pct-upload-btn">Upload</button>
                        </div>
                    </div>
                    <input type="hidden" id="pct-image">
                    <input type="file" id="pct-upload-file" accept="image/*" style="display:none">
                    <div class="mt-2" id="pct-preview-wrap" style="display:none">
                        <img src="" id="pct-preview" class="img-thumbnail" style="height:80px;object-fit:cover;" alt="">
                    </div>
                </div>

                <input type="hidden" id="pct-full-width" value="0">
                <div class="form-row">
                    <div class="form-group col-6">
                        <label>Sort Order</label>
                        <input type="number" class="form-control" id="pct-sort" value="0" step="1">
                    </div>
                    <div class="form-group col-6">
                        <label>Status</label>
                        <select class="form-control" id="pct-status">
                            <option value="1">Enabled</option>
                            <option value="0">Disabled</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="pct-save-btn">Save</button>
            </div>
        </div>
    </div>
</div>

<?php
$parentOptionsJson = Json::htmlEncode($parentOptions);
$uploadUrlEnc  = Html::encode($uploadUrl);
$createUrlEnc  = Html::encode($createUrl);
$updateUrlEnc  = Html::encode($updateUrl);
$dataUrlEnc    = Html::encode($dataUrl);
$csrfParamEnc  = Html::encode($csrfParam);
$csrfTokenEnc  = Html::encode($csrfToken);

$this->registerJs(<<<JS
// ── 折叠树 ──────────────────────────────────────────────────
document.querySelectorAll('.pct-toggle').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var target = document.querySelector(btn.getAttribute('data-target'));
        if (!target) { return; }
        var collapsed = target.classList.toggle('is-collapsed');
        btn.classList.toggle('is-collapsed', collapsed);
        btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
    });
});

// ── 弹窗管理 ─────────────────────────────────────────────────
(function () {
    var UPLOAD_URL  = '{$uploadUrlEnc}';
    var CREATE_URL  = '{$createUrlEnc}';
    var UPDATE_URL  = '{$updateUrlEnc}';
    var DATA_URL    = '{$dataUrlEnc}';
    var CSRF_PARAM  = '{$csrfParamEnc}';
    var CSRF_TOKEN  = '{$csrfTokenEnc}';

    var currentId = 0;
    var modal      = document.getElementById('pct-modal');
    var modalTitle = document.getElementById('pct-modal-title');
    var alertBox   = document.getElementById('pct-alert');
    var selParent  = document.getElementById('pct-parent-id');
    var inpName    = document.getElementById('pct-name');
    var inpImageH  = document.getElementById('pct-image');
    var inpImageD  = document.getElementById('pct-image-display');
    var inpSort    = document.getElementById('pct-sort');
    var selStatus  = document.getElementById('pct-status');
    var uploadBtn  = document.getElementById('pct-upload-btn');
    var uploadFile = document.getElementById('pct-upload-file');
    var previewWrap= document.getElementById('pct-preview-wrap');
    var previewImg = document.getElementById('pct-preview');
    var saveBtn    = document.getElementById('pct-save-btn');

    function showAlert(msg, isErr) {
        alertBox.className = 'alert ' + (isErr ? 'alert-danger' : 'alert-success');
        alertBox.textContent = msg;
        alertBox.style.display = '';
    }

    function setImage(url) {
        inpImageH.value  = url || '';
        inpImageD.value  = url || '';
        if (url) { previewImg.src = url; previewWrap.style.display = ''; }
        else     { previewImg.src = ''; previewWrap.style.display = 'none'; }
    }

    function resetModal() {
        alertBox.style.display = 'none';
        alertBox.className = 'alert';
        selParent.value   = '0';
        inpName.value     = '';
        inpSort.value     = '0';
        selStatus.value   = '1';
        setImage('');
    }

    function fillModal(data) {
        selParent.value   = String(data.parent_id || 0);
        inpName.value     = data.name || '';
        inpSort.value     = data.sort || 0;
        selStatus.value   = String(data.status !== undefined ? data.status : 1);
        setImage(data.image || '');
    }

    // 新增按钮
    document.getElementById('pct-add-btn').addEventListener('click', function () {
        currentId = 0;
        modalTitle.textContent = 'Add Category';
        resetModal();
        \$(modal).modal('show');
    });

    // 编辑按钮（事件委托）
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.pct-edit-btn');
        if (!btn) { return; }
        var id = parseInt(btn.getAttribute('data-id'), 10);
        if (!id) { return; }
        currentId = id;
        modalTitle.textContent = 'Edit Category';
        resetModal();
        \$(modal).modal('show');
        fetch(DATA_URL + '?id=' + id, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (data) { fillModal(data); })
            .catch(function () { showAlert('Failed to load data', true); });
    });

    // 保存按钮
    saveBtn.addEventListener('click', function () {
        alertBox.style.display = 'none';
        var body = new URLSearchParams();
        body.append(CSRF_PARAM, CSRF_TOKEN);
        body.append('ProductCategory[parent_id]',     selParent.value);
        body.append('ProductCategory[name]',           inpName.value);
        body.append('ProductCategory[image]',          inpImageH.value);
        body.append('ProductCategory[sort]',           inpSort.value);
        body.append('ProductCategory[status]',         selStatus.value);
        body.append('ProductCategory[full_width]',     0);
        body.append('ProductCategory[panel_columns]',  4);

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
            if (data.success) { \$(modal).modal('hide'); window.location.reload(); }
            else { showAlert(data.message || 'Save failed', true); }
        })
        .catch(function () { showAlert('Request failed, please retry', true); });
    });

    // 图片上传
    uploadBtn.addEventListener('click', function () { uploadFile.click(); });
    uploadFile.addEventListener('change', function () {
        var file = this.files && this.files[0];
        if (!file) { return; }
        var fd = new FormData();
        fd.append('file', file);
        fd.append('type', 'cover');
        fetch(UPLOAD_URL, { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest' }, body: fd })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.success) { showAlert(data.message || 'Upload failed', true); return; }
                setImage(data.url);
            })
            .catch(function () { showAlert('Upload request failed', true); });
        uploadFile.value = '';
    });
})();
JS);
?>
