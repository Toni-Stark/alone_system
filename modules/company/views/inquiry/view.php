<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var app\modules\company\models\Inquiry $model */

$this->title = '工单详情 #' . $model->id;

$statusBadge = [
    0 => ['text' => '待处理', 'class' => 'badge-warning'],
    1 => ['text' => '跟进中', 'class' => 'badge-info'],
    2 => ['text' => '已成交', 'class' => 'badge-success'],
    3 => ['text' => '已关闭', 'class' => 'badge-secondary'],
];

$currentStatus = (int)$model->status;
$badge         = $statusBadge[$currentStatus] ?? ['text' => '未知', 'class' => 'badge-secondary'];

$waRaw  = (string)($model->whatsapp ?? '');
$waNum  = preg_replace('/[^0-9+]/', '', $waRaw);
$waLink = $waNum !== '' ? 'https://wa.me/' . $waNum : '';

$emailRaw  = (string)($model->email ?? '');
$emailLink = $emailRaw !== '' ? 'mailto:' . $emailRaw : '';

$updateStatusUrl = Url::to(['/company/inquiry/update-status']);
?>

<div class="row">
    <div class="col-lg-8">

        <div class="card mb-3">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="card-title mb-0"><?= Html::encode($this->title) ?></h3>
                <span class="badge <?= Html::encode($badge['class']) ?>"><?= Html::encode($badge['text']) ?></span>
            </div>
            <div class="card-body">
                <table class="table table-sm table-borderless">
                    <tr>
                        <th style="width:130px;">ID</th>
                        <td><?= Html::encode((string)$model->id) ?></td>
                    </tr>
                    <tr>
                        <th>姓名</th>
                        <td><?= Html::encode((string)$model->name) ?></td>
                    </tr>
                    <tr>
                        <th>邮箱</th>
                        <td>
                            <?= Html::encode($emailRaw) ?>
                            <?php if ($emailLink !== ''): ?>
                                &nbsp;<?= Html::a('<i class="fas fa-envelope"></i> 发送邮件', $emailLink, ['class' => 'btn btn-outline-secondary btn-sm']) ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th>WhatsApp</th>
                        <td>
                            <?= Html::encode($waRaw) ?>
                            <?php if ($waLink !== ''): ?>
                                &nbsp;<?= Html::a('<i class="fab fa-whatsapp"></i> 发送消息', $waLink, ['class' => 'btn btn-outline-success btn-sm', 'target' => '_blank', 'rel' => 'noopener noreferrer']) ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th>国家</th>
                        <td><?= Html::encode((string)($model->country ?? '')) ?></td>
                    </tr>
                    <?php if (!empty($model->product_id)): ?>
                    <tr>
                        <th>关联产品 ID</th>
                        <td><?= Html::encode((string)$model->product_id) ?></td>
                    </tr>
                    <?php endif; ?>
                    <tr>
                        <th>询盘内容</th>
                        <td><?= nl2br(Html::encode((string)$model->message)) ?></td>
                    </tr>
                    <tr>
                        <th>创建时间</th>
                        <td><?= Html::encode(date('Y-m-d H:i:s', (int)$model->created_at)) ?></td>
                    </tr>
                    <tr>
                        <th>更新时间</th>
                        <td><?= Html::encode(date('Y-m-d H:i:s', (int)$model->updated_at)) ?></td>
                    </tr>
                </table>
            </div>
            <?php if ($currentStatus === 0 || $currentStatus === 1): ?>
            <div class="card-footer">
                <div class="d-flex align-items-center">
                    <?php if ($currentStatus === 0): ?>
                        <button type="button" class="btn btn-primary" data-status-btn="1">开始跟进</button>
                    <?php else: ?>
                        <button type="button" class="btn btn-success" data-status-btn="2">标记成交</button>
                        <button type="button" class="btn btn-secondary ml-2" data-status-btn="3">关闭工单</button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <div class="card mb-3">
            <div class="card-header">
                <h3 class="card-title mb-0">跟进备注</h3>
            </div>
            <div class="card-body">
                <?php if (!empty($model->notes)): ?>
                    <pre class="bg-light p-2 rounded mb-3" style="white-space:pre-wrap;word-break:break-word;"><?= Html::encode((string)$model->notes) ?></pre>
                <?php else: ?>
                    <p class="text-muted mb-3">暂无备注。</p>
                <?php endif; ?>

                <?= Html::beginForm(['view', 'id' => $model->id], 'post') ?>
                    <div class="form-group">
                        <?= Html::textarea('notes', '', [
                            'class'       => 'form-control',
                            'rows'        => 3,
                            'placeholder' => '添加跟进备注…',
                        ]) ?>
                    </div>
                    <?= Html::submitButton('保存备注', ['class' => 'btn btn-primary']) ?>
                <?= Html::endForm() ?>
            </div>
        </div>

        <div class="mb-3">
            <?= Html::a('<i class="fas fa-arrow-left mr-1"></i>返回工单列表', ['index'], ['class' => 'btn btn-link']) ?>
        </div>

    </div>
</div>

<script>
(function () {
    var inquiryId       = <?= (int)$model->id ?>;
    var csrfToken       = <?= json_encode(Yii::$app->request->csrfToken) ?>;
    var updateStatusUrl = <?= json_encode($updateStatusUrl) ?>; // Ajax POST: update-status

    document.querySelectorAll('[data-status-btn]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var newStatus = parseInt(btn.getAttribute('data-status-btn'), 10);
            btn.disabled = true;
            var params = '_csrf=' + encodeURIComponent(csrfToken)
                + '&id=' + encodeURIComponent(inquiryId)
                + '&status=' + encodeURIComponent(newStatus);
            fetch(updateStatusUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: params
            }).then(function (r) { return r.json(); })
              .then(function (d) {
                  if (d.success) {
                      window.location.reload();
                  } else {
                      alert(d.message || '操作失败，请重试');
                      btn.disabled = false;
                  }
              }).catch(function () {
                  alert('网络错误，请重试');
                  btn.disabled = false;
              });
        });
    });
}());
</script>
