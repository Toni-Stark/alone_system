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
    var qrGrid = document.getElementById('qrGrid');
    var qrTimer = null;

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

    function buildQR() {
        if (!qrGrid) {
            return;
        }

        var size = 21;
        var seed = Date.now();
        qrGrid.innerHTML = '';

        function isFinder(row, col) {
            return (row < 7 && col < 7) || (row < 7 && col >= size - 7) || (row >= size - 7 && col < 7);
        }

        function randomCell(index) {
            return Math.sin(seed * 0.0001 + index * 9301 + 49297) * 0.5 + 0.5;
        }

        for (var row = 0; row < size; row += 1) {
            for (var col = 0; col < size; col += 1) {
                var cell = document.createElement('div');
                if (isFinder(row, col)) {
                    var isInner = (row >= 2 && row <= 4 && col >= 2 && col <= 4)
                        || (row >= 2 && row <= 4 && col >= size - 5 && col <= size - 3)
                        || (row >= size - 5 && row <= size - 3 && col >= 2 && col <= 4);
                    cell.className = isInner || row === 0 || row === 6 || col === 0 || col === 6 ? 'qr-px' : 'qr-px empty';
                } else {
                    cell.className = randomCell(row * size + col) > 0.5 ? 'qr-px' : 'qr-px empty';
                }
                qrGrid.appendChild(cell);
            }
        }
    }

    function closeModal() {
        if (qrOverlay) {
            qrOverlay.classList.remove('show');
            qrOverlay.setAttribute('aria-hidden', 'true');
        }
        clearInterval(qrTimer);
    }

    if (openQr && qrOverlay) {
        openQr.addEventListener('click', function () {
            buildQR();
            qrOverlay.classList.add('show');
            qrOverlay.setAttribute('aria-hidden', 'false');
            clearInterval(qrTimer);
            qrTimer = setInterval(buildQR, 3 * 60 * 1000);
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
