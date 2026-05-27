(function () {
    'use strict';

    var root = document.getElementById('wechatBindProfile');
    if (!root) {
        return;
    }

    var openButton = document.getElementById('wechatBindOpen');
    var modal = document.getElementById('wechatBindModal');
    var mount = document.getElementById('wechatBindMount');
    var status = document.getElementById('wechatBindStatus');
    var unbindForm = document.getElementById('wechatUnbindForm');
    var scriptUrl = 'https://res.wx.qq.com/connect/zh_CN/htmledition/js/wxLogin.js';
    var scriptPromise = null;
    var requestId = 0;

    function setStatus(message, isError) {
        if (!status) {
            return;
        }

        status.textContent = message || '等待扫码中...';
        status.classList.toggle('text-danger', !!isError);
        status.classList.toggle('text-muted', !isError);
    }

    function clearMount() {
        if (mount) {
            mount.innerHTML = '';
        }
    }

    function showPlaceholder(message) {
        if (!mount) {
            return;
        }

        mount.innerHTML = '';
        var placeholder = document.createElement('div');
        placeholder.className = 'd-flex align-items-center justify-content-center text-muted';
        placeholder.style.minHeight = '300px';
        placeholder.textContent = message;
        mount.appendChild(placeholder);
    }

    function loadWechatScript() {
        if (window.WxLogin) {
            return Promise.resolve();
        }

        if (scriptPromise) {
            return scriptPromise;
        }

        scriptPromise = new Promise(function (resolve, reject) {
            var script = document.createElement('script');
            script.src = scriptUrl;
            script.async = true;
            script.onload = function () {
                if (window.WxLogin) {
                    resolve();
                    return;
                }
                reject(new Error('微信二维码组件不可用'));
            };
            script.onerror = function () {
                reject(new Error('微信二维码组件加载失败'));
            };
            document.head.appendChild(script);
        }).catch(function (error) {
            scriptPromise = null;
            throw error;
        });

        return scriptPromise;
    }

    function renderWxLogin(payload) {
        var data = payload && payload.data ? payload.data : {};
        var appId = data.appId || data.appid || '';
        var redirectUri = data.redirectUri || data.redirect_uri || '';
        var scope = data.scope || 'snsapi_login';
        var state = data.state || '';

        if (!window.WxLogin || !mount || !appId || !redirectUri || !state) {
            throw new Error('微信扫码绑定暂不可用');
        }

        clearMount();
        new window.WxLogin({
            id: 'wechatBindMount',
            appid: appId,
            scope: scope,
            redirect_uri: redirectUri,
            state: state,
            style: '',
            href: ''
        });
        setStatus('等待扫码中...', false);
    }

    function fetchBindConfig() {
        var configUrl = root.getAttribute('data-config-url') || '/home/user/wechat-open-bind-config';

        return fetch(configUrl, {
            method: 'GET',
            headers: {
                'Accept': 'application/json'
            },
            credentials: 'same-origin'
        }).then(function (response) {
            return response.json().then(function (payload) {
                if (!response.ok || !payload || !payload.success) {
                    throw new Error((payload && payload.message) || '微信扫码绑定暂不可用');
                }

                return payload;
            });
        });
    }

    function openModal() {
        if (!modal || !mount || !window.jQuery) {
            return;
        }

        requestId += 1;
        var currentRequestId = requestId;
        clearMount();
        showPlaceholder('正在加载微信二维码...');
        setStatus('正在获取扫码配置...', false);
        window.jQuery(modal).modal('show');

        fetchBindConfig()
            .then(function (payload) {
                if (currentRequestId !== requestId) {
                    return null;
                }

                setStatus('正在加载微信二维码...', false);
                return loadWechatScript().then(function () {
                    if (currentRequestId === requestId) {
                        renderWxLogin(payload);
                    }
                });
            })
            .catch(function (error) {
                if (currentRequestId !== requestId) {
                    return;
                }

                showPlaceholder(error && error.message ? error.message : '微信扫码绑定暂不可用');
                setStatus('微信扫码绑定暂不可用', true);
            });
    }

    if (openButton) {
        openButton.addEventListener('click', openModal);
    }

    if (modal && window.jQuery) {
        window.jQuery(modal).on('hidden.bs.modal', function () {
            requestId += 1;
            clearMount();
            setStatus('等待扫码中...', false);
        });
    }

    if (unbindForm) {
        unbindForm.addEventListener('submit', function (event) {
            if (!window.confirm('确认解绑微信扫码登录？解绑后账号密码登录将恢复可用。')) {
                event.preventDefault();
            }
        });
    }
}());
