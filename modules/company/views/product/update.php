<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\modules\company\models\Product $model */
/** @var app\modules\company\models\ProductCategory[] $categories */

$this->title = '编辑产品';

$success = Yii::$app->session->getFlash('success');
$error   = Yii::$app->session->getFlash('error');
?>
<?php if ($success): ?>
    <div class="alert alert-success"><?= Html::encode($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= Html::encode($error) ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title mb-0">编辑产品</h3>
            </div>
            <div class="card-body">
                <?= $this->render('_form', ['model' => $model, 'categories' => $categories]) ?>
            </div>
        </div>
    </div>
</div>
