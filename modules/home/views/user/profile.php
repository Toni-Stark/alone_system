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

$this->title = 'Profile';
$success = Yii::$app->session->getFlash('success');
$error = Yii::$app->session->getFlash('error');
$displayName = $identity instanceof StaffIdentity ? $identity->displayName() : ((string)$staff->nickname ?: (string)$staff->login_name);
$staffType = (int)$staff->type === Staff::TYPE_ADMIN ? 'Admin' : 'Staff';
$statusLabel = (int)$staff->status === 1 ? 'Active' : 'Inactive';
$statusBadgeClass = (int)$staff->status === 1 ? 'badge-success is-active' : 'badge-secondary is-muted';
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
                <h3 class="card-title mb-0">Basic Info</h3>
            </div>
            <div class="card-body p-0">
                <dl class="admin-profile-fields mb-0">
                    <div class="admin-profile-field">
                        <dt>Staff ID</dt>
                        <dd><?= Html::encode((string)$staff->uid) ?></dd>
                    </div>
                    <div class="admin-profile-field">
                        <dt>Merchant ID</dt>
                        <dd><?= Html::encode((string)$staff->merchant_id) ?></dd>
                    </div>
                    <div class="admin-profile-field">
                        <dt>Display Name</dt>
                        <dd><?= Html::encode($displayName) ?></dd>
                    </div>
                    <div class="admin-profile-field">
                        <dt>Login Name</dt>
                        <dd><?= Html::encode((string)$staff->login_name) ?></dd>
                    </div>
                    <div class="admin-profile-field">
                        <dt>Phone</dt>
                        <dd><?= Html::encode((string)$staff->mobile) ?></dd>
                    </div>
                    <div class="admin-profile-field">
                        <dt>Email</dt>
                        <dd><?= Html::encode((string)$staff->email ?: '-') ?></dd>
                    </div>
                    <div class="admin-profile-field">
                        <dt>Role</dt>
                        <dd><span class="badge admin-status-badge badge-secondary is-muted"><?= Html::encode($staffType) ?></span></dd>
                    </div>
                    <div class="admin-profile-field">
                        <dt>Status</dt>
                        <dd><span class="badge admin-status-badge <?= $statusBadgeClass ?>"><?= Html::encode($statusLabel) ?></span></dd>
                    </div>
                    <div class="admin-profile-field">
                        <dt>Created</dt>
                        <dd><?= Html::encode((string)$staff->created_time) ?></dd>
                    </div>
                    <div class="admin-profile-field">
                        <dt>Updated</dt>
                        <dd><?= Html::encode((string)$staff->updated_time) ?></dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>
</div>

