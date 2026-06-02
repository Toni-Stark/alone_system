(function (window, $) {
    'use strict';

    var state = {
        checked: {},
        tree: []
    };

    function html(value) {
        return $('<div>').text(value == null ? '' : String(value)).html();
    }

    function csrfData() {
        var name = $('meta[name="csrf-param"]').attr('content');
        var token = $('meta[name="csrf-token"]').attr('content');
        var data = {};

        if (name && token) {
            data[name] = token;
        }

        return data;
    }

    function showMessage(type, message) {
        $('#auth-message')
            .removeClass('d-none alert-success alert-danger alert-info')
            .addClass(type === 'success' ? 'alert-success' : 'alert-danger')
            .text(message || '');
    }

    function clearMessage() {
        $('#auth-message').addClass('d-none').text('');
    }

    function appendOption($select, value, label) {
        $select.append($('<option>', {
            value: String(value),
            text: label
        }));
    }

    function buildRoleLabels(roles) {
        var children = {};
        var labels = {};

        roles.forEach(function (role) {
            var pid = parseInt(role.pid || 0, 10);
            if (!children[pid]) {
                children[pid] = [];
            }
            children[pid].push(role);
        });

        function walk(pid, level) {
            (children[pid] || []).forEach(function (role) {
                var id = parseInt(role.id, 10);
                labels[id] = new Array(level + 1).join('— ') + role.name;
                walk(id, level + 1);
            });
        }
        walk(0, 0);

        return labels;
    }

    function refreshRoles() {
        var $department = $('#auth-department-id');
        var $role = $('#auth-role-id');
        var department_id = $department.val();
        var url = $department.data('role-url');

        clearMessage();
        resetAuthorization('请选择岗位。');
        $role.empty();
        appendOption($role, '', department_id ? '加载中...' : '请先选择部门');

        if (!department_id || !url) {
            return;
        }

        $.getJSON(url, {department_id: department_id}).done(function (response) {
            var roles = response && response.code === 0 && $.isArray(response.data) ? response.data : [];
            var labels = buildRoleLabels(roles);

            $role.empty();
            appendOption($role, '', roles.length ? '请选择岗位' : '该部门暂无岗位');
            roles.forEach(function (role) {
                appendOption($role, role.id, labels[role.id] || role.name);
            });
        }).fail(function () {
            $role.empty();
            appendOption($role, '', '岗位加载失败');
        });
    }

    function refreshAuthorization() {
        var $role = $('#auth-role-id');
        var role_id = $role.val();
        var url = $role.data('actions-url');

        clearMessage();
        if (!role_id || !url) {
            resetAuthorization('请选择岗位。');
            return;
        }

        $('#auth-action-tree').html('<div class="text-muted">权限加载中...</div>');
        $('#auth-save-button').prop('disabled', true);

        $.getJSON(url, {role_id: role_id}).done(function (response) {
            if (!response || response.code !== 0) {
                resetAuthorization(response && response.message ? response.message : '权限加载失败。');
                return;
            }

            var data = response.data || {};
            state.checked = checkedMap(data.checked || []);
            state.tree = data.tree || [];
            renderActionTree(state.tree);
            renderStaff(data.staff || []);
            $('#auth-save-button').prop('disabled', false);
        }).fail(function () {
            resetAuthorization('权限加载失败。');
        });
    }

    function checkedMap(checked) {
        var map = {};
        checked.forEach(function (id) {
            id = parseInt(id, 10);
            if (id > 0) {
                map[id] = true;
            }
        });

        return map;
    }

    function resetAuthorization(message) {
        state.checked = {};
        state.tree = [];
        $('#auth-action-tree').html('<div class="text-muted">' + html(message || '暂无权限。') + '</div>');
        $('#auth-staff-list').html('<div class="list-group-item text-muted">请选择岗位。</div>');
        $('#auth-save-button').prop('disabled', true);
        updateCheckedCount();
    }

    function renderActionTree(tree) {
        var $tree = $('#auth-action-tree');
        var output = [];

        if (!tree.length) {
            $tree.html('<div class="text-muted">暂无可授权权限。</div>');
            updateCheckedCount();
            return;
        }

        tree.forEach(function (level1, level1Index) {
            output.push('<div class="border rounded mb-3 auth-level1">');
            output.push('<div class="bg-light px-3 py-2 font-weight-bold">' + html(level1.label || level1.name || ('分组 ' + (level1Index + 1))) + '</div>');
            output.push('<div class="p-3">');
            (level1.children || []).forEach(function (level2, level2Index) {
                var groupId = 'auth-group-' + level1Index + '-' + level2Index;
                output.push('<div class="mb-3 auth-level2">');
                output.push('<div class="custom-control custom-checkbox mb-2">');
                output.push('<input type="checkbox" class="custom-control-input auth-group-check" id="' + groupId + '">');
                output.push('<label class="custom-control-label font-weight-bold" for="' + groupId + '">' + html(level2.label || level2.name || '未分组') + '</label>');
                output.push('</div>');
                output.push('<div class="pl-4">');
                (level2.children || []).forEach(function (action) {
                    output.push(renderActionItem(action));
                });
                output.push('</div>');
                output.push('</div>');
            });
            output.push('</div></div>');
        });

        $tree.html(output.join(''));
        syncGroupChecks();
        updateCheckedCount();
    }

    function renderActionItem(action) {
        var id = parseInt(action.id, 10);
        var checked = state.checked[id] ? ' checked' : '';
        var urls = action.url_items || [];
        var output = [];

        output.push('<div class="custom-control custom-checkbox mb-2 auth-action-item">');
        output.push('<input type="checkbox" class="custom-control-input auth-action-check" name="action_ids[]" value="' + id + '" id="auth-action-' + id + '"' + checked + '>');
        output.push('<label class="custom-control-label" for="auth-action-' + id + '">');
        output.push('<span class="font-weight-bold">' + html(action.title || ('权限 ' + id)) + '</span>');
        output.push('<span class="text-muted small ml-2">ID: ' + id + '</span>');
        output.push('</label>');
        if (urls.length) {
            output.push('<div class="small text-muted mt-1 ml-4">');
            urls.forEach(function (url) {
                output.push('<code class="mr-2">' + html(url) + '</code>');
            });
            output.push('</div>');
        }
        output.push('</div>');

        return output.join('');
    }

    function renderStaff(staff) {
        var output = [];

        if (!staff.length) {
            $('#auth-staff-list').html('<div class="list-group-item text-muted">当前岗位暂无有效员工。</div>');
            return;
        }

        staff.forEach(function (item) {
            output.push('<div class="list-group-item">');
            output.push('<div class="font-weight-bold">' + html(item.nickname || item.login_name || ('员工 ' + item.uid)) + '</div>');
            output.push('<div class="small text-muted">' + html(item.department_name || '-') + ' / ' + html(item.mobile || '-') + '</div>');
            output.push('</div>');
        });

        $('#auth-staff-list').html(output.join(''));
    }

    function syncGroupChecks() {
        $('.auth-level2').each(function () {
            var $group = $(this);
            var $items = $group.find('.auth-action-check');
            var $groupCheck = $group.find('.auth-group-check');
            var checkedCount = $items.filter(':checked').length;

            $groupCheck.prop('checked', $items.length > 0 && checkedCount === $items.length);
            $groupCheck.prop('indeterminate', checkedCount > 0 && checkedCount < $items.length);
        });
    }

    function updateCheckedCount() {
        var count = $('.auth-action-check:checked').length;
        $('#auth-checked-count')
            .data('checked', count)
            .text('已选 ' + count + ' 个权限。');
    }

    function saveAuthorization() {
        var role_id = $('#auth-role-id').val();
        var url = $('#auth-action-tree').data('save-url');
        var action_ids = $('.auth-action-check:checked').map(function () {
            return $(this).val();
        }).get();
        var payload = $.extend(csrfData(), {
            role_id: role_id,
            action_ids: action_ids
        });

        if (!role_id || !url) {
            showMessage('danger', '请选择岗位。');
            return;
        }

        $('#auth-save-button').prop('disabled', true).text('保存中...');
        $.ajax({
            url: url,
            type: 'POST',
            dataType: 'json',
            data: payload
        }).done(function (response) {
            if (response && response.code === 0) {
                showMessage('success', response.message || '岗位授权保存成功。');
                state.checked = checkedMap(action_ids);
                return;
            }

            showMessage('danger', response && response.message ? response.message : '岗位授权保存失败。');
        }).fail(function () {
            showMessage('danger', '岗位授权保存失败。');
        }).always(function () {
            $('#auth-save-button').prop('disabled', false).text('保存授权');
        });
    }

    function bindEvents() {
        $('#auth-department-id').on('change', refreshRoles);
        $('#auth-role-id').on('change', refreshAuthorization);
        $('#auth-save-button').on('click', saveAuthorization);

        $('#auth-action-tree')
            .on('change', '.auth-action-check', function () {
                syncGroupChecks();
                updateCheckedCount();
            })
            .on('change', '.auth-group-check', function () {
                $(this).closest('.auth-level2').find('.auth-action-check').prop('checked', $(this).prop('checked'));
                syncGroupChecks();
                updateCheckedCount();
            });
    }

    $(bindEvents);
})(window, window.jQuery);
