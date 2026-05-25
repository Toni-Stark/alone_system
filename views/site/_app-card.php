<?php

use yii\helpers\Html;

/* @var $code string */
/* @var $title string */
/* @var $href string */
/* @var $summary string */
/* @var $app array */
/* @var $switchUrl string */

$app = is_array($app ?? null) ? $app : [];
$code = (string)($code ?? ($app['module'] ?? ''));
$title = (string)($title ?? ($app['label'] ?? ''));
$href = (string)($href ?? ($app['homeUrl'] ?? '#'));
$summary = (string)($summary ?? ($app['brand'] ?? ''));
$appId = (int)($app['app_id'] ?? 0);
$isSwitchCard = trim((string)($switchUrl ?? '')) !== '' && $appId > 0;
?>
<?php if ($isSwitchCard): ?>
    <button class="entry-card" type="button" data-app-switch data-app-id="<?= Html::encode((string)$appId) ?>">
        <span class="entry-code"><?= Html::encode($code) ?></span>
        <strong><?= Html::encode($title) ?></strong>
        <span><?= Html::encode($summary) ?></span>
    </button>
<?php else: ?>
    <a class="entry-card" href="<?= Html::encode($href) ?>">
        <span class="entry-code"><?= Html::encode($code) ?></span>
        <strong><?= Html::encode($title) ?></strong>
        <span><?= Html::encode($summary) ?></span>
    </a>
<?php endif; ?>
<style>
    .entry-card {
        display: grid;
        gap: 10px;
        width: 100%;
        min-height: 148px;
        padding: 22px;
        border: 1px solid var(--line, #dce3ee);
        border-radius: 8px;
        background: #ffffff;
        color: inherit;
        cursor: pointer;
        font: inherit;
        text-align: left;
        text-decoration: none;
        transition: border-color .16s ease, box-shadow .16s ease, transform .16s ease;
    }

    .entry-card:hover,
    .entry-card:focus {
        border-color: var(--accent, #1769aa);
        box-shadow: 0 12px 30px rgba(23, 105, 170, .12);
        outline: none;
        transform: translateY(-1px);
    }

    .entry-card:disabled {
        cursor: wait;
        opacity: .68;
        transform: none;
    }

    .entry-code {
        width: fit-content;
        min-height: 24px;
        padding: 0 8px;
        border-radius: 6px;
        background: var(--accent-soft, #e8f2fb);
        color: var(--accent, #1769aa);
        font-size: 12px;
        font-weight: 700;
        line-height: 24px;
    }

    .entry-card strong {
        font-size: 22px;
        line-height: 1.3;
    }

    .entry-card span:last-child {
        color: var(--muted, #62708a);
        font-size: 14px;
        line-height: 1.6;
    }
</style>
