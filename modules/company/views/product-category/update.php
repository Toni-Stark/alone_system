<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\modules\company\models\ProductCategory $model */
/** @var array $categories */

$this->title = '编辑分类';

$success = Yii::$app->session->getFlash('success');
$error   = Yii::$app->session->getFlash('error');
?>
<?php if ($success): ?>
    <div class="alert alert-success"><?= Html::encode($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= Html::encode($error) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title mb-0">编辑分类：<?= Html::encode($model->name ?? '') ?></h3>
    </div>
    <div class="card-body">
        <?= $this->render('_form', ['model' => $model, 'categories' => $categories]) ?>
    </div>
</div>
