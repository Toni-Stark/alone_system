<?php

use app\common\models\rbac\Role;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var array $roles */
/** @var array $roleTree */
/** @var callable $rbacRoute */
/** @var callable $rbacUrl */

$this->title = '岗位管理';
$success = Yii::$app->session->getFlash('success');
$error = Yii::$app->session->getFlash('error');
$view = $this;
$this->registerCss(<<<'CSS'
body.module-admin .rbac-tree,
body.module-admin .rbac-tree .list-group,
body.module-admin .rbac-tree .list-group-item,
body.module-admin .rbac-tree-node,
body.module-admin .rbac-tree-node__main {
    min-width: 0;
}

body.module-admin .rbac-tree-node__main {
    overflow-wrap: anywhere;
}

body.module-admin .rbac-tree-node .btn {
    white-space: normal;
}
CSS, [], 'rbac-tree-narrow-wrap');

$renderRoleTree = static function (array $nodes, int $level = 0) use (&$renderRoleTree, $rbacRoute, $rbacUrl, $view): string {
    if (empty($nodes)) {
        return $level === 0 ? '<div class="admin-empty-state">暂无岗位。</div>' : '';
    }

    $html = '<div class="' . ($level === 0 ? 'rbac-tree ' : '') . 'list-group">';
    foreach ($nodes as $node) {
        $id = (int)$node['id'];
        $status = (int)$node['status'];
        $isActive = $status === Role::STATUS_ACTIVE;

        $html .= '<div class="list-group-item">';
        $html .= '<div class="rbac-tree-node">';
        $html .= '<div class="rbac-tree-node__main">';
        $html .= '<span class="font-weight-bold">' . Html::encode($node['name']) . '</span>';
        $html .= '<span class="rbac-tree-node__meta ml-2">ID: ' . Html::encode((string)$id) . '</span>';
        $html .= '<span class="rbac-tree-node__meta ml-2">部门: ' . Html::encode((string)($node['department_name'] ?? '未分配部门')) . '</span>';
        $html .= '<span class="ml-2">' . $view->renderFile(__DIR__ . '/../_status.php', ['status' => $status]) . '</span>';
        $html .= '</div>';
        $html .= '<div class="d-flex flex-wrap align-items-center">';
        $html .= '<a class="btn btn-outline-primary btn-sm mr-1 mb-1" href="' . Html::encode($rbacUrl('create', ['pid' => $id, 'department_id' => (int)$node['dept_id']])) . '">新增子岗位</a>';
        $html .= '<a class="btn btn-outline-secondary btn-sm mr-1 mb-1" href="' . Html::encode($rbacUrl('update', ['id' => $id])) . '">编辑</a>';
        $html .= Html::beginForm($rbacRoute('status', ['id' => $id]), 'post', ['class' => 'd-inline-block mb-1']);
        $html .= Html::hiddenInput('status', $isActive ? Role::STATUS_INACTIVE : Role::STATUS_ACTIVE);
        $html .= '<button type="submit" class="btn btn-sm ' . ($isActive ? 'btn-outline-warning' : 'btn-outline-success') . '">';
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

<div class="row rbac-tree-page rbac-role-page">
    <div class="col-lg-12">
        <div class="card rbac-tree-card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="card-title mb-0">岗位层级</h3>
                <div class="admin-card-actions">
                    <a class="btn btn-primary btn-sm" href="<?= Html::encode($rbacUrl('create')) ?>">
                        <i class="fas fa-plus mr-1"></i>新增岗位
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="rbac-tree-summary mb-3">
                    共 <?= Html::encode((string)count($roles)) ?> 个岗位。岗位停用和恢复只能通过 POST 提交；停用前必须先处理有效子岗位。
                </div>
                <?= $renderRoleTree($roleTree) ?>
            </div>
        </div>
    </div>
</div>
