<?php

use app\assets\IcpAsset;
use yii\helpers\Html;

/** @var yii\web\View $this */

$this->title = 'IP 查询';
$this->params['breadcrumbs'][] = '工具集合';
$this->params['breadcrumbs'][] = $this->title;
$this->registerJsFile('@web/js/icp/tools/ip-query.js', ['depends' => [IcpAsset::class]]);
?>
<div data-icp-ip-query>
    <div class="row">
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">IP 段</h3>
                </div>
                <div class="card-body">
                    <div class="form-group mb-0">
                        <label for="ip-query-ranges">IP 段列表</label>
                        <?= Html::textarea('ip_ranges', '', [
                            'id' => 'ip-query-ranges',
                            'class' => 'form-control',
                            'rows' => 16,
                            'data-role' => 'ranges',
                            'placeholder' => "192.168.1.0/24\n10.0.0.1-10.0.0.20\n172.16.0.1",
                        ]) ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">待查 IP</h3>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label for="ip-query-targets">IP 列表</label>
                        <?= Html::textarea('ip_targets', '', [
                            'id' => 'ip-query-targets',
                            'class' => 'form-control',
                            'rows' => 10,
                            'data-role' => 'targets',
                            'placeholder' => "192.168.1.15\n10.0.0.30\n172.16.0.1",
                        ]) ?>
                    </div>

                    <div class="form-group">
                        <button class="btn btn-primary mr-2" type="button" data-mode="in">筛选命中</button>
                        <button class="btn btn-outline-primary" type="button" data-mode="out">筛选未命中</button>
                    </div>

                    <div class="form-group mb-0">
                        <label for="ip-query-result">结果输出</label>
                        <?= Html::textarea('ip_result', '', [
                            'id' => 'ip-query-result',
                            'class' => 'form-control',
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
