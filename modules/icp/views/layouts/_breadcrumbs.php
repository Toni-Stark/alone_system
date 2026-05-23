<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */

$title = $this->title ?: Yii::$app->name;
$breadcrumbs = $this->params['breadcrumbs'] ?? [];

$items = [
    [
        'label' => '首页',
        'url' => ['/icp/default/index'],
    ],
];

foreach ($breadcrumbs as $breadcrumb) {
    if (is_array($breadcrumb)) {
        $label = $breadcrumb['label'] ?? '';

        if ($label === '') {
            continue;
        }

        $items[] = [
            'label' => $label,
            'url' => $breadcrumb['url'] ?? null,
        ];
        continue;
    }

    if ((string)$breadcrumb !== '') {
        $items[] = [
            'label' => (string)$breadcrumb,
            'url' => null,
        ];
    }
}

$lastLabel = $items ? (string)end($items)['label'] : '';
reset($items);

if ($lastLabel !== (string)$title) {
    $items[] = [
        'label' => $title,
        'url' => null,
    ];
}
?>
<div class="row mb-2 align-items-center">
    <div class="col-sm-6">
        <h1 class="icp-admin-page-title"><?= Html::encode($title) ?></h1>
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
