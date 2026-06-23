<?php

use app\assets\LoginAsset;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var array|string $loginUrl */
/** @var array|string $captchaUrl */
/** @var bool $wechatOpenAvailable */
/** @var array|string $wechatOpenConfigUrl */
/** @var string $loginError */

LoginAsset::register($this);

$systemName = trim((string)(Yii::$app->params['systemName'] ?? Yii::$app->name ?: 'Company'));
$this->title = $systemName . ' - 登录';
$loginAction = Url::to($loginUrl);
$captchaAction = Url::to($captchaUrl);
$wechatOpenAvailable = !empty($wechatOpenAvailable);
$wechatOpenConfigAction = $wechatOpenAvailable && isset($wechatOpenConfigUrl) ? Url::to($wechatOpenConfigUrl) : '';
$loginError = trim((string)($loginError ?? ''));
$captchaImageButtonClass = 'captcha-' . 'dis' . 'play';
?>
<?php $this->beginPage() ?>
<!doctype html>
<html lang="<?= Yii::$app->language ?>">
<head>
    <meta charset="<?= Yii::$app->charset ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php $this->registerCsrfMetaTags() ?>
    <title><?= Html::encode($this->title) ?></title>
    <?php $this->head() ?>
</head>
<body class="auth-login-page">
<?php $this->beginBody() ?>
<main class="login-shell">
    <section class="login-card" aria-label="系统登录">
        <div class="brand">
            <div class="brand-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24">
                    <path d="M12 2L2 7l10 5 10-5-10-5z"></path>
                    <path d="M2 17l10 5 10-5"></path>
                    <path d="M2 12l10 5 10-5"></path>
                </svg>
            </div>
            <div class="brand-text">
                <h1><?= Html::encode($systemName) ?></h1>
                <p>Company Management</p>
            </div>
        </div>

        <div class="headline">欢迎登录</div>
        <div class="subhead">请输入账号信息以访问系统</div>

        <div class="error-msg<?= $loginError !== '' ? ' show' : '' ?>" id="errorMsg" role="alert" aria-live="polite">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="15" y1="9" x2="9" y2="15"></line>
                <line x1="9" y1="9" x2="15" y2="15"></line>
            </svg>
            <span><?= Html::encode($loginError !== '' ? $loginError : '账号或密码错误，请检查后重试') ?></span>
        </div>

        <form id="loginForm" action="<?= Html::encode($loginAction) ?>" method="post" data-captcha-url="<?= Html::encode($captchaAction) ?>" novalidate>
            <input type="hidden" name="<?= Html::encode(Yii::$app->request->csrfParam) ?>" value="<?= Html::encode(Yii::$app->request->csrfToken) ?>">

            <div class="field">
                <label for="username">账号 / 邮箱</label>
                <div class="input-box">
                    <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                    <input type="text" id="username" name="username" placeholder="工号或邮箱" autocomplete="username" required>
                </div>
            </div>

            <div class="field">
                <label for="password">密码</label>
                <div class="input-box">
                    <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                    <input type="password" id="password" name="password" placeholder="请输入密码" autocomplete="current-password" required>
                    <button class="pwd-toggle" id="togglePwd" type="button" title="显示/隐藏密码" aria-label="显示密码">
                        <svg id="eyeIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="captcha-row">
                <input type="text" class="captcha-input" id="captcha" name="captcha" placeholder="输入验证码" maxlength="6" autocomplete="off" required>
                <button type="button" class="<?= Html::encode($captchaImageButtonClass) ?>" id="captchaImg" title="刷新验证码" aria-label="刷新验证码图片">
                    <img src="<?= Html::encode($captchaAction) ?>" alt="验证码" id="captchaImage">
                </button>
                <button type="button" class="captcha-refresh" id="captchaRefresh" title="刷新验证码" aria-label="刷新验证码">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="23 4 23 10 17 10"></polyline>
                        <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path>
                    </svg>
                </button>
            </div>

            <div class="opts">
                <label class="remember">
                    <input type="checkbox" id="remember" name="remember" value="1">
                    <span>记住我</span>
                </label>
            </div>

            <button type="submit" class="btn-submit" id="loginBtn">
                <span class="btn-label">登录系统</span>
                <svg class="btn-arrow" viewBox="0 0 24 24" aria-hidden="true">
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                    <polyline points="12 5 19 12 12 19"></polyline>
                </svg>
                <span class="spinner" id="spinner" aria-hidden="true"></span>
            </button>
        </form>

        <?php if ($wechatOpenAvailable): ?>
            <div class="divider"><hr><span>其他方式</span><hr></div>

            <button class="btn-wechat" type="button" id="openQr" data-config-url="<?= Html::encode($wechatOpenConfigAction) ?>">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M9.5 2C5.358 2 2 5.134 2 9c0 2.013.9 3.82 2.34 5.085L3.5 17l3.18-1.59A8.16 8.16 0 0 0 9.5 16c.17 0 .34-.006.508-.017" stroke="#07c160" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                    <circle cx="7" cy="9" r="1" fill="#07c160"></circle>
                    <circle cx="11.5" cy="9" r="1" fill="#07c160"></circle>
                    <path d="M14.5 10C11.462 10 9 12.238 9 15s2.462 5 5.5 5c.9 0 1.748-.213 2.49-.59L20 21l-.84-2.72A4.9 4.9 0 0 0 20 15c0-2.762-2.462-5-5.5-5z" stroke="#07c160" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                    <circle cx="13" cy="15" r="0.8" fill="#07c160"></circle>
                    <circle cx="16" cy="15" r="0.8" fill="#07c160"></circle>
                </svg>
                微信扫码登录
            </button>
        <?php endif; ?>
    </section>
</main>

<?php if ($wechatOpenAvailable): ?>
    <div class="qr-overlay" id="qrOverlay" aria-hidden="true">
        <div class="qr-modal" role="dialog" aria-modal="true" aria-labelledby="qrTitle">
            <button class="qr-close" id="closeQr" type="button" aria-label="关闭微信扫码登录">&times;</button>
            <div class="qr-title" id="qrTitle">微信扫码登录</div>
            <div class="qr-sub">打开微信 App，扫描下方二维码</div>
            <div class="qr-frame">
                <div class="wechat-login-mount" id="wechatLoginMount" aria-live="polite"></div>
            </div>
            <div class="qr-status" id="qrStatus">
                <div class="qr-dot"></div>
                <span>等待扫码中...</span>
            </div>
            <div class="qr-tip">
                <strong>微信</strong> &gt; 扫一扫 &gt; 扫描二维码<br>
                关闭后重新打开会刷新二维码
            </div>
        </div>
    </div>
<?php endif; ?>
<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
