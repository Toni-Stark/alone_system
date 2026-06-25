<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var array $departments */
/** @var array $departmentTree */
/** @var callable $rbacRoute */
/** @var callable $rbacUrl */

$this->title = '部门管理';
$success = Yii::$app->session->getFlash('success');
$error = Yii::$app->session->getFlash('error');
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
?>
<?php if ($success): ?>
    <div class="alert alert-success"><?= Html::encode($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= Html::encode($error) ?></div>
<?php endif; ?>

<div class="row rbac-tree-page rbac-department-page">
    <div class="col-lg-12">
        <div class="card rbac-tree-card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="card-title mb-0">部门层级</h3>
                <div class="admin-card-actions">
                    <a class="btn btn-primary btn-sm" href="<?= Html::encode($rbacUrl('create')) ?>">
                        <i class="fas fa-plus mr-1"></i>新增部门
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="rbac-tree-summary mb-3">
                    共 <?= Html::encode((string)count($departments)) ?> 个部门。停用部门前必须先处理有效子部门；恢复子部门前父级部门必须有效。
                </div>
                <?= $this->render('../_tree', [
                    'nodes' => $departmentTree,
                    'level' => 0,
                    'rbacRoute' => $rbacRoute,
                    'rbacUrl' => $rbacUrl,
                ]) ?>
            </div>
        </div>
    </div>
</div>
