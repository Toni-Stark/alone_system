<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var string $name */
/** @var string $message */

$this->title = $name;
?>
<div class="admin-error-panel">
    <div class="card admin-error">
        <div class="card-body">
            <header class="admin-error-header">
                <span class="admin-error-label">系统提示</span>
                <h3 class="admin-error-title"><?= Html::encode($name) ?></h3>
            </header>
            <div class="admin-error-detail">
                <p class="admin-error-message mb-0"><?= nl2br(Html::encode($message)) ?></p>
            </div>
            <div class="admin-error-actions">
                <a class="btn btn-primary" href="<?= Html::encode(Url::to(['/home/default/application'])) ?>">
                    返回应用选择
                </a>
            </div>
        </div>
    </div>
</div>
