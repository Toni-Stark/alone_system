<?php

use app\assets\AppAsset;
use app\assets\ModuleAdminAsset;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var string $content */

$requestModuleName = null;
if (Yii::$app->has('request', true)) {
    $requestModuleName = Yii::$app->request->get('module_name');
}

$controllerModule = Yii::$app->controller->module ?? null;
$controllerModuleId = $controllerModule !== null && $controllerModule->id !== Yii::$app->id
    ? $controllerModule->id
    : null;

$viewConfig = $this->params['moduleAdmin'] ?? [];
$contextConfig = $this->params['moduleAdminContext']
    ?? $this->params['rbacModuleContext']
    ?? $this->params['rbacContext']
    ?? [];

$viewConfig = is_array($viewConfig) ? $viewConfig : [];
$contextConfig = is_array($contextConfig) ? $contextConfig : [];

$moduleName = $viewConfig['moduleName']
    ?? $viewConfig['module_name']
    ?? $contextConfig['moduleName']
    ?? $contextConfig['module_name']
    ?? (is_scalar($requestModuleName) ? (string)$requestModuleName : null)
    ?? $controllerModuleId;

$configuredContexts = Yii::$app->params['rbacModuleContexts'] ?? [];
$configuredContext = is_string($moduleName) && isset($configuredContexts[$moduleName]) && is_array($configuredContexts[$moduleName])
    ? $configuredContexts[$moduleName]
    : [];

$moduleAdmin = array_replace($configuredContext, $contextConfig, $viewConfig);
$moduleName = $moduleAdmin['moduleName']
    ?? $moduleAdmin['module_name']
    ?? $moduleName;
$this->params['moduleAdmin'] = $moduleAdmin;

$assetClass = $moduleAdmin['assetClass'] ?? ModuleAdminAsset::class;
if (is_string($assetClass) && class_exists($assetClass) && method_exists($assetClass, 'register')) {
    $assetClass::register($this);
} else {
    AppAsset::register($this);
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
