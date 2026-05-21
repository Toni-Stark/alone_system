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

        .error-box {
            width: min(560px, calc(100% - 32px));
            padding: 32px;
            border: 1px solid #dce3ee;
            border-radius: 8px;
            background: #ffffff;
        }

        h1 {
            margin: 0 0 12px;
            font-size: 28px;
            line-height: 1.25;
        }

        p {
            margin: 0;
            color: #62708a;
            line-height: 1.7;
        }
    </style>
</head>
<body>
    <main class="error-box">
        <h1><?= Html::encode($name) ?></h1>
        <p><?= nl2br(Html::encode($message)) ?></p>
    </main>
</body>
</html>
