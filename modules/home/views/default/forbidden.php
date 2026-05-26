<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var string $message */
/** @var string $requested */

$this->title = '无权访问';
$requested = trim((string)($requested ?? ''));
?>
<div class="row">
    <div class="col-lg-8 col-xl-7">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">无权访问</h3>
            </div>
            <div class="card-body">
                <p class="lead mb-3"><?= Html::encode($message ?: '无权访问当前资源。') ?></p>
                <?php if ($requested !== ''): ?>
                    <p class="text-muted mb-4">请求资源：<?= Html::encode($requested) ?></p>
                <?php else: ?>
                    <p class="text-muted mb-4">请确认当前账号已开通对应应用或功能权限。</p>
                <?php endif; ?>
                <a class="btn btn-primary" href="<?= Html::encode(Url::to(['/home/default/application'])) ?>">返回应用选择</a>
            </div>
        </div>
    </div>
</div>
