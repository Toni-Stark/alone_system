<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var string $message */
/** @var string $requested */

$this->title = '无权访问';
$requested = trim((string)($requested ?? ''));
?>
<?php $this->beginPage(); ?>
<!DOCTYPE html>
<html lang="<?= Html::encode(Yii::$app->language ?: 'zh-CN') ?>">
<head>
    <meta charset="<?= Html::encode(Yii::$app->charset) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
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

        .forbidden-shell {
            display: flex;
            min-height: 100vh;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }

        .forbidden-panel {
            width: min(680px, 100%);
            padding: 36px;
            border: 1px solid rgba(217, 226, 239, .86);
            border-radius: 8px;
            background: rgba(255, 255, 255, .94);
            box-shadow: var(--shadow);
        }

        .forbidden-title {
            margin: 0 0 12px;
            font-size: 28px;
            font-weight: 700;
            letter-spacing: 0;
            line-height: 1.25;
        }

        .forbidden-message {
            margin: 0 0 12px;
            font-size: 16px;
        }

        .forbidden-detail {
            margin: 0 0 24px;
            color: var(--muted);
            font-size: 14px;
            overflow-wrap: anywhere;
        }

        .forbidden-action {
            display: inline-flex;
            align-items: center;
            min-height: 40px;
            padding: 0 16px;
            border-radius: 6px;
            background: var(--accent);
            color: #ffffff;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            transition: background .16s ease, box-shadow .16s ease;
        }

        .forbidden-action:hover,
        .forbidden-action:focus-visible {
            background: var(--accent-strong);
            box-shadow: 0 10px 24px rgba(15, 111, 143, .18);
            outline: none;
        }

        @media (max-width: 720px) {
            .forbidden-shell {
                align-items: flex-start;
                padding: 24px 14px;
            }

            .forbidden-panel {
                padding: 24px;
            }
        }
    </style>
</head>
<body>
<?php $this->beginBody(); ?>
<main class="forbidden-shell">
    <section class="forbidden-panel" aria-labelledby="forbidden-title">
        <h1 class="forbidden-title" id="forbidden-title">无权访问</h1>
        <p class="forbidden-message"><?= Html::encode($message ?: '无权访问当前资源。') ?></p>
        <?php if ($requested !== ''): ?>
            <p class="forbidden-detail">请求资源：<?= Html::encode($requested) ?></p>
        <?php else: ?>
            <p class="forbidden-detail">请确认当前账号已开通对应应用或功能权限。</p>
        <?php endif; ?>
        <a class="forbidden-action" href="<?= Html::encode(Url::to(['/home/default/application'])) ?>">返回应用选择</a>
    </section>
</main>
<?php $this->endBody(); ?>
</body>
</html>
<?php $this->endPage(); ?>
