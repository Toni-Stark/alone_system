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
        'icon' => 'fas fa-network-wired',
        'meta' => '本地处理',
    ],
    [
        'title' => '备案查询',
        'description' => '查询 ICP 备案信息并查看当前状态。',
        'url' => ['/icp/tool/icp-query'],
        'available' => true,
        'icon' => 'fas fa-search',
        'meta' => '接口查询',
    ],
    [
        'title' => '机构查询',
        'description' => '后续恢复，当前不提供查询、筛选或状态操作。',
        'available' => false,
        'icon' => 'fas fa-building',
        'meta' => '规划中',
    ],
    [
        'title' => '信安漏覆盖',
        'description' => '后续恢复，当前不提供查询、筛选或状态操作。',
        'available' => false,
        'icon' => 'fas fa-shield-alt',
        'meta' => '规划中',
    ],
];
?>
<div class="icp-tool-entry-page">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">ICP 业务入口</h3>
                </div>
                <div class="card-body">
                    <div class="icp-tool-entry-intro mb-4">
                        <div>
                            <div class="icp-tool-entry-kicker">工具集合</div>
                            <p class="icp-tool-panel-note">
                                当前已接入 IP 查询和备案查询，其余工具保留入口状态，避免误触发未接入流程。
                            </p>
                        </div>
                        <span class="badge badge-light icp-tool-entry-total">2 个已接入</span>
                    </div>

                    <div class="icp-tool-entry-grid">
                        <?php foreach ($toolItems as $item): ?>
                            <div class="icp-tool-entry-card<?= !empty($item['available']) ? ' is-available' : ' is-disabled' ?>">
                                <div class="icp-tool-entry-header">
                                    <span class="icp-tool-entry-icon" aria-hidden="true">
                                        <i class="<?= Html::encode($item['icon']) ?>"></i>
                                    </span>
                                    <div class="icp-tool-entry-badges">
                                        <span class="badge badge-light icp-tool-entry-meta"><?= Html::encode($item['meta']) ?></span>
                                        <span class="badge <?= !empty($item['available']) ? 'badge-success' : 'badge-secondary' ?> icp-tool-entry-status">
                                            <?= !empty($item['available']) ? '已接入' : '暂未接入' ?>
                                        </span>
                                    </div>
                                </div>
                                <h4 class="icp-tool-entry-title mt-3"><?= Html::encode($item['title']) ?></h4>
                                <p class="icp-tool-entry-description"><?= Html::encode($item['description']) ?></p>
                                <div class="icp-tool-entry-actions">
                                <?php if (!empty($item['available']) && !empty($item['url'])): ?>
                                    <a class="btn btn-sm btn-primary" href="<?= Html::encode(Url::to($item['url'])) ?>">
                                        进入工具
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
</div>
