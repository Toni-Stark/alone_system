<?php

use yii\helpers\Html;
use yii\helpers\Json;

/** @var yii\web\View $this */
/** @var array $departments */
/** @var array $departmentTree */
/** @var callable $rbacRoute */
/** @var callable $rbacUrl */

$this->title = 'Departments';
$success = Yii::$app->session->getFlash('success');
$error   = Yii::$app->session->getFlash('error');

$dataUrl = $rbacUrl('data');
$saveUrl = $rbacUrl('save');
$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->csrfToken;

$jsConfig = Json::htmlEncode([
    'dataUrl'   => $dataUrl,
    'saveUrl'   => $saveUrl,
    'csrfParam' => $csrfParam,
    'csrfToken' => $csrfToken,
]);

$this->registerCss(<<<'CSS'
body.module-admin .rbac-tree,
body.module-admin .rbac-tree .list-group,
body.module-admin .rbac-tree .list-group-item,
body.module-admin .rbac-tree-node,
body.module-admin .rbac-tree-node__main {
    min-width: 0;
}
body.module-admin .rbac-tree-node__main {
    overflow-wrap: anywhere;
}
body.module-admin .rbac-tree-node .btn {
    white-space: normal;
}
CSS, [], 'rbac-tree-narrow-wrap');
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
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="card-title mb-0">Department Hierarchy</h3>
                <div class="admin-card-actions">
                    <button type="button" class="btn btn-primary btn-sm" id="dept-add-btn">
                        <i class="fas fa-plus mr-1"></i>Add Department
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="rbac-tree-node__meta mb-3">
                    Total <?= Html::encode((string)count($departments)) ?> department(s). To disable a department, first handle its active sub-departments; to restore a sub-department, its parent must be active.
                </div>
                <?= $this->render('../_tree', [
                    'nodes'      => $departmentTree,
                    'level'      => 0,
                    'rbacRoute'  => $rbacRoute,
                    'rbacUrl'    => $rbacUrl,
                    'modalMode'  => true,
                ]) ?>
            </div>
        </div>
    </div>
</div>

<!-- 新增/编辑部门弹窗 -->
<div class="modal fade" id="dept-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="dept-modal-title">Add Department</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div id="dept-modal-alert" class="alert alert-danger" style="display:none;"></div>
                <div class="alert alert-info" style="font-size:.85rem;">
                    Only active departments can be selected as parent; a department cannot be its own parent or ancestor.
                </div>
                <div class="form-group">
                    <label>Department Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="dept-name" maxlength="50" placeholder="Enter department name">
                </div>
                <div class="form-group mb-0">
                    <label>Parent Department</label>
                    <select class="form-control" id="dept-pid"></select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary btn-sm" id="dept-save-btn">Save</button>
            </div>
        </div>
    </div>
</div>

<?php
$this->registerJs(<<<JS
(function ($) {
    var CFG       = {$jsConfig};
    var currentId = 0;
    var modal     = document.getElementById('dept-modal');
    var alertBox  = document.getElementById('dept-modal-alert');
    var nameInp   = document.getElementById('dept-name');
    var pidSel    = document.getElementById('dept-pid');
    var titleEl   = document.getElementById('dept-modal-title');

    function showAlert(msg) {
        alertBox.textContent = msg;
        alertBox.style.display = '';
    }

    function hideAlert() {
        alertBox.style.display = 'none';
    }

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

    function loadData(id, pid, onReady) {
        var qs = '?id=' + id + '&pid=' + pid;
        fetch(CFG.dataUrl + qs, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                pidSel.innerHTML = '';
                (d.parentOptions || []).forEach(function (opt) {
                    var el = document.createElement('option');
                    el.value = opt.value;
                    el.textContent = opt.label;
                    if (opt.value === d.pid) { el.selected = true; }
                    pidSel.appendChild(el);
                });
                if (onReady) { onReady(d); }
            })
            .catch(function () { showAlert('Failed to load data, please refresh and try again.'); });
    }

    function openModal(id, pid) {
        currentId = id;
        hideAlert();
        nameInp.value = '';
        pidSel.innerHTML = '<option>Loading…</option>';
        titleEl.textContent = id > 0 ? 'Edit Department' : 'Add Department';
        \$(modal).modal('show');
        loadData(id, pid, function (d) {
            if (id > 0 && d.name !== undefined) {
                nameInp.value = d.name;
            }
        });
    }

    // 新增顶级部门
    document.getElementById('dept-add-btn').addEventListener('click', function () {
        openModal(0, 0);
    });

    // 新增子部门 / 编辑（事件委托）
    document.addEventListener('click', function (e) {
        var addBtn = e.target.closest('.dept-add-child-btn');
        if (addBtn) {
            openModal(0, parseInt(addBtn.getAttribute('data-pid') || '0', 10));
            return;
        }
        var editBtn = e.target.closest('.dept-edit-btn');
        if (editBtn) {
            openModal(parseInt(editBtn.getAttribute('data-id') || '0', 10), 0);
        }
    });

    // 保存
    document.getElementById('dept-save-btn').addEventListener('click', function () {
        hideAlert();
        var name = nameInp.value.trim();
        if (!name) { showAlert('Department name is required.'); return; }
        var self = this;
        self.disabled = true;
        postJSON(CFG.saveUrl, {
            id:   currentId,
            name: name,
            pid:  pidSel.value,
        })
        .then(function (d) {
            self.disabled = false;
            if (d.success) {
                \$(modal).modal('hide');
                window.location.reload();
            } else {
                showAlert(d.message || 'Save failed');
            }
        })
        .catch(function () { self.disabled = false; showAlert('Request failed, please retry.'); });
    });
})(window.jQuery);
JS);
?>
