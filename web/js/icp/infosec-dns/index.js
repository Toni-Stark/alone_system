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
    var batchOpen = root.querySelector('[data-role="batch-open"]');
    var exportSubmit = root.querySelector('[data-role="export-submit"]');
    var provinceFilter = root.querySelector('[data-role="province-filter"]');
    var cityFilter = root.querySelector('[data-role="city-filter"]');
    var notice = root.querySelector('[data-role="notice"]');
    var pluginButtons = root.querySelectorAll('[data-role="plugin-verify"]');
    var batchStatusUrl = root.getAttribute('data-batch-status-url') || '';
    var exportLimit = Number(root.getAttribute('data-export-limit') || '0');
    var provinceCity = {};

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

    function selectedRowChecks() {
        return asArray(rowChecks).filter(function (input) {
            return input.checked;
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

    function closestRow(input) {
        if (!input) {
            return null;
        }

        if (typeof input.closest === 'function') {
            return input.closest('tr');
        }

        var node = input.parentNode;
        while (node && node !== root) {
            if (node.nodeName && node.nodeName.toLowerCase() === 'tr') {
                return node;
            }
            node = node.parentNode;
        }

        return null;
    }

    function normalizeOpenUrl(value) {
        var url = String(value || '').trim();
        var link;

        if (url === '') {
            return '';
        }

        link = document.createElement('a');
        link.href = url;

        if (link.protocol !== 'http:' && link.protocol !== 'https:') {
            return '';
        }

        return link.href;
    }

    function firstRowUrl(input) {
        var row = closestRow(input);
        var url = normalizeOpenUrl(input ? input.getAttribute('data-first-url') : '');
        var link;

        if (url !== '') {
            return url;
        }

        url = normalizeOpenUrl(row ? row.getAttribute('data-first-url') : '');
        if (url !== '') {
            return url;
        }

        link = row ? row.querySelector('[data-role="domain-url"], a[href]') : null;
        return normalizeOpenUrl(link ? link.getAttribute('href') : '');
    }

    function submitBatchOpen() {
        var checks = selectedRowChecks();
        var attemptedCount = 0;
        var skippedCount = 0;
        var failedCount = 0;

        if (checks.length === 0) {
            setNotice('请先选择要打开的网址。', 'error');
            return;
        }

        checks.forEach(function (input) {
            var url = firstRowUrl(input);

            if (url === '') {
                skippedCount += 1;
                return;
            }

            try {
                window.open(url, '_blank', 'noopener');
            } catch (error) {
                failedCount += 1;
                return;
            }

            attemptedCount += 1;
        });

        var message = '已尝试打开 ' + attemptedCount + ' 个网址，跳过 ' + skippedCount + ' 条无有效网址记录。';
        if (failedCount > 0) {
            message += ' 有 ' + failedCount + ' 条记录无法尝试打开，请稍后重试。';
        }

        setNotice(message, failedCount > 0 ? 'error' : 'info');
    }

    function openPluginVerify(button) {
        var url = normalizeOpenUrl(button ? button.getAttribute('data-plugin-verify-url') : '');

        if (url === '') {
            setNotice('插件研判地址无效。', 'error');
            return;
        }

        try {
            window.open(url, '_blank', 'noopener');
        } catch (error) {
            setNotice('插件研判页面无法打开，请稍后重试。', 'error');
        }
    }

    function parseProvinceCity() {
        var raw = root.getAttribute('data-province-city') || '{}';

        try {
            provinceCity = JSON.parse(raw);
        } catch (error) {
            provinceCity = {};
        }

        if (!provinceCity || typeof provinceCity !== 'object' || Array.isArray(provinceCity)) {
            provinceCity = {};
        }
    }

    function appendCityOption(value, label) {
        var option = document.createElement('option');

        option.value = value;
        option.textContent = label;
        cityFilter.appendChild(option);
    }

    function allProvinceCities() {
        var seen = {};
        var cities = [];

        Object.keys(provinceCity).forEach(function (province) {
            if (!Array.isArray(provinceCity[province])) {
                return;
            }

            provinceCity[province].forEach(function (city) {
                var value = String(city || '').trim();
                if (value === '' || seen[value]) {
                    return;
                }

                seen[value] = true;
                cities.push(value);
            });
        });

        return cities;
    }

    function rebuildCityOptions() {
        var selectedCity = cityFilter ? cityFilter.value : '';
        var province = provinceFilter ? provinceFilter.value : '';
        var cities = province === ''
            ? allProvinceCities()
            : (Array.isArray(provinceCity[province]) ? provinceCity[province] : []);

        if (!cityFilter) {
            return;
        }

        while (cityFilter.firstChild) {
            cityFilter.removeChild(cityFilter.firstChild);
        }

        appendCityOption('', '全部城市');
        cities.forEach(function (city) {
            var value = String(city || '').trim();
            if (value !== '') {
                appendCityOption(value, value);
            }
        });

        cityFilter.value = cities.indexOf(selectedCity) === -1 ? '' : selectedCity;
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

    if (batchOpen) {
        batchOpen.addEventListener('click', submitBatchOpen);
    }

    asArray(pluginButtons).forEach(function (button) {
        button.addEventListener('click', function () {
            openPluginVerify(button);
        });
    });

    if (provinceFilter && cityFilter) {
        parseProvinceCity();
        provinceFilter.addEventListener('change', rebuildCityOptions);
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
