<?php

use app\common\models\rbac\Staff;
use app\common\services\auth\StaffIdentity;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var Staff $staff */
/** @var StaffIdentity|null $identity */
/** @var array $bindStatus */
/** @var bool $wechatOpenAvailable */
/** @var array|string $wechatOpenBindConfigUrl */
/** @var array|string $wechatOpenUnbindUrl */

$this->title = '个人资料';
$success = Yii::$app->session->getFlash('success');
$error = Yii::$app->session->getFlash('error');
$isBound = !empty($bindStatus['bound']);
$bindConfigUrl = Url::to($wechatOpenBindConfigUrl);
$unbindUrl = Url::to($wechatOpenUnbindUrl);
$displayName = $identity instanceof StaffIdentity ? $identity->displayName() : ((string)$staff->nickname ?: (string)$staff->login_name);
$staffType = (int)$staff->type === Staff::TYPE_ADMIN ? '管理员' : '普通员工';
$statusLabel = (int)$staff->status === 1 ? '启用' : '停用';
$maskedOpenId = trim((string)($bindStatus['masked_openid'] ?? ''));
$maskedUnionId = trim((string)($bindStatus['masked_unionid'] ?? ''));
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
                <h3 class="card-title mb-0">基础信息</h3>
            </div>
            <div class="card-body p-0">
                <table class="table table-bordered mb-0">
                    <tbody>
                    <tr>
                        <th style="width: 160px;">员工ID</th>
                        <td><?= Html::encode((string)$staff->uid) ?></td>
                        <th style="width: 160px;">商户ID</th>
                        <td><?= Html::encode((string)$staff->merchant_id) ?></td>
                    </tr>
                    <tr>
                        <th>显示名称</th>
                        <td><?= Html::encode($displayName) ?></td>
                        <th>登录名</th>
                        <td><?= Html::encode((string)$staff->login_name) ?></td>
                    </tr>
                    <tr>
                        <th>手机号</th>
                        <td><?= Html::encode((string)$staff->mobile) ?></td>
                        <th>邮箱</th>
                        <td><?= Html::encode((string)$staff->email ?: '-') ?></td>
                    </tr>
                    <tr>
                        <th>员工类型</th>
                        <td><?= Html::encode($staffType) ?></td>
                        <th>状态</th>
                        <td><?= Html::encode($statusLabel) ?></td>
                    </tr>
                    <tr>
                        <th>创建时间</th>
                        <td><?= Html::encode((string)$staff->created_time) ?></td>
                        <th>更新时间</th>
                        <td><?= Html::encode((string)$staff->updated_time) ?></td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title mb-0">微信扫码登录</h3>
            </div>
            <div class="card-body" id="wechatBindProfile" data-config-url="<?= Html::encode($bindConfigUrl) ?>">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <div class="text-muted small">绑定状态</div>
                        <div class="h5 mb-0"><?= Html::encode($isBound ? '已绑定' : '未绑定') ?></div>
                    </div>
                    <span class="badge <?= $isBound ? 'badge-success' : 'badge-secondary' ?>">
                        <?= Html::encode($isBound ? 'Bound' : 'Unbound') ?>
                    </span>
                </div>

                <?php if ($isBound): ?>
                    <dl class="mb-3">
                        <dt class="text-muted small font-weight-normal">微信身份（脱敏）</dt>
                        <dd class="mb-1"><?= Html::encode($maskedOpenId !== '' ? $maskedOpenId : '-') ?></dd>
                        <dt class="text-muted small font-weight-normal">统一身份（脱敏）</dt>
                        <dd class="mb-0"><?= Html::encode($maskedUnionId !== '' ? $maskedUnionId : '-') ?></dd>
                    </dl>
                    <?= Html::beginForm($unbindUrl, 'post', ['id' => 'wechatUnbindForm']) ?>
                        <button type="submit" class="btn btn-outline-danger btn-sm">
                            <i class="fab fa-weixin mr-1"></i>解绑微信扫码登录
                        </button>
                    <?= Html::endForm() ?>
                <?php elseif ($wechatOpenAvailable): ?>
                    <button type="button" class="btn btn-success btn-sm" id="wechatBindOpen">
                        <i class="fab fa-weixin mr-1"></i>绑定微信扫码登录
                    </button>
                <?php else: ?>
                    <div class="alert alert-warning mb-0">微信扫码登录暂不可用。</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if (!$isBound && $wechatOpenAvailable): ?>
    <div class="modal fade" id="wechatBindModal" tabindex="-1" role="dialog" aria-labelledby="wechatBindTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="wechatBindTitle">绑定微信扫码登录</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="关闭">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body text-center">
                    <div class="border rounded p-3 mb-3">
                        <div id="wechatBindMount" style="min-height: 300px;" aria-live="polite"></div>
                    </div>
                    <div class="text-muted small" id="wechatBindStatus">等待扫码中...</div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php
$this->registerJsFile('@web/js/auth/wechat-bind.js', ['depends' => [\app\assets\AppAsset::class]], 'wechat-bind.js');
?>
