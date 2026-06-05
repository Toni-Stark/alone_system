<?php

use yii\helpers\Html;
use yii\helpers\Json;

/** @var array $payload */
/** @var string $error */

$this->title = '插件研判';
$payload = is_array($payload ?? null) ? $payload : [];
$error = trim((string)($error ?? ''));
$hasPayload = $payload !== [] && $error === '';
$verifyPayload = $hasPayload ? [
    'id' => (int)($payload['id'] ?? 0),
    'data_type' => (int)($payload['data_type'] ?? 0),
    'msg' => (string)($payload['msg'] ?? ''),
    'token' => (string)($payload['token'] ?? ''),
    'plugin_task_api' => (string)($payload['plugin_task_api'] ?? ''),
    'plugin_result_api' => (string)($payload['plugin_result_api'] ?? ''),
] : [];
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
            padding: 16px;
            color: #1f2937;
            background: #f8fafc;
            font: 14px/1.6 Arial, "Microsoft YaHei", sans-serif;
        }

        .verify-panel {
            max-width: 520px;
            padding: 16px;
            border: 1px solid #d8dee9;
            border-radius: 6px;
            background: #ffffff;
        }

        .verify-title {
            margin: 0 0 8px;
            font-size: 16px;
            font-weight: 600;
        }

        .verify-message {
            margin: 0;
            color: #4b5563;
        }

        .verify-error {
            color: #b91c1c;
        }
    </style>
</head>
<body>
<main class="verify-panel" data-role="infosec-dns-verify">
    <?php if ($hasPayload): ?>
        <h1 class="verify-title">插件研判任务</h1>
        <p class="verify-message">
            ID <?= Html::encode((string)$verifyPayload['id']) ?>,
            data_type <?= Html::encode((string)$verifyPayload['data_type']) ?>,
            msg <?= Html::encode((string)$verifyPayload['msg']) ?>
        </p>
        <script>
            window.__INFOSEC_DNS_VERIFY__ = <?= Json::htmlEncode($verifyPayload) ?>;
        </script>
    <?php else: ?>
        <h1 class="verify-title verify-error">参数错误</h1>
        <p class="verify-message verify-error"><?= Html::encode($error === '' ? '研判参数缺失或格式异常。' : $error) ?></p>
    <?php endif; ?>
</main>
</body>
</html>
