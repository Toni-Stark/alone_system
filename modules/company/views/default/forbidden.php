<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */

\Yii::$app->response->statusCode = 403;
$this->title = '403 Forbidden | BAFULL Home Building Materials Co., Ltd';
?>

<style>
  .forbidden-page { min-height: 100vh; display: grid; place-items: center; padding: 48px 20px; background: #f4f5f7; color: #1a1d24; font-family: 'Inter', system-ui, sans-serif; }
  .forbidden-panel { width: min(100%, 560px); background: #fff; border: 1px solid #e2e6eb; border-radius: 10px; padding: 42px; text-align: center; box-shadow: 0 20px 60px rgba(15,17,23,.08); }
  .forbidden-code { font-family: 'Poppins', system-ui, sans-serif; font-size: 13px; font-weight: 700; letter-spacing: .18em; color: #4daa7d; text-transform: uppercase; margin-bottom: 14px; }
  .forbidden-title { font-family: 'Poppins', system-ui, sans-serif; font-size: clamp(28px, 4vw, 42px); line-height: 1.15; margin: 0 0 14px; }
  .forbidden-text { margin: 0 0 28px; color: #6b7280; font-size: 16px; }
  .forbidden-link { display: inline-flex; align-items: center; justify-content: center; min-height: 46px; padding: 0 22px; border-radius: 6px; background: #4daa7d; color: #fff; font-family: 'Poppins', system-ui, sans-serif; font-size: 14px; font-weight: 600; text-decoration: none; }
  .forbidden-link:hover { background: #3d8f68; color: #fff; }
</style>

<main class="forbidden-page">
  <section class="forbidden-panel" aria-labelledby="forbidden-title">
    <div class="forbidden-code">403 forbidden</div>
    <h1 class="forbidden-title" id="forbidden-title">您没有权限访问该页面</h1>
    <p class="forbidden-text">请返回首页，或联系管理员确认账号权限。</p>
    <a class="forbidden-link" href="<?= Html::encode(Url::to(['/company/default/index'])) ?>">返回首页</a>
  </section>
</main>
