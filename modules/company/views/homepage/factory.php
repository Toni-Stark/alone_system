<?php

use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var app\modules\company\models\FactoryInfo $model */
/** @var app\modules\company\models\FactoryImage[] $images */
/** @var string $uploadUrl */

$this->title = '工厂信息管理';

$infoSaveUrl  = Url::to(['factory-info-save']);
$imgAddUrl    = Url::to(['factory-image-add']);
$imgDeleteUrl = Url::to(['factory-image-delete']);
$imgUpdateUrl = Url::to(['factory-image-update']);
$csrfParam    = Yii::$app->request->csrfParam;
$csrfToken    = Yii::$app->request->csrfToken;

$rows = array_values($images ?? []);

$value = static function ($item, string $key, $default = '') {
    if (is_array($item)) {
        return $item[$key] ?? $default;
    }
    return $item->{$key} ?? $default;
};

$success = Yii::$app->session->getFlash('success');
$error   = Yii::$app->session->getFlash('error');

$jsConfig = Json::htmlEncode([
    'uploadUrl'   => $uploadUrl,
    'infoSaveUrl' => $infoSaveUrl,
    'imgAddUrl'   => $imgAddUrl,
    'imgDeleteUrl'=> $imgDeleteUrl,
    'imgUpdateUrl'=> $imgUpdateUrl,
    'csrfParam'   => $csrfParam,
    'csrfToken'   => $csrfToken,
]);

