<?php

use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\widgets\LinkPager;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Client Cases';

$createUrl = Url::to(['create']);
$updateUrl = Url::to(['update']);
$dataUrl   = Url::to(['data']);
$uploadUrl = Url::to(['/company/upload/image']);
$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->csrfToken;

$filterKeyword = (string)Yii::$app->request->get('keyword', '');
$filterStatus  = (string)Yii::$app->request->get('status', '');

$statusOptions = ['' => 'All Status', '1' => 'Visible', '0' => 'Hidden'];
$statusBadge   = [
    1 => ['text' => 'Visible', 'class' => 'badge-success'],
    0 => ['text' => 'Hidden',  'class' => 'badge-secondary'],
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

<div class="card">
    <div class="card-header">
        <div class="d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center" style="gap:.5rem;">
                <?= Html::beginForm(['index'], 'get', ['class' => 'd-flex align-items-center', 'style' => 'gap:.5rem;']) ?>
                    <?= Html::textInput('keyword', $filterKeyword, [
                        'class'       => 'form-control form-control-sm',
                        'placeholder' => 'Case title',
                        'style'       => 'width:180px;',
                    ]) ?>
                    <?= Html::dropDownList('status', $filterStatus, $statusOptions, [
                        'class' => 'form-control form-control-sm',
                        'style' => 'width:120px;',
                    ]) ?>
                    <?= Html::submitButton('Filter', ['class' => 'btn btn-secondary btn-sm']) ?>
                    <?= Html::a('Reset', ['index'], ['class' => 'btn btn-link btn-sm']) ?>
                <?= Html::endForm() ?>
            </div>
            <?= Html::button('<i class="fas fa-plus mr-1"></i>Add Case', [
                'class' => 'btn btn-primary btn-sm',
                'id'    => 'cc-add-btn',
                'type'  => 'button',
            ]) ?>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-sm mb-0">
                <thead>
                <tr>
                    <th style="width:60px;">ID</th>
                    <th style="width:90px;">Image</th>
                    <th>Title</th>
                    <th style="width:70px;">Sort</th>
                    <th style="width:70px;">Pinned</th>
                    <th style="width:80px;">Status</th>
                    <th style="width:120px;">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php if (empty($models)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-3">No cases found.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($models as $case): ?>
                    <?php $badge = $statusBadge[(int)$case->status] ?? ['text' => 'Unknown', 'class' => 'badge-secondary']; ?>
                    <tr>
                        <td><?= Html::encode((string)$case->id) ?></td>
                        <td>
                            <?php if ($case->image): ?>
                                <img src="<?= Html::encode($case->image) ?>"
                                     style="height:40px;max-width:80px;object-fit:cover;border-radius:3px;" alt="">
                            <?php endif; ?>
                        </td>
                        <td><?= Html::encode((string)$case->title) ?></td>
                        <td><?= Html::encode((string)$case->sort) ?></td>
                        <td><?= $case->is_top ? '<span class="badge badge-warning">Pinned</span>' : '' ?></td>
                        <td><span class="badge <?= Html::encode($badge['class']) ?>"><?= Html::encode($badge['text']) ?></span></td>
                        <td>
                            <?= Html::button('Edit', [
                                'type'    => 'button',
                                'class'   => 'btn btn-outline-secondary btn-sm cc-edit-btn',
                                'data-id' => $case->id,
                            ]) ?>
                            <?= Html::beginForm(['delete'], 'post', ['style' => 'display:inline']) ?>
                                <?= Html::hiddenInput('id', $case->id) ?>
                                <?= Html::submitButton('Delete', [
                                    'class'   => 'btn btn-outline-secondary btn-sm',
                                    'onclick' => 'return confirm("Delete this case? This cannot be undone.")',
                                ]) ?>
                            <?= Html::endForm() ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="px-3 py-2">
            <?= LinkPager::widget(['pagination' => $dataProvider->pagination]) ?>
        </div>
    </div>
</div>

<!-- Add / Edit Modal -->
<div class="modal fade" id="cc-modal" tabindex="-1" role="dialog" aria-labelledby="cc-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="cc-modal-title">Add Case</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="cc-alert" class="alert" style="display:none"></div>
                <div class="row">
                    <div class="col-md-5">
                        <div class="form-group">
                            <label>Case Image <span class="text-danger">*</span></label>
                            <div id="cc-upload-area"
                                 style="cursor:pointer;border:2px dashed #dee2e6;border-radius:6px;
                                        height:180px;display:flex;flex-direction:column;
                                        align-items:center;justify-content:center;overflow:hidden;
                                        position:relative;background:#fafafa;">
                                <div id="cc-upload-placeholder">
                                    <i class="fas fa-cloud-upload-alt fa-2x text-muted mb-2 d-block text-center"></i>
                                    <p class="text-muted mb-0" style="font-size:.85rem;">Click to select image</p>
                                </div>
                                <img id="cc-preview-img" src="" alt=""
                                     style="display:none;position:absolute;inset:0;width:100%;height:100%;object-fit:cover;">
                            </div>
                            <input type="file" id="cc-file-input" accept="image/*" style="display:none">
                            <input type="hidden" id="cc-image-val">
                        </div>
                    </div>
                    <div class="col-md-7">
                        <div class="form-group">
                            <label>Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="cc-title" maxlength="300" placeholder="Enter case title">
                        </div>
                        <div class="form-row">
                            <div class="form-group col-6">
                                <label>Sort Order</label>
                                <input type="number" class="form-control" id="cc-sort" value="0" step="1">
                            </div>
                            <div class="form-group col-6">
                                <label>Status</label>
                                <select class="form-control" id="cc-status">
                                    <option value="1">Visible</option>
                                    <option value="0">Hidden</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="cc-is-top" value="1">
                                <label class="custom-control-label" for="cc-is-top">Pin to homepage (max 6)</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="cc-save-btn">Save</button>
            </div>
        </div>
    </div>
</div>

<?php
$cfg = Json::htmlEncode([
    'uploadUrl' => $uploadUrl,
    'createUrl' => $createUrl,
    'updateUrl' => $updateUrl,
    'dataUrl'   => $dataUrl,
    'csrfParam' => $csrfParam,
    'csrfToken' => $csrfToken,
]);

$this->registerJs(<<<JS
(function () {
    var CFG = {$cfg};

    var currentId   = 0;
    var modal       = document.getElementById('cc-modal');
    var modalTitle  = document.getElementById('cc-modal-title');
    var alertBox    = document.getElementById('cc-alert');
    var uploadArea  = document.getElementById('cc-upload-area');
    var placeholder = document.getElementById('cc-upload-placeholder');
    var previewImg  = document.getElementById('cc-preview-img');
    var fileInput   = document.getElementById('cc-file-input');
    var imageVal    = document.getElementById('cc-image-val');
    var inpTitle    = document.getElementById('cc-title');
    var inpSort     = document.getElementById('cc-sort');
    var selStatus   = document.getElementById('cc-status');
    var chkIsTop    = document.getElementById('cc-is-top');
    var saveBtn     = document.getElementById('cc-save-btn');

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
        inpTitle.value   = '';
        inpSort.value    = '0';
        selStatus.value  = '1';
        chkIsTop.checked = false;
        setImage('');
    }

    function fillModal(data) {
        inpTitle.value   = data.title || '';
        inpSort.value    = data.sort !== undefined ? data.sort : 0;
        selStatus.value  = String(data.status !== undefined ? data.status : 1);
        chkIsTop.checked = data.is_top == 1;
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

    document.getElementById('cc-add-btn').addEventListener('click', function () {
        currentId = 0;
        modalTitle.textContent = 'Add Case';
        resetModal();
        \$(modal).modal('show');
    });

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.cc-edit-btn');
        if (!btn) { return; }
        var id = parseInt(btn.getAttribute('data-id'), 10);
        if (!id) { return; }
        currentId = id;
        modalTitle.textContent = 'Edit Case';
        resetModal();
        \$(modal).modal('show');
        fetch(CFG.dataUrl + '?id=' + id, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (data) { fillModal(data); })
            .catch(function () { showAlert('Failed to load data', true); });
    });

    saveBtn.addEventListener('click', function () {
        alertBox.style.display = 'none';
        var body = new URLSearchParams();
        body.append(CFG.csrfParam, CFG.csrfToken);
        body.append('ClientCase[title]',       inpTitle.value);
        body.append('ClientCase[image]',       imageVal.value);
        body.append('ClientCase[layout_type]', '1x1');
        body.append('ClientCase[is_top]',      chkIsTop.checked ? '1' : '0');
        body.append('ClientCase[sort]',        inpSort.value);
        body.append('ClientCase[status]',      selStatus.value);

        var url = currentId > 0 ? CFG.updateUrl + '?id=' + currentId : CFG.createUrl;
        fetch(url, {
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
