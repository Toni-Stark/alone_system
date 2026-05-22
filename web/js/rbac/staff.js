(function (window, $) {
    'use strict';

    function refreshRoleVisibility() {
        var departmentId = String($('#staff-dept-id').val() || '');
        var $roleItems = $('#staff-role-list [data-role-dept-id]');

        if (!$roleItems.length) {
            return;
        }

        $roleItems.each(function () {
            var $item = $(this);
            var visible = !departmentId || String($item.data('role-dept-id')) === departmentId;
            $item.toggle(visible);
            if (!visible) {
                $item.find('input[type="checkbox"]').prop('checked', false);
            }
        });
    }

    function bindStatusConfirm() {
        $('[data-staff-status-submit]').closest('form').off('submit.rbacStaff').on('submit.rbacStaff', function () {
            var label = $.trim($(this).find('[data-staff-status-submit]').text());

            return window.confirm('确认' + label + '该员工？');
        });
    }

    window.rbacStaffForm = {
        init: function () {
            var $department = $('#staff-dept-id');
            if ($department.length) {
                $department.on('change', refreshRoleVisibility);
                refreshRoleVisibility();
            }

            bindStatusConfirm();
        }
    };

    $(bindStatusConfirm);
})(window, window.jQuery);
