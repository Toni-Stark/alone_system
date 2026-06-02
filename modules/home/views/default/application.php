<?php

use app\assets\ModuleAdminAsset;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var array $available_apps */

$this->title = '选择应用';
$apps = is_array($available_apps ?? null) ? $available_apps : [];
ModuleAdminAsset::register($this);
?>
<?php $this->beginPage(); ?>
<!DOCTYPE html>
<html lang="<?= Html::encode(Yii::$app->language ?: 'zh-CN') ?>">
<head>
    <meta charset="<?= Html::encode(Yii::$app->charset) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Html::encode($this->title) ?></title>
    <?php $this->head(); ?>
</head>
<body class="module-admin application-selection-page">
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
                    $brand = trim((string)($app['brand'] ?? ''));
                    $summary = trim((string)($app['description'] ?? ''));
                    $homeUrl = trim((string)($app['homeUrl'] ?? ''));
                    $badge = $brand !== '' ? $brand : $module;
                    if ($name === '') {
                        $name = $module !== '' ? $module : '应用 ' . $appId;
                    }
                    if ($summary === '') {
                        $summary = $brand !== '' ? $brand : '点击进入该应用。';
                    }
                    if ($homeUrl === '') {
                        continue;
                    }
                    ?>
                    <a
                        class="application-button"
                        href="<?= Html::encode($homeUrl) ?>"
                    >
                        <span class="application-button__name"><?= Html::encode($name) ?></span>
                        <?php if ($badge !== ''): ?>
                            <span class="application-button__module"><?= Html::encode($badge) ?></span>
                        <?php endif; ?>
                        <span class="application-button__summary"><?= Html::encode($summary) ?></span>
                        <span class="application-button__action">进入应用</span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>
<?php $this->endBody(); ?>
</body>
</html>
<?php $this->endPage(); ?>
