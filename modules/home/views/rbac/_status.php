<?php

use app\common\services\rbac\RbacDefaults;
use yii\helpers\Html;

/** @var int $status */

$status = (int)$status;
$statusMap = [
    RbacDefaults::STATUS_ACTIVE => ['admin-status-badge', 'badge-success', 'is-active', '有效'],
    RbacDefaults::STATUS_INACTIVE => ['admin-status-badge', 'badge-secondary', 'is-muted', '停用'],
];
$statusMeta = $statusMap[$status] ?? ['admin-status-badge', 'badge-light', 'is-muted', '未知'];
$label = array_pop($statusMeta);
$class = 'badge ' . implode(' ', $statusMeta);
?>
<span class="<?= Html::encode($class) ?>"><?= Html::encode($label) ?></span>
