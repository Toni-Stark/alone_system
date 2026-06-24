<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var array $settings */

$this->title = '联系方式设置';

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
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title mb-0">联系方式设置</h3>
            </div>
            <div class="card-body">
                <form method="post" action="<?= Html::encode(Url::to(['contact'])) ?>">
                    <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>

                    <div class="form-group">
                        <label for="settings-whatsapp">WhatsApp</label>
                        <?= Html::textInput('settings[whatsapp]', $settings['whatsapp'] ?? '', [
                            'class'       => 'form-control',
                            'id'          => 'settings-whatsapp',
                            'placeholder' => '请输入 WhatsApp 号码',
                        ]) ?>
                    </div>

                    <div class="form-group">
                        <label for="settings-email">邮箱</label>
                        <?= Html::textInput('settings[email]', $settings['email'] ?? '', [
                            'class'       => 'form-control',
                            'id'          => 'settings-email',
                            'placeholder' => '请输入联系邮箱',
                        ]) ?>
                    </div>

                    <div class="form-group">
                        <label for="settings-social-facebook">Facebook</label>
                        <?= Html::textInput('settings[social_facebook]', $settings['social_facebook'] ?? '', [
                            'class'       => 'form-control',
                            'id'          => 'settings-social-facebook',
                            'placeholder' => 'https://facebook.com/...',
                        ]) ?>
                    </div>

                    <div class="form-group">
                        <label for="settings-social-instagram">Instagram</label>
                        <?= Html::textInput('settings[social_instagram]', $settings['social_instagram'] ?? '', [
                            'class'       => 'form-control',
                            'id'          => 'settings-social-instagram',
                            'placeholder' => 'https://instagram.com/...',
                        ]) ?>
                    </div>

                    <div class="form-group">
                        <label for="settings-social-youtube">YouTube</label>
                        <?= Html::textInput('settings[social_youtube]', $settings['social_youtube'] ?? '', [
                            'class'       => 'form-control',
                            'id'          => 'settings-social-youtube',
                            'placeholder' => 'https://youtube.com/...',
                        ]) ?>
                    </div>

                    <div class="form-group">
                        <label for="settings-social-linkedin">LinkedIn</label>
                        <?= Html::textInput('settings[social_linkedin]', $settings['social_linkedin'] ?? '', [
                            'class'       => 'form-control',
                            'id'          => 'settings-social-linkedin',
                            'placeholder' => 'https://linkedin.com/...',
                        ]) ?>
                    </div>

                    <div class="form-group mb-0">
                        <?= Html::submitButton('保存', ['class' => 'btn btn-primary']) ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
