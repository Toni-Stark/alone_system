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
$this->registerCss(<<<CSS
.application-select {
    max-width: 1080px;
}

.application-select__lead {
    max-width: 720px;
    color: #62708a;
    font-size: 15px;
    line-height: 1.7;
}

.application-select__grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
    margin-top: 20px;
}

.application-select__message {
    display: none;
    margin-top: 16px;
    color: #b42318;
    font-size: 14px;
}

.application-select__message.is-visible {
    display: block;
}

@media (max-width: 720px) {
    .application-select__grid {
        grid-template-columns: 1fr;
    }
}
CSS);

$this->registerJs('window.icpApplicationSelect = ' . Json::htmlEncode([
    'switchUrl' => $switchUrl,
    'csrfParam' => $csrfParam,
    'csrfToken' => $csrfToken,
]) . ';');
$this->registerJs(<<<JS
(function () {
    var config = window.icpApplicationSelect || {};
    var message = document.querySelector('[data-app-message]');
    var buttons = document.querySelectorAll('[data-app-switch]');

    function showMessage(text) {
        if (!message) {
            return;
        }
        message.textContent = text || '应用切换失败，请稍后重试。';
        message.classList.add('is-visible');
    }

    buttons.forEach(function (button) {
        button.addEventListener('click', function () {
            var appId = button.getAttribute('data-app-id');
            var payload = new URLSearchParams();
            payload.append('app_id', appId);
            if (config.csrfParam && config.csrfToken) {
                payload.append(config.csrfParam, config.csrfToken);
            }

            button.disabled = true;
            fetch(config.switchUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: payload.toString(),
                credentials: 'same-origin'
            }).then(function (response) {
                return response.json();
            }).then(function (result) {
                if (result && result.success && result.data && result.data.redirect_url) {
                    window.location.assign(result.data.redirect_url);
                    return;
                }
                showMessage(result && result.message ? result.message : '');
                button.disabled = false;
            }).catch(function () {
                showMessage('');
                button.disabled = false;
            });
        });
    });
})();
JS);
?>
<div class="application-select">
    <p class="application-select__lead">
        请选择本次要进入的后台应用。这里只展示当前账号已授权的应用，进入前会再次校验访问权限。
    </p>

    <div class="application-select__grid" aria-label="可访问应用">
        <?php foreach ($available_apps as $app): ?>
            <?= $this->renderFile(Yii::getAlias('@app/views/site/_app-card.php'), [
                'app' => $app,
                'switchUrl' => $switchUrl,
            ]) ?>
        <?php endforeach; ?>
    </div>

    <div class="application-select__message" role="alert" data-app-message></div>

    <?php if ($available_apps === []): ?>
        <p class="application-select__lead"><?= Html::encode('当前账号没有可用应用权限。') ?></p>
    <?php endif; ?>
</div>
