<?php

use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\widgets\LinkPager;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Inquiries';

$dataUrl         = Url::to(['data']);
$updateStatusUrl = Url::to(['update-status']);
$noteAddUrl      = Url::to(['note-add']);
$deleteUrl       = Url::to(['delete']);
$csrfParam       = Yii::$app->request->csrfParam;
$csrfToken       = Yii::$app->request->csrfToken;

$filterName     = (string)Yii::$app->request->get('name', '');
$filterStatus   = (string)Yii::$app->request->get('status', '');

$statusOptions = ['' => 'All Status', '0' => 'Pending', '1' => 'Following Up', '2' => 'Closed Deal', '3' => 'Closed'];
$statusBadge   = [
    0 => ['text' => 'Pending',       'class' => 'badge-warning'],
    1 => ['text' => 'Following Up',  'class' => 'badge-info'],
    2 => ['text' => 'Closed Deal',   'class' => 'badge-success'],
    3 => ['text' => 'Closed',        'class' => 'badge-secondary'],
];

$models  = $dataProvider->getModels();
$success = Yii::$app->session->getFlash('success');
$error   = Yii::$app->session->getFlash('error');

$jsConfig = Json::htmlEncode([
    'dataUrl'         => $dataUrl,
    'updateStatusUrl' => $updateStatusUrl,
    'noteAddUrl'      => $noteAddUrl,
    'deleteUrl'       => $deleteUrl,
    'csrfParam'       => $csrfParam,
    'csrfToken'       => $csrfToken,
]);
?>
<?php if ($success): ?>
    <div class="alert alert-success"><?= Html::encode($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= Html::encode($error) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <div class="d-flex align-items-center" style="gap:.5rem;flex-wrap:wrap;">
            <?= Html::beginForm(['index'], 'get', ['class' => 'd-flex align-items-center flex-wrap', 'style' => 'gap:.5rem;']) ?>
                <?= Html::textInput('name', $filterName, [
                    'class'       => 'form-control form-control-sm',
                    'placeholder' => 'Name / Keyword',
                    'style'       => 'width:140px;',
                ]) ?>
                <?= Html::dropDownList('status', $filterStatus, $statusOptions, [
                    'class' => 'form-control form-control-sm',
                    'style' => 'width:110px;',
                ]) ?>
<?= Html::submitButton('Filter', ['class' => 'btn btn-secondary btn-sm']) ?>
                <?= Html::a('Reset', ['index'], ['class' => 'btn btn-link btn-sm']) ?>
            <?= Html::endForm() ?>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-sm mb-0" style="table-layout:fixed;">
                <thead>
                <tr>
                    <th style="width:55px;">ID</th>
                    <th style="width:110px;">Name</th>
                    <th>Email</th>
                    <th style="width:150px;">WhatsApp</th>
                    <th style="width:220px;">Country</th>
                    <th style="width:100px;">Status</th>
                    <th style="width:180px;">Time</th>
                    <th style="width:250px;">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php if (empty($models)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-3">No inquiries found.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($models as $inquiry): ?>
                    <?php
                    $sid   = (int)$inquiry->status;
                    $badge = $statusBadge[$sid] ?? ['text' => 'Unknown', 'class' => 'badge-secondary'];
                    ?>
                    <tr data-id="<?= Html::encode((string)$inquiry->id) ?>">
                        <td><?= Html::encode((string)$inquiry->id) ?></td>
                        <td><?= Html::encode((string)$inquiry->name) ?></td>
                        <td style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= Html::encode((string)$inquiry->email) ?>"><?= Html::encode((string)$inquiry->email) ?></td>
                        <td><?= Html::encode((string)($inquiry->whatsapp ?? '')) ?></td>
                        <td><?= Html::encode((string)($inquiry->country ?? '')) ?></td>
                        <td>
                            <span class="badge <?= Html::encode($badge['class']) ?>">
                                <?= Html::encode($badge['text']) ?>
                            </span>
                        </td>
                        <td><?= Html::encode(date('Y-m-d H:i', (int)$inquiry->created_at)) ?></td>
                        <td style="white-space:nowrap;">
                            <?= Html::button('View', [
                                'type'    => 'button',
                                'class'   => 'btn btn-outline-secondary btn-sm inq-view-btn',
                                'data-id' => $inquiry->id,
                            ]) ?>
                            <?= Html::button('Delete', [
                                'type'    => 'button',
                                'class'   => 'btn btn-outline-secondary btn-sm inq-del-btn ml-1',
                                'data-id' => $inquiry->id,
                            ]) ?>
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

<!-- 工单详情弹窗 -->
<div class="modal fade" id="inq-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <span id="inq-modal-title">Inquiry Details</span>
                    <span id="inq-modal-badge" class="badge ml-2"></span>
                </h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div id="inq-modal-alert" class="alert" style="display:none"></div>
                <div class="row">
                    <!-- 左：基础信息 -->
                    <div class="col-md-5">
                        <h6 class="text-muted mb-2" style="font-size:.8rem;text-transform:uppercase;letter-spacing:.04em;">Contact Info</h6>
                        <table class="table table-sm table-borderless mb-2" id="inq-info-table">
                            <tr><th style="width:90px;font-weight:500;color:#6c757d;">Name</th><td id="inq-f-name"></td></tr>
                            <tr><th style="font-weight:500;color:#6c757d;">Email</th><td id="inq-f-email"></td></tr>
                            <tr><th style="font-weight:500;color:#6c757d;">WhatsApp</th><td id="inq-f-whatsapp"></td></tr>
                            <tr><th style="font-weight:500;color:#6c757d;">Country</th><td id="inq-f-country"></td></tr>
                            <tr id="inq-f-product-row"><th style="font-weight:500;color:#6c757d;">Product ID</th><td id="inq-f-product"></td></tr>
                            <tr><th style="font-weight:500;color:#6c757d;">Created</th><td id="inq-f-created"></td></tr>
                            <tr><th style="font-weight:500;color:#6c757d;">Updated</th><td id="inq-f-updated"></td></tr>
                        </table>
                        <div id="inq-contact-btns" class="d-flex" style="gap:.4rem;flex-wrap:wrap;"></div>
                    </div>
                    <!-- 右：状态 + 内容 + 备注 -->
                    <div class="col-md-7">
                        <h6 class="text-muted mb-2" style="font-size:.8rem;text-transform:uppercase;letter-spacing:.04em;">Status</h6>
                        <div id="inq-status-section" class="mb-3 d-flex align-items-center" style="gap:.5rem;flex-wrap:wrap;"></div>

                        <h6 class="text-muted mb-2" style="font-size:.8rem;text-transform:uppercase;letter-spacing:.04em;">Message</h6>
                        <div id="inq-f-message" class="bg-light rounded p-2 mb-3"
                             style="font-size:.9rem;white-space:pre-wrap;word-break:break-word;max-height:120px;overflow-y:auto;"></div>

                        <h6 class="text-muted mb-2" style="font-size:.8rem;text-transform:uppercase;letter-spacing:.04em;">Follow-up Notes</h6>
                        <div id="inq-notes-display" class="bg-light rounded p-2 mb-2"
                             style="font-size:.85rem;white-space:pre-wrap;word-break:break-word;max-height:160px;overflow-y:auto;min-height:40px;"></div>
                        <div class="input-group input-group-sm">
                            <textarea class="form-control" id="inq-note-input" rows="2"
                                      placeholder="Add follow-up note…" style="resize:none;"></textarea>
                            <div class="input-group-append">
                                <button type="button" class="btn btn-outline-secondary" id="inq-note-save-btn">Add</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <button type="button" class="btn btn-outline-danger btn-sm" id="inq-delete-btn">Delete Inquiry</button>
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- 删除确认弹窗 -->
<div class="modal fade" id="inq-del-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">Delete this inquiry? This cannot be undone.</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger btn-sm" id="inq-del-confirm-btn">Delete</button>
            </div>
        </div>
    </div>
</div>

<?php
$this->registerJs(<<<JS
(function () {
    var CFG = {$jsConfig};

    var currentId    = 0;
    var modal        = document.getElementById('inq-modal');
    var delModal     = document.getElementById('inq-del-modal');
    var alertBox     = document.getElementById('inq-modal-alert');

    var STATUS_TEXT  = {0:'Pending', 1:'Following Up', 2:'Closed Deal', 3:'Closed'};
    var STATUS_CLASS = {0:'badge-warning', 1:'badge-info', 2:'badge-success', 3:'badge-secondary'};

    // ── 通用 POST ─────────────────────────────────────────────────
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

    function showAlert(msg, isErr) {
        alertBox.className = 'alert ' + (isErr ? 'alert-danger' : 'alert-success');
        alertBox.textContent = msg;
        alertBox.style.display = '';
    }

    function setText(id, val) {
        var el = document.getElementById(id);
        if (el) el.textContent = val || '';
    }

    // ── 加载并填充弹窗 ────────────────────────────────────────────
    function loadInquiry(id) {
        alertBox.style.display = 'none';
        fetch(CFG.dataUrl + '?id=' + id, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (d) { fillModal(d); })
            .catch(function () { showAlert('Failed to load data', true); });
    }

    function fillModal(d) {
        // 标题 + 状态
        document.getElementById('inq-modal-title').textContent = 'Inquiry #' + d.id;
        var badge = document.getElementById('inq-modal-badge');
        badge.textContent = STATUS_TEXT[d.status] || 'Unknown';
        badge.className   = 'badge ml-2 ' + (STATUS_CLASS[d.status] || 'badge-secondary');

        // 基础信息
        setText('inq-f-name',    d.name);
        setText('inq-f-email',   d.email);
        setText('inq-f-whatsapp',d.whatsapp);
        setText('inq-f-country', d.country);
        setText('inq-f-created', d.created_at);
        setText('inq-f-updated', d.updated_at);

        var productRow = document.getElementById('inq-f-product-row');
        if (d.product_id) {
            document.getElementById('inq-f-product').textContent = d.product_id;
            productRow.style.display = '';
        } else {
            productRow.style.display = 'none';
        }

        // 联系按钮
        var btns = document.getElementById('inq-contact-btns');
        btns.innerHTML = '';
        if (d.email) {
            var ea = document.createElement('a');
            ea.href = 'mailto:' + d.email;
            ea.className = 'btn btn-outline-secondary btn-sm';
            ea.innerHTML = '<i class="fas fa-envelope mr-1"></i>Send Email';
            btns.appendChild(ea);
        }
        if (d.wa_link) {
            var wa = document.createElement('a');
            wa.href = d.wa_link;
            wa.target = '_blank';
            wa.rel = 'noopener noreferrer';
            wa.className = 'btn btn-outline-success btn-sm';
            wa.innerHTML = '<i class="fab fa-whatsapp mr-1"></i>WhatsApp';
            btns.appendChild(wa);
        }

        // 状态操作
        var section = document.getElementById('inq-status-section');
        section.innerHTML = '';
        if (d.status === 0) {
            section.appendChild(makeStatusBtn('Start Follow-up', 1, 'btn-primary'));
        } else if (d.status === 1) {
            section.appendChild(makeStatusBtn('Mark as Deal', 2, 'btn-success'));
            section.appendChild(makeStatusBtn('Close Inquiry', 3, 'btn-secondary'));
        } else {
            var fin = document.createElement('span');
            fin.className = 'text-muted';
            fin.style.fontSize = '.85rem';
            fin.textContent = d.status === 2 ? 'Deal closed.' : 'Inquiry closed.';
            section.appendChild(fin);
        }

        // 询盘内容
        document.getElementById('inq-f-message').textContent = d.message || '';

        // 备注
        var notesEl = document.getElementById('inq-notes-display');
        notesEl.textContent = d.notes || '';
        if (!d.notes) {
            notesEl.style.color = '#6c757d';
            notesEl.textContent = 'No notes yet.';
        } else {
            notesEl.style.color = '';
            // 滚动到底部
            notesEl.scrollTop = notesEl.scrollHeight;
        }
    }

    function makeStatusBtn(label, status, cls) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn btn-sm inq-status-btn ' + cls;
        btn.textContent = label;
        btn.setAttribute('data-status', status);
        return btn;
    }

    // ── 打开弹窗 ──────────────────────────────────────────────────
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.inq-view-btn');
        if (!btn) return;
        currentId = parseInt(btn.getAttribute('data-id'), 10);
        \$(modal).modal('show');
        loadInquiry(currentId);
    });

    // ── 状态操作（事件委托） ───────────────────────────────────────
    document.getElementById('inq-status-section').addEventListener('click', function (e) {
        var btn = e.target.closest('.inq-status-btn');
        if (!btn) return;
        btn.disabled = true;
        postJSON(CFG.updateStatusUrl, { id: currentId, status: btn.getAttribute('data-status') })
            .then(function (d) {
                if (d.success) {
                    loadInquiry(currentId);
                    updateRowBadge(currentId, parseInt(btn.getAttribute('data-status'), 10));
                } else {
                    showAlert(d.message || 'Operation failed', true);
                    btn.disabled = false;
                }
            })
            .catch(function () { showAlert('Network error, please retry', true); btn.disabled = false; });
    });

    // ── 添加备注 ──────────────────────────────────────────────────
    document.getElementById('inq-note-save-btn').addEventListener('click', function () {
        alertBox.style.display = 'none';
        var noteInput = document.getElementById('inq-note-input');
        var text = noteInput.value.trim();
        if (!text) return;
        this.disabled = true;
        var self = this;
        postJSON(CFG.noteAddUrl, { id: currentId, notes: text })
            .then(function (d) {
                self.disabled = false;
                if (d.success) {
                    noteInput.value = '';
                    loadInquiry(currentId);
                } else {
                    showAlert(d.message || 'Save failed', true);
                }
            })
            .catch(function () { showAlert('Request failed, please retry', true); self.disabled = false; });
    });

    // ── 删除（列表行按钮） ────────────────────────────────────────
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.inq-del-btn');
        if (!btn) return;
        currentId = parseInt(btn.getAttribute('data-id'), 10);
        \$(delModal).modal('show');
    });

    // ── 删除（详情弹窗底部按钮） ──────────────────────────────────
    document.getElementById('inq-delete-btn').addEventListener('click', function () {
        \$(delModal).modal('show');
    });

    // ── 确认删除 ──────────────────────────────────────────────────
    document.getElementById('inq-del-confirm-btn').addEventListener('click', function () {
        var self = this;
        self.disabled = true;
        postJSON(CFG.deleteUrl, { id: currentId })
            .then(function (d) {
                self.disabled = false;
                \$(delModal).modal('hide');
                if (d.success) {
                    \$(modal).modal('hide');
                    var row = document.querySelector('tr[data-id="' + currentId + '"]');
                    if (row) row.remove();
                } else {
                    alert(d.message || 'Delete failed');
                }
            })
            .catch(function () { self.disabled = false; alert('Request failed'); });
    });

    // ── 更新列表行状态 badge ───────────────────────────────────────
    function updateRowBadge(id, status) {
        var row = document.querySelector('tr[data-id="' + id + '"]');
        if (!row) return;
        var span = row.querySelector('.badge');
        if (!span) return;
        span.textContent = STATUS_TEXT[status] || 'Unknown';
        span.className   = 'badge ' + (STATUS_CLASS[status] || 'badge-secondary');
    }
})();
JS);
?>
