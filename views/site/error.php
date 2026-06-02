<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $name string */
/* @var $message string */

$this->title = $name;
?>
<!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Html::encode($this->title) ?></title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            background: #f7f9fc;
            color: #172033;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }

        .site-error.admin-error {
            width: min(560px, calc(100% - 32px));
            padding: 32px;
            border: 1px solid #dce3ee;
            border-radius: 8px;
            background: #ffffff;
        }

        .site-error__title {
            margin: 0 0 12px;
            font-size: 28px;
            line-height: 1.25;
            overflow-wrap: anywhere;
        }

        .site-error__message {
            margin: 0;
            color: #62708a;
            line-height: 1.7;
            overflow-wrap: anywhere;
        }
    </style>
</head>
<body>
    <main class="site-error admin-error">
        <h1 class="site-error__title"><?= Html::encode($name) ?></h1>
        <p class="site-error__message"><?= nl2br(Html::encode($message)) ?></p>
    </main>
</body>
</html>
