<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var string $name */
/** @var string $message */

$this->title = $name;
?>
<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><?= Html::encode($name) ?></h3>
            </div>
            <div class="card-body">
                <p class="lead mb-0"><?= nl2br(Html::encode($message)) ?></p>
            </div>
        </div>
    </div>
</div>
