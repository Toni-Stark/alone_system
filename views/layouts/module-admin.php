<?php

use app\assets\ModuleAdminAsset;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var string $content */

$viewConfig = $this->params['moduleAdmin'] ?? [];
$moduleAdmin = is_array($viewConfig) ? $viewConfig : [];
$moduleName = $moduleAdmin['moduleName']
    ?? $moduleAdmin['module_name']
    ?? null;
$this->params['moduleAdmin'] = $moduleAdmin;

$assetClass = $moduleAdmin['assetClass'] ?? ModuleAdminAsset::class;
if (is_string($assetClass) && class_exists($assetClass) && method_exists($assetClass, 'register')) {
    $assetClass::register($this);
} else {
    ModuleAdminAsset::register($this);
}

$this->title = $this->title ?: Yii::$app->name;

$moduleSlug = preg_replace('/[^a-z0-9_-]+/i', '-', strtolower((string)$moduleName));
$moduleSlug = trim((string)$moduleSlug, '-');
$bodyClasses = [
    'hold-transition',
    'sidebar-mini',
    'layout-fixed',
    'module-admin',
];
if ($moduleSlug !== '') {
    $bodyClasses[] = 'module-admin-' . $moduleSlug;
}
if (!empty($moduleAdmin['bodyClass']) && is_string($moduleAdmin['bodyClass'])) {
    $bodyClasses = array_merge($bodyClasses, preg_split('/\s+/', trim($moduleAdmin['bodyClass'])) ?: []);
}
$bodyClasses = array_values(array_unique(array_filter($bodyClasses)));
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
<body class="<?= Html::encode(implode(' ', $bodyClasses)) ?>">
<?php $this->beginBody() ?>
<div class="wrapper">
    <?= $this->render('module-admin/_navbar') ?>
    <?= $this->render('module-admin/_sidebar') ?>

    <main class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid">
                <?= $this->render('module-admin/_breadcrumbs') ?>
            </div>
        </section>

        <section class="content">
            <div class="container-fluid">
                <?= $content ?>
            </div>
        </section>
    </main>

    <?= $this->render('module-admin/_footer') ?>
</div>
<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
