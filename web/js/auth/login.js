(function () {
    'use strict';

    var form = document.getElementById('loginForm');
    if (!form) {
        return;
    }

    var passwordInput = document.getElementById('password');
    var togglePassword = document.getElementById('togglePwd');
    var eyeIcon = document.getElementById('eyeIcon');
    var captchaInput = document.getElementById('captcha');
    var captchaImage = document.getElementById('captchaImage');
    var captchaRefresh = document.getElementById('captchaRefresh');
    var captchaImgButton = document.getElementById('captchaImg');
    var loginBtn = document.getElementById('loginBtn');
    var buttonLabel = loginBtn ? loginBtn.querySelector('.btn-label') : null;
    var buttonArrow = loginBtn ? loginBtn.querySelector('.btn-arrow') : null;
    var spinner = document.getElementById('spinner');
    var errorMsg = document.getElementById('errorMsg');
    var errorText = errorMsg ? errorMsg.querySelector('span') : null;
    var openQr = document.getElementById('openQr');
    var closeQr = document.getElementById('closeQr');
    var qrOverlay = document.getElementById('qrOverlay');
    var wechatLoginMount = document.getElementById('wechatLoginMount');
    var qrStatus = document.getElementById('qrStatus');
    var qrStatusText = qrStatus ? qrStatus.querySelector('span') : null;
    var wechatScriptUrl = 'https://res.wx.qq.com/connect/zh_CN/htmledition/js/wxLogin.js';
    var wechatScriptPromise = null;
    var wechatRequestId = 0;
    var currentWechatState = '';

    function setEyeIcon(isPasswordHidden) {
        if (!eyeIcon) {
            return;
        }

        eyeIcon.innerHTML = isPasswordHidden
            ? '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle>'
            : '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path><line x1="1" y1="1" x2="23" y2="23"></line>';
    }

    function showError(message) {
        if (!errorMsg || !errorText) {
            return;
        }

        errorText.textContent = message || '登录失败，请稍后重试';
        errorMsg.classList.add('show');
    }

    function clearError() {
        if (errorMsg) {
            errorMsg.classList.remove('show');
        }
    }

    function refreshCaptcha() {
        if (!captchaImage) {
            return;
        }

        var baseUrl = form.getAttribute('data-captcha-url') || captchaImage.getAttribute('src') || '/home/user/captcha';
        var separator = baseUrl.indexOf('?') === -1 ? '?' : '&';
        captchaImage.setAttribute('src', baseUrl + separator + '_=' + Date.now());
    }

    function resetCaptchaField() {
        if (captchaInput) {
            captchaInput.value = '';
            captchaInput.focus();
        }
        refreshCaptcha();
    }

    function setLoading(isLoading) {
        if (!loginBtn || !buttonLabel || !spinner || !buttonArrow) {
            return;
        }

        loginBtn.disabled = isLoading;
        loginBtn.classList.toggle('loading', isLoading);
        buttonLabel.textContent = isLoading ? '验证中...' : '登录系统';
        spinner.style.display = isLoading ? 'block' : 'none';
        buttonArrow.style.display = isLoading ? 'none' : '';
    }

    function needsCaptchaRefresh(payload) {
        var code = String(payload && payload.code ? payload.code : '');
        var data = payload && payload.data ? payload.data : {};

        return data.refresh_captcha === true || code.indexOf('CAPTCHA') !== -1;
    }

    function resolveRedirectUrl(payload) {
        var data = payload && payload.data ? payload.data : {};

        return data.redirect_url || data.redirectUrl || '/';
    }

    function csrfHeader() {
        var param = document.querySelector('meta[name="csrf-param"]');
        var token = document.querySelector('meta[name="csrf-token"]');

        return param && token ? {'X-CSRF-Token': token.getAttribute('content')} : {};
    }

    if (togglePassword && passwordInput) {
        togglePassword.addEventListener('click', function () {
            var shouldShow = passwordInput.type === 'password';
            passwordInput.type = shouldShow ? 'text' : 'password';
            togglePassword.setAttribute('aria-label', shouldShow ? '隐藏密码' : '显示密码');
            setEyeIcon(!shouldShow);
        });
    }

    if (captchaRefresh) {
        captchaRefresh.addEventListener('click', refreshCaptcha);
    }
    if (captchaImgButton) {
        captchaImgButton.addEventListener('click', refreshCaptcha);
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        clearError();

        var username = String(document.getElementById('username').value || '').trim();
        var password = passwordInput ? passwordInput.value : '';
        var captcha = captchaInput ? String(captchaInput.value || '').trim() : '';

        if (!username || !password) {
            showError('请输入账号和密码');
            return;
        }

        if (!captcha) {
            showError('请输入验证码');
            if (captchaInput) {
                captchaInput.focus();
            }
            return;
        }

        setLoading(true);

        fetch(form.getAttribute('action') || '/home/user/login', {
            method: 'POST',
            body: new FormData(form),
            headers: csrfHeader(),
            credentials: 'same-origin'
        })
            .then(function (response) {
                return response.json();
            })
            .then(function (payload) {
                if (payload && payload.success) {
                    if (buttonLabel) {
                        buttonLabel.textContent = '登录成功';
                    }
                    window.location.href = resolveRedirectUrl(payload);
                    return;
                }

                setLoading(false);
                showError((payload && payload.message) || '账号或密码错误，请检查后重试');

                if (needsCaptchaRefresh(payload)) {
                    resetCaptchaField();
                }
            })
            .catch(function () {
                setLoading(false);
                showError('网络异常，请稍后重试');
                resetCaptchaField();
            });
    });

    function getWechatConfigUrl() {
        return (openQr && openQr.getAttribute('data-config-url')) || '/home/user/wechat-open-config';
    }

    function withRedirectParam(url) {
        var params = new URLSearchParams(window.location.search);
        var redirect = params.get('redirect');

        if (!redirect) {
            return url;
        }

        return url + (url.indexOf('?') === -1 ? '?' : '&') + 'redirect=' + encodeURIComponent(redirect);
    }

    function setQrStatus(message, state) {
        if (!qrStatus || !qrStatusText) {
            return;
        }

        qrStatus.classList.toggle('is-error', state === 'error');
        qrStatus.classList.toggle('is-loading', state === 'loading');
        qrStatusText.textContent = message || '等待扫码中...';
    }

    function clearWechatMount() {
        if (wechatLoginMount) {
            wechatLoginMount.innerHTML = '';
        }
        currentWechatState = '';
    }

    function showWechatPlaceholder(message) {
        if (!wechatLoginMount) {
            return;
        }

        wechatLoginMount.innerHTML = '';
        var placeholder = document.createElement('div');
        placeholder.className = 'wechat-login-placeholder';
        placeholder.textContent = message;
        wechatLoginMount.appendChild(placeholder);
    }

    function loadWechatScript() {
        if (window.WxLogin) {
            return Promise.resolve();
        }

        if (wechatScriptPromise) {
            return wechatScriptPromise;
        }

        wechatScriptPromise = new Promise(function (resolve, reject) {
            var script = document.createElement('script');
            script.src = wechatScriptUrl;
            script.async = true;
            script.onload = function () {
                if (window.WxLogin) {
                    resolve();
                    return;
                }
                reject(new Error('WxLogin unavailable'));
            };
            script.onerror = function () {
                reject(new Error('WxLogin script failed'));
            };
            document.head.appendChild(script);
        }).catch(function (error) {
            wechatScriptPromise = null;
            throw error;
        });

        return wechatScriptPromise;
    }

    function renderWechatLogin(config) {
        var data = config && config.data ? config.data : {};
        var appId = data.appId || data.appid || '';
        var redirectUri = data.redirectUri || data.redirect_uri || '';
        var state = data.state || '';

        if (!window.WxLogin || !wechatLoginMount || !appId || !redirectUri || !state) {
            throw new Error('Invalid WxLogin config');
        }

        clearWechatMount();
        currentWechatState = state;

        new window.WxLogin({
            id: 'wechatLoginMount',
            appid: appId,
            scope: 'snsapi_login',
            redirect_uri: redirectUri,
            state: currentWechatState,
            style: '',
            href: ''
        });
        setQrStatus('等待扫码中...', '');
    }

    function openWechatLogin() {
        if (!qrOverlay || !wechatLoginMount) {
            return;
        }

        var requestId = wechatRequestId + 1;
        wechatRequestId = requestId;
        clearWechatMount();
        showWechatPlaceholder('正在加载微信二维码...');
        setQrStatus('正在获取扫码配置...', 'loading');
        qrOverlay.classList.add('show');
        qrOverlay.setAttribute('aria-hidden', 'false');

        fetch(withRedirectParam(getWechatConfigUrl()), {
            method: 'GET',
            headers: {
                'Accept': 'application/json'
            },
            credentials: 'same-origin'
        })
            .then(function (response) {
                return response.json().then(function (payload) {
                    if (!response.ok || !payload || !payload.success) {
                        throw new Error((payload && payload.message) || '微信扫码登录暂不可用');
                    }

                    return payload;
                });
            })
            .then(function (payload) {
                if (requestId !== wechatRequestId) {
                    return null;
                }

                setQrStatus('正在加载微信二维码...', 'loading');
                return loadWechatScript().then(function () {
                    if (requestId === wechatRequestId) {
                        renderWechatLogin(payload);
                    }
                });
            })
            .catch(function (error) {
                if (requestId !== wechatRequestId) {
                    return;
                }

                clearWechatMount();
                showWechatPlaceholder(error && error.message ? error.message : '微信扫码登录暂不可用，请稍后重试');
                setQrStatus('微信扫码登录暂不可用', 'error');
            });
    }

    function closeModal() {
        if (qrOverlay) {
            qrOverlay.classList.remove('show');
            qrOverlay.setAttribute('aria-hidden', 'true');
        }
        wechatRequestId += 1;
        clearWechatMount();
        setQrStatus('等待扫码中...', '');
    }

    if (openQr && qrOverlay) {
        openQr.addEventListener('click', function () {
            openWechatLogin();
        });
    }

    if (closeQr) {
        closeQr.addEventListener('click', closeModal);
    }
    if (qrOverlay) {
        qrOverlay.addEventListener('click', function (event) {
            if (event.target === qrOverlay) {
                closeModal();
            }
        });
    }
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeModal();
        }
    });
}());
