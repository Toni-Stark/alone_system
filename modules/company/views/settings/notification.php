<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var array $settings */

$this->title = '通知设置';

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
                <h3 class="card-title mb-0">通知设置</h3>
            </div>
            <div class="card-body">
                <form method="post" action="<?= Html::encode(Url::to(['notification'])) ?>">
                    <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>

                    <div class="form-group">
                        <label for="settings-notify-emails">通知邮箱</label>
                        <?= Html::textarea('settings[notify_emails]', $settings['notify_emails'] ?? '', [
                            'class'       => 'form-control',
                            'id'          => 'settings-notify-emails',
                            'rows'        => 3,
                            'placeholder' => '每行一个邮箱地址',
                        ]) ?>
                        <small class="form-text text-muted">收到询盘时发送通知，每行填写一个邮箱。</small>
                    </div>

                    <div class="form-group">
                        <label for="settings-email-subject-template">邮件主题模板</label>
                        <?= Html::textInput('settings[email_subject_template]', $settings['email_subject_template'] ?? '', [
                            'class'       => 'form-control',
                            'id'          => 'settings-email-subject-template',
                            'placeholder' => '新询盘来自 {name}',
                        ]) ?>
                    </div>

                    <div class="form-group">
                        <label for="settings-email-body-template">邮件正文模板</label>
                        <?= Html::textarea('settings[email_body_template]', $settings['email_body_template'] ?? '', [
                            'class'       => 'form-control',
                            'id'          => 'settings-email-body-template',
                            'rows'        => 6,
                            'placeholder' => '您好，收到一条新询盘：\n姓名：{name}\n邮箱：{email}\n内容：{message}',
                        ]) ?>
                        <small class="form-text text-muted">可用占位符：{name}、{email}、{whatsapp}、{message}。</small>
                    </div>

                    <div class="form-group mb-0">
                        <?= Html::submitButton('保存', ['class' => 'btn btn-primary']) ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
