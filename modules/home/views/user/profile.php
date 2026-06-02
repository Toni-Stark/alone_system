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
$statusBadgeClass = (int)$staff->status === 1 ? 'badge-success is-active' : 'badge-secondary is-muted';
$maskedOpenId = trim((string)($bindStatus['masked_openid'] ?? ''));
$maskedUnionId = trim((string)($bindStatus['masked_unionid'] ?? ''));
?>

<?php if ($success): ?>
    <div class="alert alert-success"><?= Html::encode($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= Html::encode($error) ?></div>
<?php endif; ?>

<div class="admin-profile-page admin-profile">
    <div class="admin-profile-grid">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title mb-0">基础信息</h3>
            </div>
            <div class="card-body p-0">
                <dl class="admin-profile-fields mb-0">
                    <div class="admin-profile-field">
                        <dt>员工ID</dt>
                        <dd><?= Html::encode((string)$staff->uid) ?></dd>
                    </div>
                    <div class="admin-profile-field">
                        <dt>商户ID</dt>
                        <dd><?= Html::encode((string)$staff->merchant_id) ?></dd>
                    </div>
                    <div class="admin-profile-field">
                        <dt>显示名称</dt>
                        <dd><?= Html::encode($displayName) ?></dd>
                    </div>
                    <div class="admin-profile-field">
                        <dt>登录名</dt>
                        <dd><?= Html::encode((string)$staff->login_name) ?></dd>
                    </div>
                    <div class="admin-profile-field">
                        <dt>手机号</dt>
                        <dd><?= Html::encode((string)$staff->mobile) ?></dd>
                    </div>
                    <div class="admin-profile-field">
                        <dt>邮箱</dt>
                        <dd><?= Html::encode((string)$staff->email ?: '-') ?></dd>
                    </div>
                    <div class="admin-profile-field">
                        <dt>员工类型</dt>
                        <dd><span class="badge admin-status-badge badge-secondary is-muted"><?= Html::encode($staffType) ?></span></dd>
                    </div>
                    <div class="admin-profile-field">
                        <dt>状态</dt>
                        <dd><span class="badge admin-status-badge <?= $statusBadgeClass ?>"><?= Html::encode($statusLabel) ?></span></dd>
                    </div>
                    <div class="admin-profile-field">
                        <dt>创建时间</dt>
                        <dd><?= Html::encode((string)$staff->created_time) ?></dd>
                    </div>
                    <div class="admin-profile-field">
                        <dt>更新时间</dt>
                        <dd><?= Html::encode((string)$staff->updated_time) ?></dd>
                    </div>
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title mb-0">微信扫码登录</h3>
            </div>
            <div class="card-body" id="wechatBindProfile" data-config-url="<?= Html::encode($bindConfigUrl) ?>">
                <div class="admin-profile-status">
                    <div>
                        <div class="admin-profile-status__title">绑定状态</div>
                        <div class="admin-profile-status__value"><?= Html::encode($isBound ? '已绑定' : '未绑定') ?></div>
                    </div>
                    <span class="badge admin-status-badge <?= $isBound ? 'badge-success is-active' : 'badge-secondary is-muted' ?>">
                        <?= Html::encode($isBound ? '已绑定' : '未绑定') ?>
                    </span>
                </div>

                <?php if ($isBound): ?>
                    <dl class="admin-profile-identity">
                        <dt>微信身份（脱敏）</dt>
                        <dd class="mb-1"><?= Html::encode($maskedOpenId !== '' ? $maskedOpenId : '-') ?></dd>
                        <dt>统一身份（脱敏）</dt>
                        <dd class="mb-0"><?= Html::encode($maskedUnionId !== '' ? $maskedUnionId : '-') ?></dd>
                    </dl>
                    <?= Html::beginForm($unbindUrl, 'post', ['id' => 'wechatUnbindForm']) ?>
                        <div class="admin-profile-actions">
                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                <i class="fab fa-weixin mr-1"></i>解绑微信扫码登录
                            </button>
                        </div>
                    <?= Html::endForm() ?>
                <?php elseif ($wechatOpenAvailable): ?>
                    <div class="admin-profile-actions">
                        <button type="button" class="btn btn-success btn-sm" id="wechatBindOpen">
                            <i class="fab fa-weixin mr-1"></i>绑定微信扫码登录
                        </button>
                    </div>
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
