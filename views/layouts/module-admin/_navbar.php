<?php

use yii\base\BaseObject;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var array|null $moduleAdmin */

$moduleAdmin = $moduleAdmin ?? ($this->params['moduleAdmin'] ?? []);
$moduleAdmin = is_array($moduleAdmin) ? $moduleAdmin : [];

$brand = $moduleAdmin['brand'] ?? [];
$brand = is_array($brand) ? $brand : ['label' => (string)$brand];
$title = $this->title ?: Yii::$app->name;
$contextLabel = $moduleAdmin['navbarLabel']
    ?? $moduleAdmin['label']
    ?? $brand['label']
    ?? $title;

$placeholderUrl = Url::to('#');
$userMenu = $moduleAdmin['userMenu'] ?? [];
$userMenu = is_array($userMenu) ? $userMenu : [];
$profileUrl = $userMenu['profileUrl'] ?? $placeholderUrl;
$settingsUrl = $userMenu['settingsUrl'] ?? $placeholderUrl;
$logoutUrl = $userMenu['logoutUrl'] ?? ['/home/user/logout'];
$identity = null;

if (Yii::$app->has('staffAuth')) {
    try {
        $staffAuth = Yii::$app->get('staffAuth', false);
        if ($staffAuth !== null && $staffAuth !== false) {
            $identity = $staffAuth->identity ?? null;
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
    } elseif (is_object($identity) && method_exists($identity, $field)) {
        $value = $identity->{$field}();
    }

    if (is_scalar($value)) {
        $value = trim((string)$value);
        return $value === '' ? null : $value;
    }

    return null;
};

$displayName = null;
foreach (['nickname', 'login_name', 'username', 'name', 'displayName', 'realname'] as $field) {
    $displayName = $readIdentityField($identity, $field);
    if ($displayName !== null) {
        break;
    }
}
$displayName = $displayName ?: '员工';
?>
<nav class="main-header navbar navbar-expand navbar-white navbar-light module-admin-navbar">
    <ul class="navbar-nav">
        <li class="nav-item">
            <a class="nav-link" data-widget="pushmenu" href="<?= Html::encode($placeholderUrl) ?>" role="button" aria-label="切换侧边栏">
                <i class="fas fa-bars"></i>
            </a>
        </li>
    </ul>

    <span class="navbar-text ml-2 module-admin-navbar-context"><?= Html::encode($contextLabel) ?></span>

    <ul class="navbar-nav ml-auto">
        <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle module-admin-user-toggle" href="<?= Html::encode($placeholderUrl) ?>" id="moduleAdminUserDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                <i class="fas fa-user-circle mr-1"></i>
                <span><?= Html::encode($displayName) ?></span>
            </a>
            <div class="dropdown-menu dropdown-menu-right" aria-labelledby="moduleAdminUserDropdown">
                <a class="dropdown-item disabled" href="<?= Html::encode(Url::to($profileUrl)) ?>" aria-disabled="true" title="暂未接入认证路由">
                    <i class="fas fa-id-card mr-2"></i>个人资料
                </a>
                <a class="dropdown-item disabled" href="<?= Html::encode(Url::to($settingsUrl)) ?>" aria-disabled="true" title="暂未接入认证路由">
                    <i class="fas fa-cog mr-2"></i>账号设置
                </a>
                <div class="dropdown-divider"></div>
                <a class="dropdown-item" href="<?= Html::encode(Url::to($logoutUrl)) ?>">
                    <i class="fas fa-sign-out-alt mr-2"></i>退出
                </a>
            </div>
        </li>
    </ul>
</nav>
