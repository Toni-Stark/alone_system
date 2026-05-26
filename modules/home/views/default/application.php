<?php

use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var array $available_apps */

$this->title = '选择应用';
$switchUrl = Url::to(['/home/default/switch-application']);
$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->csrfToken;
$apps = is_array($available_apps ?? null) ? $available_apps : [];
$jsConfig = Json::htmlEncode([
    'switchUrl' => $switchUrl,
    'csrfParam' => $csrfParam,
    'csrfToken' => $csrfToken,
]);
?>
<?php $this->beginPage(); ?>
<!DOCTYPE html>
<html lang="<?= Html::encode(Yii::$app->language ?: 'zh-CN') ?>">
<head>
    <meta charset="<?= Html::encode(Yii::$app->charset) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?= Html::csrfMetaTags() ?>
    <title><?= Html::encode($this->title) ?></title>
    <?php $this->head(); ?>
    <style>
        :root {
            color-scheme: light;
            --page-bg: #f4f7fb;
            --panel: #ffffff;
            --text: #172033;
            --muted: #667085;
            --line: #d9e2ef;
            --accent: #0f6f8f;
            --accent-strong: #0a536d;
            --accent-soft: #e8f5f8;
            --danger: #b42318;
            --shadow: 0 20px 50px rgba(22, 34, 51, .12);
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            min-height: 100%;
            margin: 0;
        }

        body {
            background:
                radial-gradient(circle at 15% 10%, rgba(15, 111, 143, .10), transparent 28rem),
                linear-gradient(180deg, #ffffff 0%, var(--page-bg) 58%, #edf3f7 100%);
            color: var(--text);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", "PingFang SC", "Microsoft YaHei", sans-serif;
            line-height: 1.5;
        }

        .application-shell {
            display: flex;
            min-height: 100vh;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }

        .application-panel {
            width: min(920px, 100%);
            padding: 36px;
            border: 1px solid rgba(217, 226, 239, .86);
            border-radius: 8px;
            background: rgba(255, 255, 255, .94);
            box-shadow: var(--shadow);
        }

        .application-header {
            display: grid;
            gap: 8px;
            margin-bottom: 24px;
        }

        .application-title {
            margin: 0;
            font-size: 28px;
            font-weight: 700;
            letter-spacing: 0;
            line-height: 1.25;
        }

        .application-lead {
            max-width: 640px;
            margin: 0;
            color: var(--muted);
            font-size: 15px;
        }

        .application-list {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
            margin-top: 20px;
        }

        .application-button {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 8px 14px;
            width: 100%;
            min-height: 104px;
            padding: 20px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: var(--panel);
            color: inherit;
            cursor: pointer;
            font: inherit;
            text-align: left;
            transition: border-color .16s ease, box-shadow .16s ease, transform .16s ease;
        }

        .application-button:hover,
        .application-button:focus-visible {
            border-color: var(--accent);
            box-shadow: 0 12px 26px rgba(15, 111, 143, .14);
            outline: none;
            transform: translateY(-1px);
        }

        .application-button:disabled {
            cursor: wait;
            opacity: .66;
            transform: none;
        }

        .application-button__name {
            min-width: 0;
            font-size: 19px;
            font-weight: 700;
            line-height: 1.35;
            overflow-wrap: anywhere;
        }

        .application-button__module {
            align-self: start;
            max-width: 140px;
            padding: 3px 8px;
            border-radius: 6px;
            background: var(--accent-soft);
            color: var(--accent-strong);
            font-size: 12px;
            font-weight: 700;
            line-height: 18px;
            overflow-wrap: anywhere;
        }

        .application-button__summary {
            grid-column: 1 / -1;
            color: var(--muted);
            font-size: 14px;
            overflow-wrap: anywhere;
        }

        .application-message {
            display: none;
            margin-top: 18px;
            padding: 11px 13px;
            border: 1px solid rgba(180, 35, 24, .24);
            border-radius: 8px;
            background: #fff3f1;
            color: var(--danger);
            font-size: 14px;
        }

        .application-message.is-visible {
            display: block;
        }

        .application-empty {
            margin-top: 20px;
            padding: 22px;
            border: 1px dashed var(--line);
            border-radius: 8px;
            background: #fbfdff;
            color: var(--muted);
            font-size: 15px;
        }

        @media (max-width: 720px) {
            .application-shell {
                align-items: flex-start;
                padding: 24px 14px;
            }

            .application-panel {
                padding: 24px;
            }

            .application-list {
                grid-template-columns: 1fr;
            }

            .application-button {
                grid-template-columns: 1fr;
            }

            .application-button__module {
                max-width: 100%;
            }
        }
    </style>
</head>
<body data-csrf-param="<?= Html::encode($csrfParam) ?>" data-csrf-token="<?= Html::encode($csrfToken) ?>">
<?php $this->beginBody(); ?>
<main class="application-shell">
    <section class="application-panel" aria-labelledby="application-title">
        <header class="application-header">
            <h1 class="application-title" id="application-title">选择要进入的应用</h1>
            <p class="application-lead">这里只展示当前账号已授权的应用。进入应用前，系统会再次校验访问权限。</p>
        </header>

        <?php if ($apps === []): ?>
            <div class="application-empty" role="status">当前账号没有可用应用权限。</div>
        <?php else: ?>
            <div class="application-list" aria-label="可访问应用">
                <?php foreach ($apps as $app): ?>
                    <?php
                    $app = is_array($app) ? $app : [];
                    $appId = (string)($app['app_id'] ?? '');
                    $module = trim((string)($app['module'] ?? ''));
                    $name = trim((string)($app['label'] ?? ''));
                    $summary = trim((string)($app['brand'] ?? ''));
                    if ($name === '') {
                        $name = $module !== '' ? $module : '应用 ' . $appId;
                    }
                    if ($summary === '') {
                        $summary = '点击进入该应用。';
                    }
                    ?>
                    <button
                        class="application-button"
                        type="button"
                        data-app-switch
                        data-app-id="<?= Html::encode($appId) ?>"
                    >
                        <span class="application-button__name"><?= Html::encode($name) ?></span>
                        <?php if ($module !== ''): ?>
                            <span class="application-button__module"><?= Html::encode($module) ?></span>
                        <?php endif; ?>
                        <span class="application-button__summary"><?= Html::encode($summary) ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="application-message" role="alert" data-app-message></div>
    </section>
</main>

<script>
    (function () {
        var config = <?= $jsConfig ?>;
        var message = document.querySelector('[data-app-message]');
        var buttons = Array.prototype.slice.call(document.querySelectorAll('[data-app-switch]'));

        function setBusy(active) {
            buttons.forEach(function (button) {
                button.disabled = active;
            });
        }

        function showMessage(text) {
            if (!message) {
                return;
            }
            message.textContent = text || '应用切换失败，请稍后重试。';
            message.classList.add('is-visible');
        }

        function clearMessage() {
            if (!message) {
                return;
            }
            message.textContent = '';
            message.classList.remove('is-visible');
        }

        function parseJson(response) {
            return response.json().catch(function () {
                return {};
            });
        }

        buttons.forEach(function (button) {
            button.addEventListener('click', function () {
                var appId = button.getAttribute('data-app-id');
                var payload = new URLSearchParams();
                payload.append('app_id', appId);
                if (config.csrfParam && config.csrfToken) {
                    payload.append(config.csrfParam, config.csrfToken);
                }

                clearMessage();
                setBusy(true);
                fetch(config.switchUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: payload.toString(),
                    credentials: 'same-origin'
                }).then(parseJson).then(function (result) {
                    if (result && result.success && result.data && result.data.redirect_url) {
                        window.location.assign(result.data.redirect_url);
                        return;
                    }

                    showMessage(result && result.message ? result.message : '');
                    setBusy(false);
                }).catch(function () {
                    showMessage('');
                    setBusy(false);
                });
            });
        });
    })();
</script>
<?php $this->endBody(); ?>
</body>
</html>
<?php $this->endPage(); ?>
