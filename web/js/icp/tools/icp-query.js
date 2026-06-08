(function () {
    'use strict';

    var root = document.querySelector('[data-icp-icp-query]');
    if (!root) {
        return;
    }

    if (root.__icpIcpQueryBound) {
        return;
    }

    var domainsInput = root.querySelector('[data-role="domains"]');
    var submitButton = root.querySelector('[data-role="submit"]');
    var lineCount = root.querySelector('[data-role="line-count"]');
    var notice = root.querySelector('[data-role="notice"]');
    var loading = root.querySelector('[data-role="loading"]');
    var empty = root.querySelector('[data-role="empty"]');
    var resultWrap = root.querySelector('[data-role="result-wrap"]');
    var resultBody = root.querySelector('[data-role="result-body"]');
    var resultSurface = root.querySelector('.icp-query-result-surface');
    var searchUrl = root.getAttribute('data-search-url') || '';
    var originalButtonText = submitButton ? submitButton.textContent : '';
    var defaultEmptyText = empty ? empty.textContent : '';

    if (!domainsInput || !submitButton || !lineCount || !notice || !loading || !empty || !resultWrap || !resultBody || searchUrl === '') {
        return;
    }

    root.__icpIcpQueryBound = true;

    function collectLines() {
        return domainsInput.value.split(/\r?\n/).map(function (line) {
            return line.trim();
        }).filter(function (line) {
            return line !== '';
        });
    }

    function updateCount() {
        lineCount.textContent = String(collectLines().length);
    }

    function setNotice(message, type) {
        notice.textContent = message;
        notice.className = 'alert icp-query-alert';
        notice.classList.add(type === 'error' ? 'alert-warning' : 'alert-info');
        if (message === '') {
            notice.classList.add('d-none');
        } else {
            notice.classList.remove('d-none');
        }
    }

    function setLoading(active) {
        submitButton.disabled = active;
        submitButton.textContent = active ? '查询中...' : originalButtonText;
        loading.classList.toggle('d-none', !active);
        if (resultSurface) {
            resultSurface.setAttribute('aria-busy', active ? 'true' : 'false');
            resultSurface.setAttribute('data-state', active ? 'loading' : 'idle');
        }
    }

    function clearResults(emptyText) {
        while (resultBody.firstChild) {
            resultBody.removeChild(resultBody.firstChild);
        }

        resultWrap.classList.add('d-none');
        empty.textContent = emptyText || defaultEmptyText;
        empty.classList.remove('d-none');
        if (resultSurface) {
            resultSurface.setAttribute('data-state', 'empty');
        }
    }

    function asText(value) {
        if (value === null || typeof value === 'undefined') {
            return '';
        }

        return String(value);
    }

    function addCell(row, value, className) {
        var cell = document.createElement('td');
        if (className) {
            cell.className = className;
        }
        cell.textContent = asText(value);
        row.appendChild(cell);
    }

    function renderResults(items) {
        clearResults();

        if (!Array.isArray(items) || items.length === 0) {
            empty.textContent = '暂无查询结果。';
            if (resultSurface) {
                resultSurface.setAttribute('data-state', 'empty');
            }
            return;
        }

        items.forEach(function (item) {
            var row = document.createElement('tr');
            var domain = asText(item.domain || item.input);
            var error = asText(item.error);

            if (error !== '') {
                row.classList.add('table-warning');
            }

            addCell(row, domain, 'icp-query-domain-cell');
            addCell(row, item.beianNo || '-', 'icp-query-beian-cell');
            addCell(row, error || '-', 'icp-query-error-cell');
            resultBody.appendChild(row);
        });

        empty.classList.add('d-none');
        resultWrap.classList.remove('d-none');
        if (resultSurface) {
            resultSurface.setAttribute('data-state', 'result');
        }
    }

    function getMetaContent(name) {
        var meta = document.querySelector('meta[name="' + name + '"]');
        return meta ? meta.getAttribute('content') || '' : '';
    }

    function getCsrfParam() {
        return root.getAttribute('data-csrf-param') || getMetaContent('csrf-param');
    }

    function getCsrfToken() {
        return root.getAttribute('data-csrf-token') || getMetaContent('csrf-token');
    }

    function buildPayload(lines) {
        var payload = {
            domains: lines.join('\n')
        };
        var csrfParam = getCsrfParam();
        var csrfToken = getCsrfToken();

        if (csrfParam !== '' && csrfToken !== '') {
            payload[csrfParam] = csrfToken;
        }

        return payload;
    }

    function submitQuery() {
        var lines = collectLines();
        var csrfToken = getCsrfToken();
        var headers = {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        };

        if (lines.length === 0) {
            clearResults('请输入域名后再查询。');
            setNotice('请输入域名后再查询。', 'error');
            updateCount();
            return;
        }

        if (csrfToken !== '') {
            headers['X-CSRF-Token'] = csrfToken;
        }

        setNotice('', 'info');
        setLoading(true);

        fetch(searchUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: headers,
            body: JSON.stringify(buildPayload(lines))
        }).then(function (response) {
            return response.json().catch(function () {
                return {
                    success: false,
                    message: '服务器返回格式不正确。',
                    data: {
                        items: []
                    }
                };
            });
        }).then(function (payload) {
            var items = payload && payload.data && Array.isArray(payload.data.items) ? payload.data.items : [];
            var message = payload && payload.message ? String(payload.message) : '';

            renderResults(items);
            if (message !== '') {
                setNotice(message, payload && payload.success ? 'info' : 'error');
            }
        }).catch(function () {
            clearResults('请求失败，未能展示结果。');
            setNotice('备案查询请求失败，请稍后重试。', 'error');
        }).finally(function () {
            setLoading(false);
            updateCount();
        });
    }

    domainsInput.addEventListener('input', updateCount);
    submitButton.addEventListener('click', submitQuery);
    updateCount();
}());
