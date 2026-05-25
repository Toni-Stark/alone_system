<?php

use app\common\models\rbac\Department;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var array $nodes */
/** @var int $level */
/** @var callable $rbacRoute */
/** @var callable $rbacUrl */

$level = $level ?? 0;
?>
<?php if (empty($nodes)): ?>
    <?php if ($level === 0): ?>
        <div class="text-muted">暂无部门。</div>
    <?php endif; ?>
<?php else: ?>
    <div class="list-group<?= $level === 0 ? '' : ' ml-4 mt-2' ?>">
        <?php foreach ($nodes as $node): ?>
            <?php
            $id = (int)$node['id'];
            $status = (int)$node['status'];
            $isActive = $status === Department::STATUS_ACTIVE;
            ?>
            <div class="list-group-item">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="font-weight-bold"><?= Html::encode($node['name']) ?></span>
                        <span class="text-muted small ml-2">ID: <?= Html::encode((string)$id) ?></span>
                        <span class="ml-2"><?= $this->renderFile(__DIR__ . '/_status.php', ['status' => $status]) ?></span>
                    </div>
                    <div class="btn-group btn-group-sm" role="group">
                        <a class="btn btn-outline-primary" href="<?= Html::encode($rbacUrl('create', ['pid' => $id])) ?>">新增子部门</a>
                        <a class="btn btn-outline-secondary" href="<?= Html::encode($rbacUrl('update', ['id' => $id])) ?>">编辑</a>
                        <?= Html::beginForm($rbacRoute('status', ['id' => $id]), 'post', ['class' => 'd-inline']) ?>
                            <?= Html::hiddenInput('status', $isActive ? Department::STATUS_INACTIVE : Department::STATUS_ACTIVE) ?>
                            <button type="submit" class="btn <?= $isActive ? 'btn-outline-warning' : 'btn-outline-success' ?>">
                                <?= Html::encode($isActive ? '停用' : '恢复') ?>
                            </button>
                        <?= Html::endForm() ?>
                    </div>
                </div>
                <?php if (!empty($node['children'])): ?>
                    <?= $this->render('../_tree', [
                        'nodes' => $node['children'],
                        'level' => $level + 1,
                        'rbacRoute' => $rbacRoute,
                        'rbacUrl' => $rbacUrl,
                    ]) ?>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
