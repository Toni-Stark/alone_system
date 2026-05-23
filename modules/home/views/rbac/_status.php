<?php

use app\common\models\rbac\Department;
use yii\helpers\Html;

/** @var int $status */

$isActive = (int)$status === Department::STATUS_ACTIVE;
$class = $isActive ? 'badge badge-success' : 'badge badge-secondary';
$label = $isActive ? '有效' : '停用';
?>
<span class="<?= Html::encode($class) ?>"><?= Html::encode($label) ?></span>