$configImgFields = [
    ['id' => 'fi-intro-image',  'field' => 'intro_image',  'label' => '介绍区配图'],
    ['id' => 'fi-side-image-1', 'field' => 'side_image_1', 'label' => 'Factory Tour 右上图'],
    ['id' => 'fi-side-image-2', 'field' => 'side_image_2', 'label' => 'Factory Tour 右下图'],
];
?>
<?php if ($success): ?>
    <div class="alert alert-success"><?= Html::encode($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= Html::encode($error) ?></div>
<?php endif; ?>

<!-- 工厂图片 -->
<div class="card">
    <div class="card-header d-flex align-items-center">
        <h3 class="card-title mb-0">工厂图片</h3>
        <div class="admin-card-actions">
            <?= Html::button('<i class="fas fa-plus mr-1"></i>添加图片', [
                'class' => 'btn btn-primary btn-sm',
                'id'    => 'fi-img-add-btn',
                'type'  => 'button',
            ]) ?>
        </div>
    </div>
    <div class="card-body">
        <div class="text-center text-muted py-4" id="fi-img-empty"
             <?= !empty($rows) ? 'style="display:none;"' : '' ?>>
            <i class="fas fa-images fa-2x mb-2 d-block"></i>
            暂无图片，点击右上角添加。
        </div>
        <div class="row" id="fi-img-grid" <?= empty($rows) ? 'style="display:none;"' : '' ?>>
            <?php foreach ($rows as $image): ?>
                <?php
                $url       = (string)$value($image, 'url');
                $caption   = (string)$value($image, 'caption');
                $isGallery = (int)$value($image, 'is_gallery', 1);
                $sort      = (int)$value($image, 'sort', 0);
                $imgId     = (int)$value($image, 'id');
                $galId     = 'fi-gal-' . $imgId;
                ?>
                <div class="col-sm-6 col-md-4 col-lg-3 mb-3" data-id="<?= Html::encode((string)$imgId) ?>">
                    <div class="card h-100" style="border-radius:6px;overflow:hidden;">
                        <div style="position:relative;padding-top:66.67%;background:#f0f2f5;overflow:hidden;">
                            <img src="<?= Html::encode($url) ?>" alt=""
                                 style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;">
                        </div>
                        <input type="hidden" class="fi-img-url" value="<?= Html::encode($url) ?>">
                        <div class="card-body px-2 py-2">
                            <input type="text" class="form-control form-control-sm fi-img-caption mb-2"
                                   value="<?= Html::encode($caption) ?>" placeholder="说明（可选）">
                            <div class="d-flex align-items-center" style="gap:.4rem;">
                                <div class="custom-control custom-switch" style="flex:1 1 auto;">
                                    <input type="checkbox" class="custom-control-input fi-img-gallery"
                                           id="<?= Html::encode($galId) ?>" <?= $isGallery ? 'checked' : '' ?>>
                                    <label class="custom-control-label" for="<?= Html::encode($galId) ?>">显示隐藏</label>
                                </div>
                                <div class="d-flex align-items-center" style="gap:.25rem;flex-shrink:0;">
                                    <small class="text-muted">排序</small>
                                    <input type="number" class="form-control form-control-sm fi-img-sort"
                                           value="<?= Html::encode((string)$sort) ?>" style="width:58px;" step="1">
                                </div>
                            </div>
                        </div>
                        <div class="card-footer bg-white py-2 px-2" style="border-top:1px solid #f0f0f0;">
                            <button type="button" class="btn btn-outline-danger btn-sm btn-block fi-img-delete-btn">
                                删除
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- 页面配图（内联） -->
        <div class="mt-3 pt-3" style="border-top:1px solid #e9ecef;">
            <div class="d-flex align-items-center mb-2">
                <small class="text-muted font-weight-bold" style="letter-spacing:.03em;text-transform:uppercase;">页面配图</small>
                <button type="button" class="btn btn-primary btn-sm ml-auto" id="fi-info-save-btn">保存</button>
            </div>
            <div id="fi-config-alert" class="alert" style="display:none"></div>
            <div class="form-group mb-3">
                <label class="text-muted mb-1" style="font-size:.8rem;">首页视频链接（YouTube Embed URL）</label>
                <input type="text" class="form-control form-control-sm" id="fi-video-url"
                       value="<?= Html::encode((string)($model->video_url ?? '')) ?>"
                       placeholder="https://www.youtube.com/embed/XXXXXXXXXXX">
            </div>
            <div class="row">
                <?php foreach ($configImgFields as $f):
                    $src = (string)($model->{$f['field']} ?? '');
                ?>
                <div class="col-md-4 mb-2">
                    <label class="text-muted mb-1" style="font-size:.8rem;"><?= Html::encode($f['label']) ?></label>
                    <div style="position:relative;padding-top:66.67%;background:#f0f2f5;overflow:hidden;border-radius:6px;">
                        <img id="<?= Html::encode($f['id']) ?>-preview" src="<?= Html::encode($src) ?>" alt=""
                             style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;<?= $src ? '' : 'display:none;' ?>">
                        <?php if (!$src): ?>
                        <div id="<?= Html::encode($f['id']) ?>-placeholder"
                             style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;flex-direction:column;">
                            <i class="fas fa-image fa-2x text-muted"></i>
                        </div>
                        <?php else: ?>
                        <div id="<?= Html::encode($f['id']) ?>-placeholder"
                             style="position:absolute;inset:0;display:none;align-items:center;justify-content:center;flex-direction:column;">
                            <i class="fas fa-image fa-2x text-muted"></i>
                        </div>
                        <?php endif; ?>
                        <div style="position:absolute;bottom:0;left:0;right:0;padding:.3rem .4rem;background:rgba(0,0,0,.3);display:flex;justify-content:flex-end;">
                            <button type="button" class="btn btn-sm btn-light fi-info-upload-btn"
                                    data-target="<?= Html::encode($f['id']) ?>" style="font-size:.75rem;padding:.15rem .5rem;">上传</button>
                        </div>
                    </div>
                    <input type="hidden" id="<?= Html::encode($f['id']) ?>" value="<?= Html::encode($src) ?>">
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- 添加图片弹窗 -->
<div class="modal fade" id="fi-add-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">添加图片</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div id="fi-add-alert" class="alert" style="display:none"></div>
                <div class="form-group">
                    <div id="fi-add-upload-area"
                         style="cursor:pointer;border:2px dashed #dee2e6;border-radius:6px;
                                height:160px;display:flex;flex-direction:column;
                                align-items:center;justify-content:center;overflow:hidden;
                                position:relative;background:#fafafa;">
                        <div id="fi-add-placeholder">
                            <i class="fas fa-cloud-upload-alt fa-2x text-muted mb-2 d-block text-center"></i>
                            <p class="text-muted mb-0" style="font-size:.85rem;">点击或拖拽上传图片</p>
                        </div>
                        <img id="fi-add-preview" src="" alt=""
                             style="display:none;position:absolute;inset:0;width:100%;height:100%;object-fit:cover;">
                    </div>
                    <input type="file" id="fi-add-file-input" accept="image/*" style="display:none">
                </div>
                <div class="form-group">
                    <label>图片 URL <small class="text-muted">（上传后自动填入，也可手动输入）</small></label>
                    <input type="text" class="form-control" id="fi-add-url" placeholder="https://...">
                </div>
                <div class="form-group mb-0">
                    <label>说明 <small class="text-muted">（可选）</small></label>
                    <input type="text" class="form-control" id="fi-add-caption" placeholder="图片说明">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">取消</button>
                <button type="button" class="btn btn-primary" id="fi-add-save-btn">添加</button>
            </div>
        </div>
    </div>
</div>

<!-- 删除确认弹窗 -->
<div class="modal fade" id="fi-del-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">确认删除</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">确认删除该图片？删除后不可恢复。</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">取消</button>
                <button type="button" class="btn btn-danger btn-sm" id="fi-del-confirm-btn">确认删除</button>
            </div>
        </div>
    </div>
</div>

<input type="file" id="fi-info-upload-file" accept="image/*" style="display:none">

<?php
$this->registerJs(<<<JS
(function ($) {
    var CFG = {$jsConfig};
    var pendingDeleteCard  = null;
    var infoUploadTarget  = null;

    function postJSON(url, data) {
        var body = new URLSearchParams();
        body.append(CFG.csrfParam, CFG.csrfToken);
        Object.keys(data).forEach(function (k) { body.append(k, data[k]); });
        return fetch(url, {
            method:  'POST',
            headers: {
                'Content-Type':     'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-Token':     CFG.csrfToken,
            },
            body: body.toString(),
        }).then(function (r) { return r.json(); });
    }

    function uploadFile(file, onOk, onErr) {
        var fd = new FormData();
        fd.append('file', file);
        fd.append('type', 'gallery');
        fetch(CFG.uploadUrl, { method: 'POST', body: fd })
            .then(function (r) { return r.json(); })
            .then(function (d) { if (d.success) onOk(d.url); else onErr(d.message || '上传失败'); })
            .catch(function () { onErr('上传请求失败'); });
    }

    function showAlert(box, msg, isErr) {
        box.className = 'alert ' + (isErr ? 'alert-danger' : 'alert-success');
        box.textContent = msg;
        box.style.display = '';
    }

    // ── 卡片网格辅助 ─────────────────────────────────────────────
    var grid     = document.getElementById('fi-img-grid');
    var emptyTip = document.getElementById('fi-img-empty');

    function showGrid() {
        grid.style.display = '';
        if (emptyTip) emptyTip.style.display = 'none';
    }

    function checkEmpty() {
        if (!grid.querySelector('[data-id]')) {
            grid.style.display = 'none';
            if (emptyTip) emptyTip.style.display = '';
        }
    }

    function esc(v) {
        return String(v || '').replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
    }

    function buildCard(id, url, caption, isGallery, sort) {
        var galId = 'fi-gal-' + id;
        var col   = document.createElement('div');
        col.className = 'col-sm-6 col-md-4 col-lg-3 mb-3';
        col.setAttribute('data-id', String(id));
        col.innerHTML =
            '<div class="card h-100" style="border-radius:6px;overflow:hidden;">' +
                '<div style="position:relative;padding-top:66.67%;background:#f0f2f5;overflow:hidden;">' +
                    '<img src="' + esc(url) + '" alt="" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;">' +
                '</div>' +
                '<input type="hidden" class="fi-img-url" value="' + esc(url) + '">' +
                '<div class="card-body px-2 py-2">' +
                    '<input type="text" class="form-control form-control-sm fi-img-caption mb-2" value="' + esc(caption || '') + '" placeholder="说明（可选）">' +
                    '<div class="d-flex align-items-center" style="gap:.4rem;">' +
                        '<div class="custom-control custom-switch" style="flex:1 1 auto;">' +
                            '<input type="checkbox" class="custom-control-input fi-img-gallery" id="' + esc(galId) + '"' + (isGallery ? ' checked' : '') + '>' +
                            '<label class="custom-control-label" for="' + esc(galId) + '">显示隐藏</label>' +
                        '</div>' +
                        '<div class="d-flex align-items-center" style="gap:.25rem;flex-shrink:0;">' +
                            '<small class="text-muted">排序</small>' +
                            '<input type="number" class="form-control form-control-sm fi-img-sort" value="' + (sort || 0) + '" style="width:58px;" step="1">' +
                        '</div>' +
                    '</div>' +
                '</div>' +
                '<div class="card-footer bg-white py-2 px-2" style="border-top:1px solid #f0f0f0;">' +
                    '<button type="button" class="btn btn-outline-danger btn-sm btn-block fi-img-delete-btn">删除</button>' +
                '</div>' +
            '</div>';
        return col;
    }

    function cardData(card) {
        return {
            'id':                       card.getAttribute('data-id'),
            'FactoryImage[url]':        card.querySelector('.fi-img-url').value,
            'FactoryImage[caption]':    card.querySelector('.fi-img-caption').value,
            'FactoryImage[is_gallery]': card.querySelector('.fi-img-gallery').checked ? '1' : '0',
            'FactoryImage[sort]':       card.querySelector('.fi-img-sort').value,
        };
    }

    // ── 页面配图（内联） ──────────────────────────────────────────
    var configAlert  = document.getElementById('fi-config-alert');
    var infoUpFile   = document.getElementById('fi-info-upload-file');

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.fi-info-upload-btn');
        if (!btn) return;
        infoUploadTarget = btn.getAttribute('data-target');
        infoUpFile.click();
    });

    infoUpFile.addEventListener('change', function () {
        var file = this.files && this.files[0];
        if (!file || !infoUploadTarget) return;
        uploadFile(file, function (url) {
            var inp   = document.getElementById(infoUploadTarget);
            var prev  = document.getElementById(infoUploadTarget + '-preview');
            var ph    = document.getElementById(infoUploadTarget + '-placeholder');
            if (inp)  inp.value = url;
            if (prev) { prev.src = url; prev.style.display = ''; }
            if (ph)   ph.style.display = 'none';
        }, function (msg) { showAlert(configAlert, msg, true); });
        infoUpFile.value = '';
    });

    document.getElementById('fi-info-save-btn').addEventListener('click', function () {
        configAlert.style.display = 'none';
        var self = this;
        self.disabled = true;
        postJSON(CFG.infoSaveUrl, {
            'FactoryInfo[video_url]':    document.getElementById('fi-video-url').value,
            'FactoryInfo[intro_image]':  document.getElementById('fi-intro-image').value,
            'FactoryInfo[side_image_1]': document.getElementById('fi-side-image-1').value,
            'FactoryInfo[side_image_2]': document.getElementById('fi-side-image-2').value,
        })
        .then(function (d) {
            self.disabled = false;
            if (d.success) { showAlert(configAlert, '保存成功', false); }
            else { showAlert(configAlert, d.message || '保存失败', true); }
        })
        .catch(function () { self.disabled = false; showAlert(configAlert, '请求失败，请重试', true); });
    });

    // ── 添加图片弹窗 ─────────────────────────────────────────────
    var addModal      = document.getElementById('fi-add-modal');
    var addAlert      = document.getElementById('fi-add-alert');
    var addUploadArea = document.getElementById('fi-add-upload-area');
    var addPlaceholder= document.getElementById('fi-add-placeholder');
    var addPreview    = document.getElementById('fi-add-preview');
    var addFileInp    = document.getElementById('fi-add-file-input');
    var addUrl        = document.getElementById('fi-add-url');
    var addCaption    = document.getElementById('fi-add-caption');

    function setAddPreview(url) {
        addUrl.value = url || '';
        if (url) { addPreview.src = url; addPreview.style.display = ''; addPlaceholder.style.display = 'none'; }
        else      { addPreview.src = ''; addPreview.style.display = 'none'; addPlaceholder.style.display = ''; }
    }

    document.getElementById('fi-img-add-btn').addEventListener('click', function () {
        addAlert.style.display = 'none';
        setAddPreview('');
        addCaption.value = '';
        \$(addModal).modal('show');
    });

    addUploadArea.addEventListener('click', function () { addFileInp.click(); });
    addFileInp.addEventListener('change', function () {
        var file = this.files && this.files[0];
        if (!file) return;
        uploadFile(file, function (url) { setAddPreview(url); }, function (msg) { showAlert(addAlert, msg, true); });
        addFileInp.value = '';
    });
    addUploadArea.addEventListener('dragover',  function (e) { e.preventDefault(); addUploadArea.style.borderColor = '#6c757d'; });
    addUploadArea.addEventListener('dragleave', function ()  { addUploadArea.style.borderColor = '#dee2e6'; });
    addUploadArea.addEventListener('drop', function (e) {
        e.preventDefault(); addUploadArea.style.borderColor = '#dee2e6';
        var file = e.dataTransfer.files && e.dataTransfer.files[0];
        if (file && file.type.startsWith('image/')) {
            uploadFile(file, function (url) { setAddPreview(url); }, function (msg) { showAlert(addAlert, msg, true); });
        }
    });
    addUrl.addEventListener('input', function () {
        if (addUrl.value) { addPreview.src = addUrl.value; addPreview.style.display = ''; addPlaceholder.style.display = 'none'; }
        else              { addPreview.style.display = 'none'; addPlaceholder.style.display = ''; }
    });

    document.getElementById('fi-add-save-btn').addEventListener('click', function () {
        addAlert.style.display = 'none';
        var url = addUrl.value.trim();
        if (!url) { showAlert(addAlert, '请上传图片或输入图片地址', true); return; }
        postJSON(CFG.imgAddUrl, {
            'FactoryImage[url]':        url,
            'FactoryImage[caption]':    addCaption.value,
            'FactoryImage[is_gallery]': '1',
            'FactoryImage[sort]':       '0',
        })
        .then(function (d) {
            if (!d.success) { showAlert(addAlert, d.message || '添加失败', true); return; }
            \$(addModal).modal('hide');
            showGrid();
            grid.appendChild(buildCard(d.id, url, addCaption.value, true, 0));
        })
        .catch(function () { showAlert(addAlert, '请求失败，请重试', true); });
    });

    // ── 删除确认弹窗 ─────────────────────────────────────────────
    var delModal   = document.getElementById('fi-del-modal');
    var delConfBtn = document.getElementById('fi-del-confirm-btn');

    grid.addEventListener('click', function (e) {
        var btn = e.target.closest('.fi-img-delete-btn');
        if (!btn) return;
        pendingDeleteCard = btn.closest('[data-id]');
        \$(delModal).modal('show');
    });

    delConfBtn.addEventListener('click', function () {
        if (!pendingDeleteCard) return;
        var id = pendingDeleteCard.getAttribute('data-id');
        postJSON(CFG.imgDeleteUrl, { id: id })
            .then(function (d) {
                \$(delModal).modal('hide');
                if (d.success) { pendingDeleteCard.remove(); checkEmpty(); }
                else { alert(d.message || '删除失败'); }
                pendingDeleteCard = null;
            })
            .catch(function () { alert('请求失败'); pendingDeleteCard = null; });
    });

    // ── 卡片内字段自动保存（blur / change） ──────────────────────
    grid.addEventListener('change', function (e) {
        if (!e.target.classList.contains('fi-img-gallery')) return;
        postJSON(CFG.imgUpdateUrl, cardData(e.target.closest('[data-id]'))).catch(function () {});
    });

    grid.addEventListener('blur', function (e) {
        var t = e.target;
        if (!t.classList.contains('fi-img-caption') && !t.classList.contains('fi-img-sort')) return;
        postJSON(CFG.imgUpdateUrl, cardData(t.closest('[data-id]'))).catch(function () {});
    }, true);
})(window.jQuery);
JS);
?>
