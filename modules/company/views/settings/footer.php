<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var array $settings */

$this->title = '底部设置';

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
                <h3 class="card-title mb-0">底部设置</h3>
            </div>
            <div class="card-body">
                <form method="post" action="<?= Html::encode(Url::to(['footer'])) ?>">
                    <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>

                    <div class="form-group mb-0">
                        <label for="settings-copyright">版权信息</label>
                        <?= Html::textInput('settings[copyright]', $settings['copyright'] ?? '', [
                            'class'       => 'form-control',
                            'id'          => 'settings-copyright',
                            'placeholder' => '© 2026 BAFULL Home Building Materials Co., Ltd. All rights reserved.',
                        ]) ?>
                        <small class="form-text text-muted mt-1">显示在页脚底部的版权文字。</small>
                    </div>

                    <div class="form-group mt-4 mb-0">
                        <?= Html::submitButton('保存', ['class' => 'btn btn-primary']) ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
