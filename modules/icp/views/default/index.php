<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */

$this->title = 'ICP 工具集合';
$this->params['breadcrumbs'][] = $this->title;

$toolItems = [
    [
        'title' => 'IP 查询',
        'description' => '按 IP 段筛选命中或未命中的 IP 列表。',
        'url' => ['/icp/tool/ip-query'],
        'available' => true,
    ],
    [
        'title' => '备案查询',
        'description' => '查询 ICP 备案信息并查看当前状态。',
        'url' => ['/icp/tool/icp-query'],
        'available' => true,
    ],
    [
        'title' => '机构查询',
        'description' => '后续恢复，当前不提供查询、筛选或状态操作。',
        'available' => false,
    ],
    [
        'title' => '信安漏覆盖',
        'description' => '后续恢复，当前不提供查询、筛选或状态操作。',
        'available' => false,
    ],
];
?>
<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">ICP 业务入口</h3>
            </div>
            <div class="card-body">
                <p class="lead mb-3">
                    ICP 工具按业务边界逐步恢复。
                </p>
                <p class="text-muted mb-4">
                    当前已接入 IP 查询和备案查询，其余工具会在后续版本继续补齐。
                </p>

                <div class="row">
                    <?php foreach ($toolItems as $item): ?>
                        <div class="col-md-6 mb-3">
                            <div class="border rounded p-3 h-100 bg-light">
                                <div class="font-weight-bold"><?= Html::encode($item['title']) ?></div>
                                <div class="text-muted small mb-3"><?= Html::encode($item['description']) ?></div>
                                <?php if (!empty($item['available']) && !empty($item['url'])): ?>
                                    <a class="btn btn-sm btn-primary" href="<?= Html::encode(Url::to($item['url'])) ?>">
                                        进入
                                    </a>
                                <?php else: ?>
                                    <button class="btn btn-sm btn-secondary" type="button" disabled>暂未接入</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>
