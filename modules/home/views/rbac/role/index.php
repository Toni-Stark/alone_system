<?php

use app\common\models\rbac\Role;
use yii\helpers\Html;
use yii\helpers\Json;

/** @var yii\web\View $this */
/** @var array $roles */
/** @var array $roleTree */
/** @var callable $rbacRoute */
/** @var callable $rbacUrl */

$this->title = 'Roles';
$success = Yii::$app->session->getFlash('success');
$error   = Yii::$app->session->getFlash('error');
$view    = $this;

$dataUrl  = $rbacUrl('data');
$saveUrl  = $rbacUrl('save');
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

$renderRoleTree = static function (array $nodes, int $level = 0) use (&$renderRoleTree, $rbacRoute, $view): string {
    if (empty($nodes)) {
        return $level === 0 ? '<div class="admin-empty-state">No roles yet.</div>' : '';
    }

    $html = '<div class="' . ($level === 0 ? 'rbac-tree ' : '') . 'list-group">';
    foreach ($nodes as $node) {
        $id       = (int)$node['id'];
        $deptId   = (int)($node['dept_id'] ?? 0);
        $status   = (int)$node['status'];
        $isActive = $status === Role::STATUS_ACTIVE;

        $html .= '<div class="list-group-item">';
        $html .= '<div class="rbac-tree-node">';
        $html .= '<div class="rbac-tree-node__main">';
        $html .= '<span class="font-weight-bold">' . Html::encode($node['name']) . '</span>';
        $html .= '<span class="rbac-tree-node__meta ml-2">ID: ' . Html::encode((string)$id) . '</span>';
        $html .= '<span class="rbac-tree-node__meta ml-2">Dept: ' . Html::encode((string)($node['department_name'] ?? 'No Department')) . '</span>';
        $html .= '<span class="ml-2">' . $view->renderFile(__DIR__ . '/../_status.php', ['status' => $status]) . '</span>';
        $html .= '</div>';
        $html .= '<div class="d-flex flex-wrap align-items-center">';
        $html .= '<button type="button" class="btn btn-outline-primary btn-sm mr-1 mb-1 role-add-child-btn"'
            . ' data-dept-id="' . $deptId . '" data-pid="' . $id . '">Add Sub-role</button>';
        $html .= '<button type="button" class="btn btn-outline-secondary btn-sm mr-1 mb-1 role-edit-btn"'
            . ' data-id="' . $id . '">Edit</button>';
        $html .= Html::beginForm($rbacRoute('status', ['id' => $id]), 'post', ['class' => 'd-inline-block mb-1']);
        $html .= Html::hiddenInput('status', $isActive ? Role::STATUS_INACTIVE : Role::STATUS_ACTIVE);
        $html .= '<button type="submit" class="btn btn-sm ' . ($isActive ? 'btn-outline-warning' : 'btn-outline-success') . '">';
        $html .= Html::encode($isActive ? 'Disable' : 'Enable');
        $html .= '</button>';
        $html .= Html::endForm();
        $html .= '</div></div>';

        if (!empty($node['children'])) {
            $html .= $renderRoleTree($node['children'], $level + 1);
        }
        $html .= '</div>';
    }
    $html .= '</div>';
    return $html;
};
?>
<?php if ($success): ?>
    <div class="alert alert-success"><?= Html::encode($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= Html::encode($error) ?></div>
<?php endif; ?>

<div class="row rbac-tree-page rbac-role-page">
    <div class="col-lg-12">
        <div class="card rbac-tree-card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="card-title mb-0">Role Hierarchy</h3>
                <div class="admin-card-actions">
                    <button type="button" class="btn btn-primary btn-sm" id="role-add-btn">
                        <i class="fas fa-plus mr-1"></i>Add Role
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="rbac-tree-summary mb-3">
                    Total <?= Html::encode((string)count($roles)) ?> role(s). To disable a role, first handle its active sub-roles; the parent role must be from the same department and be active.
                </div>
                <?= $renderRoleTree($roleTree) ?>
            </div>
        </div>
    </div>
</div>

<!-- 新增/编辑岗位弹窗 -->
<div class="modal fade" id="role-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="role-modal-title">Add Role</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div id="role-modal-alert" class="alert alert-danger" style="display:none;"></div>
                <div class="alert alert-info" style="font-size:.85rem;">
                    Role names must be unique within the same department and parent; the parent role must be from the same department and be active.
                </div>
                <div class="form-group">
                    <label>Role Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="role-name" maxlength="50">
                </div>
                <div class="form-row">
                    <div class="form-group col-6">
                        <label>Department <span class="text-danger">*</span></label>
                        <select class="form-control" id="role-dept-id"></select>
                    </div>
                    <div class="form-group col-6">
                        <label>Parent Role</label>
                        <select class="form-control" id="role-pid"></select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary btn-sm" id="role-save-btn">Save</button>
            </div>
        </div>
    </div>
</div>

<?php
$this->registerJs(<<<JS
(function ($) {
    var CFG       = {$jsConfig};
    var currentId = 0;
    var modal     = document.getElementById('role-modal');
    var alertBox  = document.getElementById('role-modal-alert');
    var titleEl   = document.getElementById('role-modal-title');
    var nameInp   = document.getElementById('role-name');
    var deptSel   = document.getElementById('role-dept-id');
    var pidSel    = document.getElementById('role-pid');

    function showAlert(msg) { alertBox.textContent = msg; alertBox.style.display = ''; }
    function hideAlert() { alertBox.style.display = 'none'; }

    function postJSON(url, data) {
        var body = new URLSearchParams();
        body.append(CFG.csrfParam, CFG.csrfToken);
        Object.keys(data).forEach(function (k) { body.append(k, data[k]); });
        return fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-Token': CFG.csrfToken,
            },
            body: body.toString(),
        }).then(function (r) { return r.json(); });
    }

    function buildOptions(sel, opts, selectedVal) {
        sel.innerHTML = '';
        opts.forEach(function (opt) {
            var el = document.createElement('option');
            el.value = String(opt.value);
            el.textContent = opt.label;
            if (String(opt.value) === String(selectedVal)) { el.selected = true; }
            sel.appendChild(el);
        });
    }

    function loadData(id, pid, deptId, onReady) {
        var qs = '?id=' + id + '&pid=' + pid + (deptId !== undefined ? '&dept_id=' + encodeURIComponent(deptId) : '');
        fetch(CFG.dataUrl + qs, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (!d.success) { showAlert(d.message || 'Load failed'); return; }
                buildOptions(deptSel, d.deptOptions, d.dept_id !== undefined ? d.dept_id : deptId);
                buildOptions(pidSel, d.parentOptions, d.pid !== undefined ? d.pid : pid);
                if (onReady) { onReady(d); }
            })
            .catch(function () { showAlert('Failed to load data, please retry.'); });
    }

    // 部门变更时刷新父级选项
    deptSel.addEventListener('change', function () {
        pidSel.innerHTML = '<option>Loading…</option>';
        var qs = '?id=' + currentId + '&dept_id=' + encodeURIComponent(deptSel.value);
        fetch(CFG.dataUrl + qs, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (d.success) { buildOptions(pidSel, d.parentOptions, 0); }
            })
            .catch(function () {});
    });

    function openModal(id, pid, deptId) {
        currentId = id;
        hideAlert();
        nameInp.value = '';
        deptSel.innerHTML = '<option>Loading…</option>';
        pidSel.innerHTML  = '<option>Loading…</option>';
        titleEl.textContent = id > 0 ? 'Edit Role' : 'Add Role';
        \$(modal).modal('show');
        loadData(id, pid || 0, deptId || '', function (d) {
            if (id > 0 && d.name !== undefined) { nameInp.value = d.name; }
        });
    }

    document.getElementById('role-add-btn').addEventListener('click', function () {
        openModal(0, 0, '');
    });

    document.addEventListener('click', function (e) {
        var addBtn = e.target.closest('.role-add-child-btn');
        if (addBtn) {
            openModal(0, parseInt(addBtn.getAttribute('data-pid') || '0', 10),
                          addBtn.getAttribute('data-dept-id') || '');
            return;
        }
        var editBtn = e.target.closest('.role-edit-btn');
        if (editBtn) {
            openModal(parseInt(editBtn.getAttribute('data-id') || '0', 10), 0, '');
        }
    });

    document.getElementById('role-save-btn').addEventListener('click', function () {
        hideAlert();
        var self = this;
        self.disabled = true;
        postJSON(CFG.saveUrl, {
            id:      currentId,
            name:    nameInp.value,
            dept_id: deptSel.value,
            pid:     pidSel.value,
        })
        .then(function (d) {
            self.disabled = false;
            if (d.success) { \$(modal).modal('hide'); window.location.reload(); }
            else { showAlert(d.message || 'Save failed'); }
        })
        .catch(function () { self.disabled = false; showAlert('Request failed, please retry.'); });
    });
})(window.jQuery);
JS);
?>
