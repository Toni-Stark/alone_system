<?php

use app\common\models\rbac\Role;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var array $roles */
/** @var array $roleTree */
/** @var callable $rbacRoute */
/** @var callable $rbacUrl */

$this->title = '角色管理';
$success = Yii::$app->session->getFlash('success');
$error = Yii::$app->session->getFlash('error');

$renderRoleTree = static function (array $nodes, int $level = 0) use (&$renderRoleTree, $rbacRoute, $rbacUrl): string {
    if (empty($nodes)) {
        return $level === 0 ? '<div class="text-muted">暂无角色。</div>' : '';
    }

    $html = '<div class="list-group' . ($level === 0 ? '' : ' ml-4 mt-2') . '">';
    foreach ($nodes as $node) {
        $id = (int)$node['id'];
        $status = (int)$node['status'];
        $isActive = $status === Role::STATUS_ACTIVE;
        $badgeClass = $isActive ? 'badge badge-success' : 'badge badge-secondary';
        $badgeLabel = $isActive ? '有效' : '停用';

        $html .= '<div class="list-group-item">';
        $html .= '<div class="d-flex align-items-center justify-content-between">';
        $html .= '<div>';
        $html .= '<span class="font-weight-bold">' . Html::encode($node['name']) . '</span>';
        $html .= '<span class="text-muted small ml-2">ID: ' . Html::encode((string)$id) . '</span>';
        $html .= '<span class="text-muted small ml-2">部门: ' . Html::encode((string)($node['department_name'] ?? '未分配部门')) . '</span>';
        $html .= '<span class="ml-2 ' . Html::encode($badgeClass) . '">' . Html::encode($badgeLabel) . '</span>';
        $html .= '</div>';
        $html .= '<div class="btn-group btn-group-sm" role="group">';
        $html .= '<a class="btn btn-outline-primary" href="' . Html::encode($rbacUrl('create', ['pid' => $id, 'department_id' => (int)$node['dept_id']])) . '">新增子角色</a>';
        $html .= '<a class="btn btn-outline-secondary" href="' . Html::encode($rbacUrl('update', ['id' => $id])) . '">编辑</a>';
        $html .= Html::beginForm($rbacRoute('status', ['id' => $id]), 'post', ['class' => 'd-inline']);
        $html .= Html::hiddenInput('status', $isActive ? Role::STATUS_INACTIVE : Role::STATUS_ACTIVE);
        $html .= '<button type="submit" class="btn ' . ($isActive ? 'btn-outline-warning' : 'btn-outline-success') . '">';
        $html .= Html::encode($isActive ? '停用' : '恢复');
        $html .= '</button>';
        $html .= Html::endForm();
        $html .= '</div>';
        $html .= '</div>';

        if (!empty($node['children'])) {
            $html .= $renderRoleTree($node['children'], $level + 1);
        }

        $html .= '</div>';
    }
    $html .= '</div>';

    return $html;
};
?>
<?php if ($success): ?>
    <div class="alert alert-success"><?= Html::encode($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= Html::encode($error) ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-11">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="card-title mb-0">角色层级</h3>
                <a class="btn btn-primary btn-sm ml-auto" href="<?= Html::encode($rbacUrl('create')) ?>">
                    新增角色
                </a>
            </div>
            <div class="card-body">
                <div class="text-muted small mb-3">
                    共 <?= Html::encode((string)count($roles)) ?> 个角色。角色停用和恢复只能通过 POST 提交；停用前必须先处理有效子角色。
                </div>
                <?= $renderRoleTree($roleTree) ?>
            </div>
        </div>
    </div>
</div>
