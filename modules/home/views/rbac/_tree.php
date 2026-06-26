<?php

use app\common\models\rbac\Department;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var array $nodes */
/** @var int $level */
/** @var callable $rbacRoute */
/** @var callable $rbacUrl */
/** @var bool $modalMode */

$level     = $level ?? 0;
$modalMode = $modalMode ?? false;
?>
<?php if (empty($nodes)): ?>
    <?php if ($level === 0): ?>
        <div class="admin-empty-state">No departments yet.</div>
    <?php endif; ?>
<?php else: ?>
    <div class="<?= $level === 0 ? 'rbac-tree ' : '' ?>list-group">
        <?php foreach ($nodes as $node): ?>
            <?php
            $id       = (int)$node['id'];
            $status   = (int)$node['status'];
            $isActive = $status === Department::STATUS_ACTIVE;
            ?>
            <div class="list-group-item">
                <div class="rbac-tree-node">
                    <div class="rbac-tree-node__main">
                        <span class="font-weight-bold"><?= Html::encode($node['name']) ?></span>
                        <span class="rbac-tree-node__meta ml-2">ID: <?= Html::encode((string)$id) ?></span>
                        <span class="ml-2"><?= $this->renderFile(__DIR__ . '/_status.php', ['status' => $status]) ?></span>
                    </div>
                    <div class="d-flex flex-wrap align-items-center">
                        <?php if ($modalMode): ?>
                            <button type="button"
                                    class="btn btn-outline-primary btn-sm mr-1 mb-1 dept-add-child-btn"
                                    data-pid="<?= $id ?>">Add Sub-department</button>
                            <button type="button"
                                    class="btn btn-outline-secondary btn-sm mr-1 mb-1 dept-edit-btn"
                                    data-id="<?= $id ?>">Edit</button>
                        <?php else: ?>
                            <a class="btn btn-outline-primary btn-sm mr-1 mb-1"
                               href="<?= Html::encode($rbacUrl('create', ['pid' => $id])) ?>">Add Sub-department</a>
                            <a class="btn btn-outline-secondary btn-sm mr-1 mb-1"
                               href="<?= Html::encode($rbacUrl('update', ['id' => $id])) ?>">Edit</a>
                        <?php endif; ?>
                        <?= Html::beginForm($rbacRoute('status', ['id' => $id]), 'post', ['class' => 'd-inline-block mb-1']) ?>
                            <?= Html::hiddenInput('status', $isActive ? Department::STATUS_INACTIVE : Department::STATUS_ACTIVE) ?>
                            <button type="submit" class="btn btn-sm <?= $isActive ? 'btn-outline-warning' : 'btn-outline-success' ?>">
                                <?= Html::encode($isActive ? 'Disable' : 'Enable') ?>
                            </button>
                        <?= Html::endForm() ?>
                    </div>
                </div>
                <?php if (!empty($node['children'])): ?>
                    <?= $this->render('../_tree', [
                        'nodes'      => $node['children'],
                        'level'      => $level + 1,
                        'rbacRoute'  => $rbacRoute,
                        'rbacUrl'    => $rbacUrl,
                        'modalMode'  => $modalMode,
                    ]) ?>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
