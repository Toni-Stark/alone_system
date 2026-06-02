<?php

use app\assets\ModuleAdminAsset;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var string $message */
/** @var string $requested */

$this->title = '无权访问';
$requested = trim((string)($requested ?? ''));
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
<body class="module-admin admin-assist-page">
<?php $this->beginBody(); ?>
<main class="admin-assist-shell">
    <section class="admin-assist-panel" aria-labelledby="forbidden-title">
        <header class="admin-assist-header">
            <span class="admin-assist-label">访问受限</span>
            <h1 class="admin-assist-title" id="forbidden-title">无权访问</h1>
            <p class="admin-assist-message"><?= Html::encode($message ?: '无权访问当前资源。') ?></p>
        </header>
        <?php if ($requested !== ''): ?>
            <p class="admin-assist-detail">请求资源：<?= Html::encode($requested) ?></p>
        <?php else: ?>
            <p class="admin-assist-detail">请确认当前账号已开通对应应用或功能权限。</p>
        <?php endif; ?>
        <div class="admin-assist-actions">
            <a class="btn btn-primary" href="<?= Html::encode(Url::to(['/home/default/application'])) ?>">
                返回应用选择
            </a>
        </div>
    </section>
</main>
<?php $this->endBody(); ?>
</body>
</html>
<?php $this->endPage(); ?>
