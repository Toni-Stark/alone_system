<?php

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'CMS v2 v0.1';

$cards = [
    [
        'code' => 'icp',
        'title' => 'ICP',
        'href' => Url::to(['/icp']),
        'summary' => '占位入口已就绪，真实流程将在后续版本接入。',
    ],
    [
        'code' => 'beian',
        'title' => '备案',
        'href' => Url::to(['/beian']),
        'summary' => '占位入口已就绪，真实流程将在后续版本接入。',
    ],
];
?>
<!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Html::encode($this->title) ?></title>
    <style>
        :root {
            color-scheme: light;
            --page: #f7f9fc;
            --panel: #ffffff;
            --text: #172033;
            --muted: #62708a;
            --line: #dce3ee;
            --accent: #1769aa;
            --accent-soft: #e8f2fb;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background: var(--page);
            color: var(--text);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }

        .shell {
            width: min(1080px, calc(100% - 40px));
            margin: 0 auto;
            padding: 56px 0;
        }

        .status {
            background: var(--panel);
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 32px;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            min-height: 28px;
            padding: 0 10px;
            border-radius: 999px;
            background: var(--accent-soft);
            color: var(--accent);
            font-size: 13px;
            font-weight: 700;
        }

        h1 {
            margin: 18px 0 12px;
            font-size: 34px;
            line-height: 1.2;
        }

        .lead {
            max-width: 760px;
            margin: 0;
            color: var(--muted);
            font-size: 16px;
            line-height: 1.75;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
            margin-top: 24px;
        }

        .note {
            margin-top: 20px;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.7;
        }

        @media (max-width: 720px) {
            .shell {
                width: min(100% - 24px, 1080px);
                padding: 28px 0;
            }

            .status {
                padding: 22px;
            }

            h1 {
                font-size: 28px;
            }

            .grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <main class="shell">
        <section class="status" aria-labelledby="page-title">
            <span class="eyebrow">初始化完成</span>
            <h1 id="page-title">CMS v2 v0.1</h1>
            <p class="lead">
                当前版本只完成基础框架初始化与占位入口交付，不包含真实业务流程、账号会话或开通能力。
            </p>

            <div class="grid" aria-label="可见入口">
                <?php foreach ($cards as $card): ?>
                    <?= $this->render('_app-card', $card) ?>
                <?php endforeach; ?>
            </div>

            <p class="note">后续版本会在对应入口内逐步接入实际功能。</p>
        </section>
    </main>
</body>
</html>
