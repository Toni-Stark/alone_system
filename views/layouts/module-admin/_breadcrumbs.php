<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */

$moduleAdmin = $this->params['moduleAdmin'] ?? [];
$contextConfig = $this->params['moduleAdminContext']
    ?? $this->params['rbacModuleContext']
    ?? $this->params['rbacContext']
    ?? [];
$moduleAdmin = is_array($moduleAdmin) ? $moduleAdmin : [];
$contextConfig = is_array($contextConfig) ? $contextConfig : [];

$moduleName = $moduleAdmin['moduleName']
    ?? $moduleAdmin['module_name']
    ?? $contextConfig['moduleName']
    ?? $contextConfig['module_name']
    ?? (Yii::$app->request->get('module_name') ?: null);
$configuredContexts = Yii::$app->params['rbacModuleContexts'] ?? [];
if (is_string($moduleName) && isset($configuredContexts[$moduleName]) && is_array($configuredContexts[$moduleName])) {
    $moduleAdmin = array_replace($configuredContexts[$moduleName], $contextConfig, $moduleAdmin);
} else {
    $moduleAdmin = array_replace($contextConfig, $moduleAdmin);
}

$title = $this->title ?: Yii::$app->name;
$defaultRoute = $moduleAdmin['defaultRoute'] ?? $moduleAdmin['homeUrl'] ?? ['/'];
$brand = $moduleAdmin['brand'] ?? [];
$brand = is_array($brand) ? $brand : ['label' => (string)$brand];
$homeLabel = $moduleAdmin['homeLabel']
    ?? $brand['shortLabel']
    ?? $moduleAdmin['label']
    ?? '首页';

$configuredBreadcrumbs = $this->params['moduleAdminBreadcrumbs']
    ?? $moduleAdmin['breadcrumbs']
    ?? [];
$breadcrumbs = $this->params['breadcrumbs'] ?? [];

$items = [
    [
        'label' => $homeLabel,
        'url' => $defaultRoute,
    ],
];

$appendBreadcrumb = static function (array &$items, $breadcrumb): void {
    if (is_array($breadcrumb)) {
        $label = $breadcrumb['label'] ?? '';

        if ($label === '') {
            return;
        }

        $items[] = [
            'label' => $label,
            'url' => $breadcrumb['url'] ?? null,
        ];
        return;
    }

    if ((string)$breadcrumb !== '') {
        $items[] = [
            'label' => (string)$breadcrumb,
            'url' => null,
        ];
    }
};

foreach ((array)$configuredBreadcrumbs as $breadcrumb) {
    $appendBreadcrumb($items, $breadcrumb);
}
foreach ((array)$breadcrumbs as $breadcrumb) {
    $appendBreadcrumb($items, $breadcrumb);
}

$last = end($items);
$lastLabel = is_array($last) ? (string)($last['label'] ?? '') : '';
reset($items);

if ($lastLabel !== (string)$title) {
    $items[] = [
        'label' => $title,
        'url' => null,
    ];
}
?>
<div class="row mb-2 align-items-center module-admin-breadcrumbs">
    <div class="col-sm-6">
        <h1 class="module-admin-page-title"><?= Html::encode($title) ?></h1>
    </div>
    <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right">
            <?php foreach ($items as $index => $item): ?>
                <?php $isLast = $index === array_key_last($items); ?>
                <?php if (!$isLast && !empty($item['url'])): ?>
                    <li class="breadcrumb-item">
                        <a href="<?= Html::encode(Url::to($item['url'])) ?>"><?= Html::encode($item['label']) ?></a>
                    </li>
                <?php else: ?>
                    <li class="breadcrumb-item<?= $isLast ? ' active' : '' ?>">
                        <?= Html::encode($item['label']) ?>
                    </li>
                <?php endif; ?>
            <?php endforeach; ?>
        </ol>
    </div>
</div>
