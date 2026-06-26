<?php

use app\common\models\rbac\Staff;
use app\common\services\rbac\RbacDefaults;
use yii\helpers\Html;
use yii\helpers\Json;

/** @var yii\web\View $this */
/** @var Staff[] $staffList */
/** @var array $filters */
/** @var array $departmentOptions */
/** @var array $statusOptions */
/** @var array $roleNames */
/** @var array $wechatBindMap */
/** @var callable $rbacRoute */
/** @var callable $rbacUrl */

$this->title = 'Staff Members';
$success = Yii::$app->session->getFlash('success');
$error   = Yii::$app->session->getFlash('error');

$dataUrl      = $rbacUrl('data');
$saveUrl      = $rbacUrl('save');
$statusUrl    = $rbacUrl('status', ['id' => '__ID__']);
$resetPwdUrl  = $rbacUrl('reset-password', ['id' => '__ID__']);
$csrfParam    = Yii::$app->request->csrfParam;
$csrfToken    = Yii::$app->request->csrfToken;

$jsConfig = Json::htmlEncode([
    'dataUrl'     => $dataUrl,
    'saveUrl'     => $saveUrl,
    'statusUrl'   => $statusUrl,
    'resetPwdUrl' => $resetPwdUrl,
    'csrfParam'   => $csrfParam,
    'csrfToken'   => $csrfToken,
]);
?>
<?php if ($success): ?>
    <div class="alert alert-success"><?= Html::encode($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= Html::encode($error) ?></div>
<?php endif; ?>

<div class="row rbac-list-page rbac-staff-page">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="card-title mb-0">Staff List</h3>
                <div class="admin-card-actions">
                    <button type="button" class="btn btn-primary btn-sm" id="staff-add-btn">
                        <i class="fas fa-plus mr-1"></i>Add Staff
                    </button>
                </div>
            </div>
            <div class="card-body">
                <?= Html::beginForm($rbacRoute('index'), 'get', ['class' => 'admin-filter-toolbar']) ?>
                    <div class="form-group">
                        <label class="sr-only" for="staff-filter-keyword">Nickname / Phone</label>
                        <?= Html::textInput('keyword', (string)$filters['keyword'], [
                            'class' => 'form-control',
                            'id' => 'staff-filter-keyword',
                            'placeholder' => 'Nickname / Phone',
                        ]) ?>
                    </div>
                    <div class="form-group">
                        <label class="sr-only" for="staff-filter-dept">Department</label>
                        <?= Html::dropDownList('dept_id', (int)$filters['dept_id'], $departmentOptions, [
                            'class' => 'form-control',
                            'id' => 'staff-filter-dept',
                        ]) ?>
                    </div>
                    <div class="form-group">
                        <label class="sr-only" for="staff-filter-status">Status</label>
                        <?= Html::dropDownList('status', (string)$filters['status'], $statusOptions, [
                            'class' => 'form-control',
                            'id' => 'staff-filter-status',
                        ]) ?>
                    </div>
                    <div class="form-group">
                        <?= Html::submitButton('<i class="fas fa-search mr-1"></i>Filter', ['class' => 'btn btn-secondary']) ?>
                        <?= Html::a('<i class="fas fa-undo mr-1"></i>Reset', $rbacRoute('index'), ['class' => 'btn btn-link']) ?>
                    </div>
                <?= Html::endForm() ?>

                <div class="table-responsive admin-table-container rbac-table-container">
                    <table class="table table-bordered table-hover table-sm mb-0 rbac-admin-table rbac-staff-table">
                        <thead>
                        <tr>
                            <th style="width:70px;">ID</th>
                            <th>Nickname</th>
                            <th>Phone</th>
                            <th>Login Name</th>
                            <th>Department</th>
                            <th>Role</th>
                            <th>Supervisor</th>
                            <th style="width:100px;">WeChat</th>
                            <th style="width:90px;">Status</th>
                            <th style="width:190px;">Actions</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (!$staffList): ?>
                            <tr>
                                <td colspan="10" class="admin-empty-state">No staff members found.</td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($staffList as $staff): ?>
                            <?php
                            $staffId  = (int)$staff->uid;
                            $isActive = (int)$staff->status === RbacDefaults::STATUS_ACTIVE;
                            $roles    = $roleNames[$staffId] ?? [];
                            ?>
                            <tr data-staff-id="<?= $staffId ?>">
                                <td class="admin-nowrap-cell"><?= Html::encode((string)$staffId) ?></td>
                                <td class="admin-long-text-cell"><?= Html::encode((string)$staff->nickname) ?></td>
                                <td class="admin-nowrap-cell"><?= Html::encode((string)$staff->mobile) ?></td>
                                <td class="admin-long-text-cell"><?= Html::encode((string)$staff->login_name) ?></td>
                                <td class="admin-long-text-cell"><?= Html::encode($staff->department ? (string)$staff->department->name : '-') ?></td>
                                <td class="admin-long-text-cell"><?= Html::encode($roles ? implode('，', $roles) : '-') ?></td>
                                <td class="admin-long-text-cell"><?= Html::encode($staff->superior ? (string)$staff->superior->nickname : '-') ?></td>
                                <td class="admin-nowrap-cell">
                                    <span class="badge admin-status-badge <?= !empty($wechatBindMap[$staffId]) ? 'badge-success is-active' : 'badge-secondary is-muted' ?>">
                                        <?= Html::encode(!empty($wechatBindMap[$staffId]) ? 'Bound' : 'Unbound') ?>
                                    </span>
                                </td>
                                <td class="admin-nowrap-cell"><?= $this->render('../_status', ['status' => (int)$staff->status]) ?></td>
                                <td>
                                    <div class="d-flex flex-wrap align-items-center">
                                        <button type="button"
                                                class="btn btn-outline-secondary btn-sm mr-1 mb-1 staff-edit-btn"
                                                data-id="<?= $staffId ?>">Edit</button>
                                        <button type="button"
                                                class="btn btn-sm mr-1 mb-1 staff-status-btn <?= $isActive ? 'btn-outline-warning' : 'btn-outline-success' ?>"
                                                data-id="<?= $staffId ?>"
                                                data-target-status="<?= $isActive ? RbacDefaults::STATUS_INACTIVE : RbacDefaults::STATUS_ACTIVE ?>"
                                                data-label="<?= Html::encode($isActive ? 'Disable' : 'Enable') ?>">
                                            <?= Html::encode($isActive ? 'Disable' : 'Enable') ?>
                                        </button>
                                        <button type="button"
                                                class="btn btn-outline-secondary btn-sm mr-1 mb-1 staff-reset-pwd-btn"
                                                data-id="<?= $staffId ?>">Reset Password</button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 新增/编辑员工弹窗 -->
<div class="modal fade" id="staff-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="staff-modal-title">Add Staff</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div id="staff-modal-alert" class="alert alert-danger" style="display:none;"></div>
                <div class="alert alert-info" style="font-size:.85rem;">
                    Password is required for new staff; leave blank when editing to keep the current password. The supervisor cannot be the staff member themselves or their subordinates.
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Nickname <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="sf-nickname" maxlength="50">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Phone <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="sf-mobile" maxlength="20">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Login Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="sf-login-name" maxlength="50">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" class="form-control" id="sf-email" maxlength="100">
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label id="sf-pwd-label">Password <span class="text-danger">*</span></label>
                    <input type="password" class="form-control" id="sf-password" maxlength="50"
                           autocomplete="new-password" placeholder="Enter at least 6 characters">
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Gender</label>
                            <select class="form-control" id="sf-sex">
                                <option value="0">Unknown</option>
                                <option value="1">Male</option>
                                <option value="2">Female</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Department</label>
                            <select class="form-control" id="sf-dept-id"></select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Supervisor</label>
                            <select class="form-control" id="sf-superior-id"></select>
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label>Authorized Apps</label>
                    <div id="sf-app-list" class="admin-form-check-list border rounded p-2"
                         style="min-height:40px;">
                        <div class="text-muted">Loading…</div>
                    </div>
                    <small class="form-text text-muted">Authorized apps control which apps the staff member can log into and switch between; roles are not automatically assigned.</small>
                </div>
                <div class="form-group mb-0">
                    <label>Roles (Current App)</label>
                    <div id="sf-role-list" class="admin-form-check-list border rounded p-2"
                         style="min-height:40px;">
                        <div class="text-muted">Loading…</div>
                    </div>
                    <small class="form-text text-muted">Only roles in the current RBAC context, filtered by department.</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="staff-save-btn">Save</button>
            </div>
        </div>
    </div>
</div>

<!-- 重置密码结果弹窗 -->
<div class="modal fade" id="staff-pwd-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Password Reset Successful</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <p class="mb-1">New password:</p>
                <p class="font-weight-bold text-center" id="staff-new-pwd" style="font-size:1.3rem;letter-spacing:.1em;"></p>
                <small class="text-muted">Please share this password with the staff member. It will only be shown once.</small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php
$this->registerJs(<<<JS
(function ($) {
    var CFG       = {$jsConfig};
    var currentId = 0;
    var modal     = document.getElementById('staff-modal');
    var pwdModal  = document.getElementById('staff-pwd-modal');
    var alertBox  = document.getElementById('staff-modal-alert');
    var titleEl   = document.getElementById('staff-modal-title');
    var pwdLbl    = document.getElementById('sf-pwd-label');
    var pwdInp    = document.getElementById('sf-password');
    var deptSel   = document.getElementById('sf-dept-id');
    var roleList  = document.getElementById('sf-role-list');
    var appList   = document.getElementById('sf-app-list');

    function esc(s) {
        return String(s)
            .replace(/&/g,'&amp;').replace(/</g,'&lt;')
            .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function showAlert(msg) {
        alertBox.textContent = msg;
        alertBox.style.display = '';
    }

    function hideAlert() { alertBox.style.display = 'none'; }

    function postJSON(url, data) {
        var body = new URLSearchParams();
        body.append(CFG.csrfParam, CFG.csrfToken);
        Object.keys(data).forEach(function (k) {
            var v = data[k];
            if (Array.isArray(v)) {
                v.forEach(function (item) { body.append(k + '[]', item); });
            } else {
                body.append(k, v);
            }
        });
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
            el.value = opt.value;
            el.textContent = opt.label;
            if (String(opt.value) === String(selectedVal)) { el.selected = true; }
            sel.appendChild(el);
        });
    }

    function buildAppList(apps, selectedIds) {
        var sel = {};
        selectedIds.forEach(function (id) { sel[id] = true; });
        if (!apps.length) {
            appList.innerHTML = '<div class="text-muted">No applications available.</div>';
            return;
        }
        appList.innerHTML = apps.map(function (app) {
            var chk = sel[app.value] ? ' checked' : '';
            return '<label class="d-block mb-1">' +
                '<input type="checkbox" class="sf-app-chk" value="' + app.value + '"' + chk + '> ' +
                '<span>' + esc(app.label) + '</span></label>';
        }).join('');
    }

    function buildRoleList(roles, selectedIds) {
        var sel = {};
        selectedIds.forEach(function (id) { sel[id] = true; });
        if (!roles.length) {
            roleList.innerHTML = '<div class="text-muted">No roles available.</div>';
            return;
        }
        roleList.innerHTML = roles.map(function (r) {
            var chk = sel[r.id] ? ' checked' : '';
            return '<label class="d-block mb-1" data-role-dept-id="' + r.dept_id + '">' +
                '<input type="checkbox" class="sf-role-chk" value="' + r.id + '"' + chk + '> ' +
                '<span>' + esc(r.label) + '</span></label>';
        }).join('');
    }

    function filterRoles() {
        var deptId = String(deptSel.value || '');
        var items  = roleList.querySelectorAll('[data-role-dept-id]');
        items.forEach(function (item) {
            var visible = !deptId || deptId === '0' ||
                String(item.getAttribute('data-role-dept-id')) === deptId;
            item.style.display = visible ? '' : 'none';
            if (!visible) {
                var chk = item.querySelector('input[type="checkbox"]');
                if (chk) { chk.checked = false; }
            }
        });
    }

    deptSel.addEventListener('change', filterRoles);

    function openModal(id) {
        currentId = id;
        hideAlert();
        document.getElementById('sf-nickname').value   = '';
        document.getElementById('sf-mobile').value     = '';
        document.getElementById('sf-login-name').value = '';
        document.getElementById('sf-email').value      = '';
        pwdInp.value = '';
        document.getElementById('sf-sex').value = '0';
        deptSel.innerHTML     = '<option>Loading…</option>';
        document.getElementById('sf-superior-id').innerHTML = '<option>Loading…</option>';
        appList.innerHTML  = '<div class="text-muted">Loading…</div>';
        roleList.innerHTML = '<div class="text-muted">Loading…</div>';

        if (id > 0) {
            titleEl.textContent = 'Edit Staff';
            pwdLbl.innerHTML    = 'Password <small class="text-muted font-weight-normal">(leave blank to keep current)</small>';
            pwdInp.placeholder  = 'Leave blank to keep current password';
        } else {
            titleEl.textContent = 'Add Staff';
            pwdLbl.innerHTML    = 'Password <span class="text-danger">*</span>';
            pwdInp.placeholder  = 'Enter at least 6 characters';
        }

        \$(modal).modal('show');

        fetch(CFG.dataUrl + '?id=' + id, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (!d.success) { showAlert(d.message || 'Load failed'); return; }
                var s    = d.staff;
                var opts = d.options;

                document.getElementById('sf-nickname').value   = s.nickname;
                document.getElementById('sf-mobile').value     = s.mobile;
                document.getElementById('sf-login-name').value = s.login_name;
                document.getElementById('sf-email').value      = s.email;
                document.getElementById('sf-sex').value        = String(s.sex);

                buildOptions(deptSel, opts.departments, s.dept_id);
                buildOptions(document.getElementById('sf-superior-id'), opts.superiors, s.superior_id);
                buildAppList(opts.applications, s.app_ids);
                buildRoleList(opts.roles, s.role_ids);
                filterRoles();
            })
            .catch(function () { showAlert('Failed to load data, please close and try again.'); });
    }

    document.getElementById('staff-add-btn').addEventListener('click', function () {
        openModal(0);
    });

    document.addEventListener('click', function (e) {
        var editBtn = e.target.closest('.staff-edit-btn');
        if (editBtn) {
            openModal(parseInt(editBtn.getAttribute('data-id') || '0', 10));
        }
    });

    // 保存
    document.getElementById('staff-save-btn').addEventListener('click', function () {
        hideAlert();
        var self = this;
        self.disabled = true;

        var appIds  = [];
        appList.querySelectorAll('.sf-app-chk:checked').forEach(function (c) { appIds.push(c.value); });
        var roleIds = [];
        roleList.querySelectorAll('.sf-role-chk:checked').forEach(function (c) { roleIds.push(c.value); });

        postJSON(CFG.saveUrl, {
            id:         currentId,
            nickname:   document.getElementById('sf-nickname').value,
            mobile:     document.getElementById('sf-mobile').value,
            login_name: document.getElementById('sf-login-name').value,
            email:      document.getElementById('sf-email').value,
            password:   pwdInp.value,
            sex:        document.getElementById('sf-sex').value,
            dept_id:    deptSel.value,
            superior_id:document.getElementById('sf-superior-id').value,
            app_ids:    appIds,
            role_ids:   roleIds,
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

    // 状态切换
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.staff-status-btn');
        if (!btn) { return; }
        var label = btn.getAttribute('data-label') || 'Toggle';
        if (!window.confirm('Confirm ' + label + ' this staff member?')) { return; }
        var id     = btn.getAttribute('data-id');
        var status = btn.getAttribute('data-target-status');
        var url    = CFG.statusUrl.replace('__ID__', id);
        btn.disabled = true;
        postJSON(url, { status: status })
            .then(function () { window.location.reload(); })
            .catch(function () { btn.disabled = false; alert('Request failed, please retry.'); });
    });

    // 重置密码
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.staff-reset-pwd-btn');
        if (!btn) { return; }
        if (!window.confirm('Confirm reset password for this staff member?')) { return; }
        var id  = btn.getAttribute('data-id');
        var url = CFG.resetPwdUrl.replace('__ID__', id);
        btn.disabled = true;
        postJSON(url, {})
            .then(function (d) {
                btn.disabled = false;
                if (d.success) {
                    document.getElementById('staff-new-pwd').textContent = d.password || '';
                    \$(pwdModal).modal('show');
                } else {
                    alert(d.message || 'Password reset failed');
                }
            })
            .catch(function () { btn.disabled = false; alert('Request failed, please retry.'); });
    });
})(window.jQuery);
JS);
?>
