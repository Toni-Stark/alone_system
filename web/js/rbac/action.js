(function (window, $) {
    'use strict';

    function normalizeUrlList(value) {
        var seen = {};
        var urls = [];

        String(value || '').split(/\r\n|\r|\n/).forEach(function (line) {
            var url = $.trim(line);
            if (!url || seen[url]) {
                return;
            }

            seen[url] = true;
            urls.push(url);
        });

        return urls.join('\n');
    }

    function bindUrlNormalize() {
        $('[data-action-url]').closest('form').off('submit.rbacActionUrl').on('submit.rbacActionUrl', function () {
            var $url = $(this).find('[data-action-url]');
            $url.val(normalizeUrlList($url.val()));
        });
    }

    function bindStatusConfirm() {
        $('[data-action-status-submit]').closest('form').off('submit.rbacActionStatus').on('submit.rbacActionStatus', function () {
            var label = $.trim($(this).find('[data-action-status-submit]').text());

            return window.confirm('确认' + label + '该权限？');
        });
    }

    window.rbacActionForm = {
        init: function () {
            bindUrlNormalize();
            bindStatusConfirm();
        },
        normalize: normalizeUrlList
    };

    $(function () {
        bindUrlNormalize();
        bindStatusConfirm();
    });
})(window, window.jQuery);
