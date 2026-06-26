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

$this->title = '员工管理';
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
                <h3 class="card-title mb-0">员工列表</h3>
                <div class="admin-card-actions">
                    <button type="button" class="btn btn-primary btn-sm" id="staff-add-btn">
                        <i class="fas fa-plus mr-1"></i>新增员工
                    </button>
                </div>
            </div>
            <div class="card-body">
                <?= Html::beginForm($rbacRoute('index'), 'get', ['class' => 'admin-filter-toolbar']) ?>
                    <div class="form-group">
                        <label class="sr-only" for="staff-filter-keyword">昵称 / 手机号</label>
                        <?= Html::textInput('keyword', (string)$filters['keyword'], [
                            'class' => 'form-control',
                            'id' => 'staff-filter-keyword',
                            'placeholder' => '昵称 / 手机号',
                        ]) ?>
                    </div>
                    <div class="form-group">
                        <label class="sr-only" for="staff-filter-dept">部门</label>
                        <?= Html::dropDownList('dept_id', (int)$filters['dept_id'], $departmentOptions, [
                            'class' => 'form-control',
                            'id' => 'staff-filter-dept',
                        ]) ?>
                    </div>
                    <div class="form-group">
                        <label class="sr-only" for="staff-filter-status">状态</label>
                        <?= Html::dropDownList('status', (string)$filters['status'], $statusOptions, [
                            'class' => 'form-control',
                            'id' => 'staff-filter-status',
                        ]) ?>
                    </div>
                    <div class="form-group">
                        <?= Html::submitButton('<i class="fas fa-search mr-1"></i>筛选', ['class' => 'btn btn-secondary']) ?>
                        <?= Html::a('<i class="fas fa-undo mr-1"></i>重置', $rbacRoute('index'), ['class' => 'btn btn-link']) ?>
                    </div>
                <?= Html::endForm() ?>

                <div class="table-responsive admin-table-container rbac-table-container">
                    <table class="table table-bordered table-hover table-sm mb-0 rbac-admin-table rbac-staff-table">
                        <thead>
                        <tr>
                            <th style="width:70px;">ID</th>
                            <th>昵称</th>
                            <th>手机号</th>
                            <th>登录名</th>
                            <th>部门</th>
                            <th>岗位</th>
                            <th>直属上级</th>
                            <th style="width:100px;">微信绑定</th>
                            <th style="width:90px;">状态</th>
                            <th style="width:190px;">操作</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (!$staffList): ?>
                            <tr>
                                <td colspan="10" class="admin-empty-state">暂无员工。</td>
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
                                        <?= Html::encode(!empty($wechatBindMap[$staffId]) ? '已绑定' : '未绑定') ?>
                                    </span>
                                </td>
                                <td class="admin-nowrap-cell"><?= $this->render('../_status', ['status' => (int)$staff->status]) ?></td>
                                <td>
                                    <div class="d-flex flex-wrap align-items-center">
                                        <button type="button"
                                                class="btn btn-outline-secondary btn-sm mr-1 mb-1 staff-edit-btn"
                                                data-id="<?= $staffId ?>">编辑</button>
                                        <button type="button"
                                                class="btn btn-sm mr-1 mb-1 staff-status-btn <?= $isActive ? 'btn-outline-warning' : 'btn-outline-success' ?>"
                                                data-id="<?= $staffId ?>"
                                                data-target-status="<?= $isActive ? RbacDefaults::STATUS_INACTIVE : RbacDefaults::STATUS_ACTIVE ?>"
                                                data-label="<?= Html::encode($isActive ? '禁用' : '启用') ?>">
                                            <?= Html::encode($isActive ? '禁用' : '启用') ?>
                                        </button>
                                        <button type="button"
                                                class="btn btn-outline-secondary btn-sm mr-1 mb-1 staff-reset-pwd-btn"
                                                data-id="<?= $staffId ?>">重置密码</button>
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
                <h5 class="modal-title" id="staff-modal-title">新增员工</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div id="staff-modal-alert" class="alert alert-danger" style="display:none;"></div>
                <div class="alert alert-info" style="font-size:.85rem;">
                    新增员工必须设置密码；编辑时密码留空则保持不变。直属上级不能选择当前员工或其下级员工。
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>昵称 <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="sf-nickname" maxlength="50">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>手机号 <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="sf-mobile" maxlength="20">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>登录名 <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="sf-login-name" maxlength="50">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>邮箱</label>
                            <input type="email" class="form-control" id="sf-email" maxlength="100">
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label id="sf-pwd-label">密码 <span class="text-danger">*</span></label>
                    <input type="password" class="form-control" id="sf-password" maxlength="50"
                           autocomplete="new-password" placeholder="请输入至少 6 位密码">
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>性别</label>
                            <select class="form-control" id="sf-sex">
                                <option value="0">未知</option>
                                <option value="1">男</option>
                                <option value="2">女</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>部门</label>
                            <select class="form-control" id="sf-dept-id"></select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>直属上级</label>
                            <select class="form-control" id="sf-superior-id"></select>
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label>授权应用</label>
                    <div id="sf-app-list" class="admin-form-check-list border rounded p-2"
                         style="min-height:40px;">
                        <div class="text-muted">加载中…</div>
                    </div>
                    <small class="form-text text-muted">授权应用用于控制员工可登录和切换的应用；不会自动绑定岗位。</small>
                </div>
                <div class="form-group mb-0">
                    <label>当前应用岗位</label>
                    <div id="sf-role-list" class="admin-form-check-list border rounded p-2"
                         style="min-height:40px;">
                        <div class="text-muted">加载中…</div>
                    </div>
                    <small class="form-text text-muted">仅绑定当前 RBAC 管理应用上下文内的岗位，并按所属部门过滤。</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">取消</button>
                <button type="button" class="btn btn-primary" id="staff-save-btn">保存</button>
            </div>
        </div>
    </div>
