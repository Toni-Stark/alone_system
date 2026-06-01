(function () {
    'use strict';

    var root = document.querySelector('[data-infosec-dns-page]');
    if (!root) {
        return;
    }

    if (root.__infosecDnsBound) {
        return;
    }

    var selectAll = root.querySelector('[data-role="select-all"]');
    var rowChecks = root.querySelectorAll('[data-role="row-check"]');
    var batchStatus = root.querySelector('[data-role="batch-status"]');
    var batchSubmit = root.querySelector('[data-role="batch-submit"]');
    var exportSubmit = root.querySelector('[data-role="export-submit"]');
    var notice = root.querySelector('[data-role="notice"]');
    var batchStatusUrl = root.getAttribute('data-batch-status-url') || '';
    var exportLimit = Number(root.getAttribute('data-export-limit') || '0');

    root.__infosecDnsBound = true;

    function asArray(nodes) {
        return Array.prototype.slice.call(nodes || []);
    }

    function selectedIds() {
        return asArray(rowChecks).filter(function (input) {
            return input.checked;
        }).map(function (input) {
            return input.value;
        });
    }

    function setNotice(message, type) {
        if (!notice) {
            return;
        }

        notice.textContent = message;
        notice.className = 'infosec-dns-alert alert';
        notice.classList.add(type === 'error' ? 'alert-warning' : 'alert-info');
        notice.classList.toggle('d-none', message === '');
    }

    function updateSelectAll() {
        var checks = asArray(rowChecks);
        var checkedCount = selectedIds().length;

        if (!selectAll) {
            return;
        }

        selectAll.checked = checks.length > 0 && checkedCount === checks.length;
        selectAll.indeterminate = checkedCount > 0 && checkedCount < checks.length;
    }

    function getMetaContent(name) {
        var meta = document.querySelector('meta[name="' + name + '"]');
        return meta ? meta.getAttribute('content') || '' : '';
    }

    function csrfParam() {
        return root.getAttribute('data-csrf-param') || getMetaContent('csrf-param');
    }

    function csrfToken() {
        return root.getAttribute('data-csrf-token') || getMetaContent('csrf-token');
    }

    function buildPayload(ids, status) {
        var payload = {
            ids: ids,
            filter_status: status
        };
        var param = csrfParam();
        var token = csrfToken();

        if (param !== '' && token !== '') {
            payload[param] = token;
        }

        return payload;
    }

    function submitBatchStatus() {
        var ids = selectedIds();
        var status = batchStatus ? batchStatus.value : '';
        var token = csrfToken();
        var headers = {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        };

        if (batchStatusUrl === '') {
            setNotice('批量状态接口未配置。', 'error');
            return;
        }

        if (ids.length === 0) {
            setNotice('请先选择要操作的数据。', 'error');
            return;
        }

        if (status === '') {
            setNotice('请选择批量处理状态。', 'error');
            return;
        }

        if (!window.confirm('确认更新已选 ' + ids.length + ' 条数据的处理状态？')) {
            return;
        }

        if (token !== '') {
            headers['X-CSRF-Token'] = token;
        }

        batchSubmit.disabled = true;
        setNotice('', 'info');

        fetch(batchStatusUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: headers,
            body: JSON.stringify(buildPayload(ids, status))
        }).then(function (response) {
            return response.json().catch(function () {
                return {
                    success: false,
                    message: '服务器返回格式不正确。'
                };
            });
        }).then(function (payload) {
            var message = payload && payload.message ? String(payload.message) : '';
            if (payload && payload.success) {
                setNotice(message || '状态更新完成，页面即将刷新。', 'info');
                window.setTimeout(function () {
                    window.location.reload();
                }, 600);
                return;
            }

            setNotice(message || '状态更新失败。', 'error');
        }).catch(function () {
            setNotice('状态更新请求失败，请稍后重试。', 'error');
        }).finally(function () {
            batchSubmit.disabled = false;
        });
    }

    if (selectAll) {
        selectAll.addEventListener('change', function () {
            asArray(rowChecks).forEach(function (input) {
                input.checked = selectAll.checked;
            });
            updateSelectAll();
        });
    }

    asArray(rowChecks).forEach(function (input) {
        input.addEventListener('change', updateSelectAll);
    });

    if (batchSubmit && batchStatus) {
        batchSubmit.addEventListener('click', submitBatchStatus);
    }

    if (exportSubmit) {
        exportSubmit.addEventListener('click', function (event) {
            var count = asArray(rowChecks).length;
            var limitText = exportLimit > 0 ? String(exportLimit) : '系统';
            var message = '将按当前筛选条件导出数据，单次上限 ' + limitText + ' 条。';

            if (count === 0) {
                message += ' 当前筛选没有可见数据，仍继续导出？';
            } else {
                message += ' 是否继续？';
            }

            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    }

    updateSelectAll();
}());
