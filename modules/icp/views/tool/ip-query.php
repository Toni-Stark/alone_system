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
                    <div>
                        <div class="icp-tool-panel-kicker">输入 1</div>
                        <h3 class="card-title mb-1">IP 段</h3>
                        <p class="icp-tool-panel-note">支持单个 IPv4 或起止范围，忽略空行和无效行。</p>
                    </div>
                </div>
                <div class="card-body icp-ip-query-content">
                    <div class="form-group mb-0 icp-ip-query-field">
                        <label for="ip-query-ranges">IP 段列表</label>
                        <textarea id="ip-query-ranges"
                                  class="form-control icp-ip-query-textarea icp-ip-query-textarea-ranges"
                                  name="ip_ranges"
                                  rows="16"
                                  data-role="ranges"
                                  placeholder="<?= Html::encode("192.168.1.0/24\n10.0.0.1-10.0.0.20\n172.16.0.1") ?>"></textarea>
                        <div class="icp-input-helper">每行一个 IP 或范围，如 10.0.0.1-10.0.0.20。</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-7 icp-ip-query-column">
            <div class="card icp-ip-query-card">
                <div class="card-header">
                    <div>
                        <div class="icp-tool-panel-kicker">输入 2 / 输出</div>
                        <h3 class="card-title mb-1">待查 IP</h3>
                        <p class="icp-tool-panel-note">按命中或未命中输出有效 IPv4，结果保留原始 IP 文本。</p>
                    </div>
                </div>
                <div class="card-body icp-ip-query-content">
                    <div class="form-group icp-ip-query-field">
                        <label for="ip-query-targets">IP 列表</label>
                        <textarea id="ip-query-targets"
                                  class="form-control icp-ip-query-textarea icp-ip-query-textarea-workspace"
                                  name="ip_targets"
                                  rows="10"
                                  data-role="targets"
                                  placeholder="<?= Html::encode("192.168.1.15\n10.0.0.30\n172.16.0.1") ?>"></textarea>
                        <div class="icp-input-helper">每行一个待匹配 IPv4。</div>
                    </div>

                    <div class="icp-ip-query-alert-slot">
                        <div class="alert alert-warning d-none icp-ip-query-alert" role="alert" data-role="alert"></div>
                    </div>

                    <div class="form-group icp-ip-query-actions">
                        <button class="btn btn-primary icp-ip-query-action" type="button" data-role="submit" data-mode="in">筛选命中</button>
                        <button class="btn btn-outline-primary icp-ip-query-action" type="button" data-role="submit" data-mode="out">筛选未命中</button>
                    </div>

                    <div class="icp-ip-query-result-panel">
                        <div class="form-group mb-0 icp-ip-query-field">
                            <label for="ip-query-result">结果输出</label>
                            <textarea id="ip-query-result"
                                      class="form-control icp-ip-query-textarea icp-ip-query-textarea-workspace"
                                      name="ip_result"
                                      rows="10"
                                      data-role="result"
                                      readonly></textarea>
                            <div class="icp-input-helper">结果为空表示没有符合条件的有效 IP。</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