</div>

<!-- 重置密码结果弹窗 -->
<div class="modal fade" id="staff-pwd-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">重置密码成功</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <p class="mb-1">新密码为：</p>
                <p class="font-weight-bold text-center" id="staff-new-pwd" style="font-size:1.3rem;letter-spacing:.1em;"></p>
                <small class="text-muted">请将新密码告知员工，密码仅此一次显示。</small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">关闭</button>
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
            appList.innerHTML = '<div class="text-muted">暂无可用应用。</div>';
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
            roleList.innerHTML = '<div class="text-muted">暂无可绑定岗位。</div>';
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
        deptSel.innerHTML     = '<option>加载中…</option>';
        document.getElementById('sf-superior-id').innerHTML = '<option>加载中…</option>';
        appList.innerHTML  = '<div class="text-muted">加载中…</div>';
        roleList.innerHTML = '<div class="text-muted">加载中…</div>';

        if (id > 0) {
            titleEl.textContent = '编辑员工';
            pwdLbl.innerHTML    = '密码 <small class="text-muted font-weight-normal">（留空则不修改）</small>';
            pwdInp.placeholder  = '留空则不修改密码';
        } else {
            titleEl.textContent = '新增员工';
            pwdLbl.innerHTML    = '密码 <span class="text-danger">*</span>';
            pwdInp.placeholder  = '请输入至少 6 位密码';
        }

        \$(modal).modal('show');

        fetch(CFG.dataUrl + '?id=' + id, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (!d.success) { showAlert(d.message || '加载失败'); return; }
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
            .catch(function () { showAlert('加载数据失败，请关闭后重试。'); });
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
                showAlert(d.message || '保存失败');
            }
        })
        .catch(function () { self.disabled = false; showAlert('请求失败，请重试。'); });
    });

    // 状态切换
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.staff-status-btn');
        if (!btn) { return; }
        var label = btn.getAttribute('data-label') || '切换';
        if (!window.confirm('确认' + label + '该员工？')) { return; }
        var id     = btn.getAttribute('data-id');
        var status = btn.getAttribute('data-target-status');
        var url    = CFG.statusUrl.replace('__ID__', id);
        btn.disabled = true;
        postJSON(url, { status: status })
            .then(function () { window.location.reload(); })
            .catch(function () { btn.disabled = false; alert('请求失败，请重试。'); });
    });

    // 重置密码
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.staff-reset-pwd-btn');
        if (!btn) { return; }
        if (!window.confirm('确认重置该员工密码？')) { return; }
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
                    alert(d.message || '重置密码失败');
                }
            })
            .catch(function () { btn.disabled = false; alert('请求失败，请重试。'); });
    });
})(window.jQuery);
JS);
?>
