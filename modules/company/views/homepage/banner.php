<?php

use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var app\modules\company\models\HomepageBanner[] $models */
/** @var string $uploadUrl */

$this->title = 'Banner Management';

$saveUrl   = Url::to(['banner-save']);
$deleteUrl = Url::to(['banner-delete']);
$dataUrl   = Url::to(['banner-data']);
$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->csrfToken;

$statusBadge = [
    1 => ['text' => 'Active',   'class' => 'badge-success'],
    0 => ['text' => 'Inactive', 'class' => 'badge-secondary'],
];

$success = Yii::$app->session->getFlash('success');
$error   = Yii::$app->session->getFlash('error');
?>
<?php if ($success): ?>
    <div class="alert alert-success"><?= Html::encode($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= Html::encode($error) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header d-flex align-items-center">
        <h3 class="card-title mb-0">Banner List</h3>
        <div class="admin-card-actions">
            <?= Html::button('Add Banner', ['class' => 'btn btn-primary btn-sm', 'id' => 'banner-add-btn', 'type' => 'button']) ?>
        </div>
    </div>
    <div class="card-body">
        <?php if (empty($models)): ?>
            <div class="text-center text-muted py-5">
                <i class="fas fa-images fa-3x mb-3 d-block"></i>
                No banners yet. Click Add Banner to get started.
            </div>
        <?php else: ?>
            <div class="row" id="banner-cards">
                <?php foreach ($models as $model): ?>
                    <?php
                    $status = (int)$model->status;
                    $badge  = $statusBadge[$status] ?? ['text' => 'Unknown', 'class' => 'badge-secondary'];
                    $hasTitle    = !empty($model->title);
                    $hasSubtitle = !empty($model->subtitle);
                    ?>
                    <div class="col-sm-6 col-lg-4 col-xl-3 mb-3">
                        <div class="card h-100" style="border-radius:6px;overflow:hidden;">
                            <div style="position:relative;padding-top:56.25%;background:#f0f2f5;overflow:hidden;">
                                <img src="<?= Html::encode((string)$model->image) ?>"
                                     alt="Banner"
                                     style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;">
                                <span class="badge <?= Html::encode($badge['class']) ?>"
                                      style="position:absolute;top:8px;right:8px;font-size:.75rem;">
                                    <?= Html::encode($badge['text']) ?>
                                </span>
                            </div>
                            <div class="card-body px-3 py-2">
                                <?php if ($hasTitle): ?>
                                    <div class="text-truncate font-weight-bold" style="font-size:.875rem;line-height:1.4;">
                                        <?= Html::encode((string)$model->title) ?>
                                    </div>
                                <?php endif; ?>
                                <?php if ($hasSubtitle): ?>
                                    <div class="text-muted text-truncate <?= $hasTitle ? 'mt-1' : '' ?>" style="font-size:.8rem;line-height:1.4;">
                                        <?= Html::encode((string)$model->subtitle) ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (!$hasTitle && !$hasSubtitle): ?>
                                    <div class="text-muted" style="font-size:.8rem;">(No title)</div>
                                <?php endif; ?>
                                <div class="text-muted mt-2" style="font-size:.78rem;">Sort: <?= Html::encode((string)$model->sort) ?></div>
                            </div>
                            <div class="card-footer bg-white py-2 px-3 d-flex" style="gap:6px;border-top:1px solid #f0f0f0;">
                                <?= Html::button('Edit', [
                                    'type'    => 'button',
                                    'class'   => 'btn btn-outline-secondary btn-sm banner-edit-btn',
                                    'data-id' => $model->id,
                                ]) ?>
                                <?= Html::button('Delete', [
                                    'type'    => 'button',
                                    'class'   => 'btn btn-outline-secondary btn-sm banner-delete-btn',
                                    'data-id' => $model->id,
                                ]) ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add / Edit Modal -->
<div class="modal fade" id="banner-modal" tabindex="-1" role="dialog" aria-labelledby="banner-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="banner-modal-title">Add Banner</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="banner-alert" class="alert" style="display:none"></div>
                <div class="row">
                    <div class="col-md-5">
                        <div class="form-group">
                            <label>Image <span class="text-danger">*</span></label>
                            <div id="banner-upload-area"
                                 style="cursor:pointer;border:2px dashed #dee2e6;border-radius:6px;
                                        height:180px;display:flex;flex-direction:column;
                                        align-items:center;justify-content:center;overflow:hidden;
                                        position:relative;background:#fafafa;">
                                <div id="banner-upload-placeholder">
                                    <i class="fas fa-cloud-upload-alt fa-2x text-muted mb-2 d-block text-center"></i>
                                    <p class="text-muted mb-0" style="font-size:.85rem;">Click to select image</p>
                                </div>
                                <img id="banner-preview-img" src="" alt=""
                                     style="display:none;position:absolute;inset:0;width:100%;height:100%;object-fit:cover;">
                            </div>
                            <input type="file" id="banner-file-input" accept="image/*" style="display:none">
                            <input type="hidden" id="banner-image-val">
                            <small class="form-text text-muted mt-1">Recommended size: 1920×800</small>
                        </div>
                    </div>
                    <div class="col-md-7">
                        <div class="form-group">
                            <label>Title</label>
                            <input type="text" class="form-control" id="banner-title" maxlength="300" placeholder="Banner title (optional)">
                        </div>
                        <div class="form-group">
                            <label>Subtitle</label>
                            <input type="text" class="form-control" id="banner-subtitle" maxlength="500" placeholder="Subtitle text (optional)">
                        </div>
                        <div class="form-group">
                            <label>Link URL</label>
                            <input type="text" class="form-control" id="banner-link" maxlength="500" placeholder="Click target URL (optional)">
                        </div>
                        <div class="form-row">
                            <div class="form-group col-6">
                                <label>Sort Order</label>
                                <input type="number" class="form-control" id="banner-sort" value="0" step="1">
                            </div>
                            <div class="form-group col-6">
                                <label>Status</label>
                                <select class="form-control" id="banner-status">
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="banner-save-btn">Save</button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirm Modal -->
<div class="modal fade" id="banner-confirm-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">Delete this banner? This action cannot be undone.</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger btn-sm" id="banner-confirm-delete-btn">Delete</button>
            </div>
        </div>
    </div>
</div>

<?php
$cfg = Json::htmlEncode([
    'uploadUrl' => $uploadUrl,
    'saveUrl'   => $saveUrl,
    'deleteUrl' => $deleteUrl,
    'dataUrl'   => $dataUrl,
    'csrfParam' => $csrfParam,
    'csrfToken' => $csrfToken,
]);

$this->registerJs(<<<JS
(function () {
    var CFG = {$cfg};

    var currentId     = 0;
    var pendingDelId  = 0;

    var modal         = document.getElementById('banner-modal');
    var modalTitle    = document.getElementById('banner-modal-title');
    var alertBox      = document.getElementById('banner-alert');
    var uploadArea    = document.getElementById('banner-upload-area');
    var placeholder   = document.getElementById('banner-upload-placeholder');
    var previewImg    = document.getElementById('banner-preview-img');
    var fileInput     = document.getElementById('banner-file-input');
    var imageVal      = document.getElementById('banner-image-val');
    var inpTitle      = document.getElementById('banner-title');
    var inpSubtitle   = document.getElementById('banner-subtitle');
    var inpLink       = document.getElementById('banner-link');
    var inpSort       = document.getElementById('banner-sort');
    var selStatus     = document.getElementById('banner-status');
    var saveBtn       = document.getElementById('banner-save-btn');
    var confirmModal  = document.getElementById('banner-confirm-modal');
    var confirmDelBtn = document.getElementById('banner-confirm-delete-btn');

    function showAlert(msg, isErr) {
        alertBox.className = 'alert ' + (isErr ? 'alert-danger' : 'alert-success');
        alertBox.textContent = msg;
        alertBox.style.display = '';
    }

    function setImage(url) {
        imageVal.value = url || '';
        if (url) {
            previewImg.src = url;
            previewImg.style.display = '';
            placeholder.style.display = 'none';
        } else {
            previewImg.src = '';
            previewImg.style.display = 'none';
            placeholder.style.display = '';
        }
    }

    function resetModal() {
        alertBox.style.display = 'none';
        alertBox.className = 'alert';
        inpTitle.value    = '';
        inpSubtitle.value = '';
        inpLink.value     = '';
        inpSort.value     = '0';
        selStatus.value   = '1';
        setImage('');
    }

    function fillModal(data) {
        inpTitle.value    = data.title    || '';
        inpSubtitle.value = data.subtitle || '';
        inpLink.value     = data.link     || '';
        inpSort.value     = data.sort     !== undefined ? data.sort : 0;
        selStatus.value   = String(data.status !== undefined ? data.status : 1);
        setImage(data.image || '');
    }

    function uploadFile(file) {
        var fd = new FormData();
        fd.append('file', file);
        fd.append('type', 'cover');
        fetch(CFG.uploadUrl, { method: 'POST', body: fd })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.success) { showAlert(data.message || 'Upload failed', true); return; }
                setImage(data.url);
            })
            .catch(function () { showAlert('Upload request failed', true); });
    }

    uploadArea.addEventListener('click', function () { fileInput.click(); });
    fileInput.addEventListener('change', function () {
        var file = this.files && this.files[0];
        if (!file) { return; }
        uploadFile(file);
        fileInput.value = '';
    });

    uploadArea.addEventListener('dragover', function (e) {
        e.preventDefault();
        uploadArea.style.borderColor = '#6c757d';
    });
    uploadArea.addEventListener('dragleave', function () {
        uploadArea.style.borderColor = '#dee2e6';
    });
    uploadArea.addEventListener('drop', function (e) {
        e.preventDefault();
        uploadArea.style.borderColor = '#dee2e6';
        var file = e.dataTransfer.files && e.dataTransfer.files[0];
        if (file && file.type.startsWith('image/')) { uploadFile(file); }
    });

    document.getElementById('banner-add-btn').addEventListener('click', function () {
        currentId = 0;
        modalTitle.textContent = 'Add Banner';
        resetModal();
        \$(modal).modal('show');
    });

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.banner-edit-btn');
        if (!btn) { return; }
        var id = parseInt(btn.getAttribute('data-id'), 10);
        if (!id) { return; }
        currentId = id;
        modalTitle.textContent = 'Edit Banner';
        resetModal();
        \$(modal).modal('show');
        fetch(CFG.dataUrl + '?id=' + id, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (data) { fillModal(data); })
            .catch(function () { showAlert('Failed to load data', true); });
    });

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.banner-delete-btn');
        if (!btn) { return; }
        pendingDelId = parseInt(btn.getAttribute('data-id'), 10);
        \$(confirmModal).modal('show');
    });

    confirmDelBtn.addEventListener('click', function () {
        if (!pendingDelId) { return; }
        var body = new URLSearchParams();
        body.append(CFG.csrfParam, CFG.csrfToken);
        body.append('id', pendingDelId);
        fetch(CFG.deleteUrl, {
            method:  'POST',
            headers: {
                'Content-Type':     'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-Token':     CFG.csrfToken,
            },
            body: body.toString(),
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            \$(confirmModal).modal('hide');
            if (data.success) { window.location.reload(); }
            else { alert(data.message || 'Delete failed'); }
        })
        .catch(function () { alert('Request failed'); });
    });

    saveBtn.addEventListener('click', function () {
        alertBox.style.display = 'none';
        var body = new URLSearchParams();
        body.append(CFG.csrfParam, CFG.csrfToken);
        body.append('id', currentId);
        body.append('HomepageBanner[image]',    imageVal.value);
        body.append('HomepageBanner[title]',    inpTitle.value);
        body.append('HomepageBanner[subtitle]', inpSubtitle.value);
        body.append('HomepageBanner[link]',     inpLink.value);
        body.append('HomepageBanner[sort]',     inpSort.value);
        body.append('HomepageBanner[status]',   selStatus.value);

        fetch(CFG.saveUrl, {
            method:  'POST',
            headers: {
                'Content-Type':     'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-Token':     CFG.csrfToken,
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
})();
JS);
?>
