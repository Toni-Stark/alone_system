<?php

use app\assets\IcpAsset;
use yii\helpers\Html;

/** @var yii\web\View $this */

$this->title = 'IP 查询';
$this->params['breadcrumbs'][] = '工具集合';
$this->params['breadcrumbs'][] = $this->title;
$this->registerJsFile('@web/js/icp/tools/ip-query.js', ['depends' => [IcpAsset::class]]);
?>
<div class="icp-ip-query-page" data-icp-ip-query>
    <div class="row icp-ip-query-layout">
        <div class="col-lg-5 mb-3 mb-lg-0 icp-ip-query-column">
            <div class="card icp-ip-query-card">
                <div class="card-header">
                    <h3 class="card-title">IP 段</h3>
                </div>
                <div class="card-body icp-ip-query-content">
                    <div class="form-group mb-0 icp-ip-query-field">
                        <label for="ip-query-ranges">IP 段列表</label>
                        <?= Html::textarea('ip_ranges', '', [
                            'id' => 'ip-query-ranges',
                            'class' => 'form-control icp-ip-query-textarea icp-ip-query-textarea-ranges',
                            'rows' => 16,
                            'data-role' => 'ranges',
                            'placeholder' => "192.168.1.0/24\n10.0.0.1-10.0.0.20\n172.16.0.1",
                        ]) ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-7 icp-ip-query-column">
            <div class="card icp-ip-query-card">
                <div class="card-header">
                    <h3 class="card-title">待查 IP</h3>
                </div>
                <div class="card-body icp-ip-query-content">
                    <div class="form-group icp-ip-query-field">
                        <label for="ip-query-targets">IP 列表</label>
                        <?= Html::textarea('ip_targets', '', [
                            'id' => 'ip-query-targets',
                            'class' => 'form-control icp-ip-query-textarea icp-ip-query-textarea-workspace',
                            'rows' => 10,
                            'data-role' => 'targets',
                            'placeholder' => "192.168.1.15\n10.0.0.30\n172.16.0.1",
                        ]) ?>
                    </div>

                    <div class="icp-ip-query-alert-slot">
                        <div class="alert alert-warning d-none icp-ip-query-alert" role="alert" data-role="alert"></div>
                    </div>

                    <div class="form-group icp-ip-query-actions">
                        <button class="btn btn-primary icp-ip-query-action" type="button" data-mode="in">筛选命中</button>
                        <button class="btn btn-outline-primary icp-ip-query-action" type="button" data-mode="out">筛选未命中</button>
                    </div>

                    <div class="form-group mb-0 icp-ip-query-field">
                        <label for="ip-query-result">结果输出</label>
                        <?= Html::textarea('ip_result', '', [
                            'id' => 'ip-query-result',
                            'class' => 'form-control icp-ip-query-textarea icp-ip-query-textarea-workspace',
                            'rows' => 10,
                            'data-role' => 'result',
                            'readonly' => true,
                        ]) ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
