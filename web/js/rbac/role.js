(function (window, $) {
    'use strict';

    function appendOption($select, value, label) {
        $select.append($('<option>', {
            value: String(value),
            text: label
        }));
    }

    function buildLabels(roles) {
        var children = {};
        roles.forEach(function (role) {
            var pid = parseInt(role.pid || 0, 10);
            if (!children[pid]) {
                children[pid] = [];
            }
            children[pid].push(role);
        });

        var labels = {};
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

    function refreshParentOptions() {
        var $department = $('#role-department-id');
        var $parent = $('#role-parent-id');
        var url = $department.data('by-department-url');
        var department_id = $department.val();
        var currentParent = String($department.data('current-parent') || '0');
        var currentRole = String($parent.data('current-role') || '0');

        $parent.empty();
        appendOption($parent, 0, '顶级岗位');

        if (!department_id || !url) {
            $parent.val('0');
            return;
        }

        $.getJSON(url, {department_id: department_id}).done(function (response) {
            var roles = response && response.code === 0 && $.isArray(response.data) ? response.data : [];
            var labels = buildLabels(roles);

            roles.forEach(function (role) {
                var id = String(role.id);
                if (id === currentRole) {
                    return;
                }

                appendOption($parent, id, labels[role.id] || role.name);
            });

            if ($parent.find('option[value="' + currentParent + '"]').length) {
                $parent.val(currentParent);
            } else {
                $parent.val('0');
            }
        }).fail(function () {
            $parent.val('0');
        });
    }

    window.rbacRoleForm = {
        init: function () {
            var $department = $('#role-department-id');
            if (!$department.length || !$('#role-parent-id').length) {
                return;
            }

            $department.on('change', function () {
                $department.data('current-parent', '0');
                refreshParentOptions();
            });
        }
    };
})(window, window.jQuery);
