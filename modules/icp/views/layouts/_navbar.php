<?php

use yii\base\BaseObject;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */

$title = $this->title ?: Yii::$app->name;
$placeholderUrl = Url::to('#');
$profileUrl = $placeholderUrl;
$settingsUrl = $placeholderUrl;
$logoutUrl = $placeholderUrl;
$identity = null;

if (Yii::$app->has('user', true)) {
    try {
        $user = Yii::$app->get('user', false);
        if ($user !== null && $user !== false) {
            $identity = $user->identity ?? null;
        }
    } catch (Throwable $e) {
        $identity = null;
    }
}

$readIdentityField = static function ($identity, string $field): ?string {
    if ($identity === null) {
        return null;
    }

    $value = null;

    if (is_array($identity) && array_key_exists($field, $identity)) {
        $value = $identity[$field];
    } elseif ($identity instanceof ArrayAccess && $identity->offsetExists($field)) {
        $value = $identity[$field];
    } elseif ($identity instanceof BaseObject && $identity->canGetProperty($field)) {
        $value = $identity->{$field};
    } elseif (is_object($identity) && property_exists($identity, $field)) {
        $value = $identity->{$field};
    } elseif (is_object($identity) && method_exists($identity, '__isset') && isset($identity->{$field})) {
        $value = $identity->{$field};
    }

    if (is_scalar($value)) {
        $value = trim((string)$value);
        return $value === '' ? null : $value;
    }

    return null;
};

$displayName = null;
foreach (['username', 'name', 'nickname', 'displayName', 'realname'] as $field) {
    $displayName = $readIdentityField($identity, $field);
    if ($displayName !== null) {
        break;
    }
}
$displayName = $displayName ?: '未登录用户';
?>
<nav class="main-header navbar navbar-expand navbar-white navbar-light icp-admin-navbar">
    <ul class="navbar-nav">
        <li class="nav-item">
            <a class="nav-link" data-widget="pushmenu" href="<?= Html::encode($placeholderUrl) ?>" role="button" aria-label="切换侧边栏">
                <i class="fas fa-bars"></i>
            </a>
        </li>
    </ul>

    <span class="navbar-text ml-2 icp-admin-navbar-context"><?= Html::encode($title) ?></span>

    <ul class="navbar-nav ml-auto">
        <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle icp-admin-user-toggle" href="<?= Html::encode($placeholderUrl) ?>" id="icpUserDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                <i class="fas fa-user-circle mr-1"></i>
                <span><?= Html::encode($displayName) ?></span>
            </a>
            <div class="dropdown-menu dropdown-menu-right" aria-labelledby="icpUserDropdown">
                <a class="dropdown-item disabled" href="<?= Html::encode($profileUrl) ?>" aria-disabled="true" title="暂未接入认证路由">
                    <i class="fas fa-id-card mr-2"></i>个人资料
                </a>
                <a class="dropdown-item disabled" href="<?= Html::encode($settingsUrl) ?>" aria-disabled="true" title="暂未接入认证路由">
                    <i class="fas fa-cog mr-2"></i>账号设置
                </a>
                <div class="dropdown-divider"></div>
                <a class="dropdown-item disabled" href="<?= Html::encode($logoutUrl) ?>" aria-disabled="true" title="暂未接入认证路由">
                    <i class="fas fa-sign-out-alt mr-2"></i>退出
                </a>
            </div>
        </li>
    </ul>
</nav>
