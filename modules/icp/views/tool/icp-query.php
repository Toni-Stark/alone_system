<?php

use app\assets\IcpAsset;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */

$this->title = '备案查询';
$this->params['breadcrumbs'][] = '工具集合';
$this->params['breadcrumbs'][] = $this->title;
$this->registerJsFile('@web/js/icp/tools/icp-query.js', ['depends' => [IcpAsset::class]]);

$searchUrl = Url::to(['/icp/tool/icp-query-search']);
$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->getCsrfToken();
?>
<div class="icp-query-page"
     data-icp-icp-query
     data-search-url="<?= Html::encode($searchUrl) ?>"
     data-csrf-param="<?= Html::encode($csrfParam) ?>"
     data-csrf-token="<?= Html::encode($csrfToken) ?>">
    <div class="row icp-query-layout">
        <div class="col-lg-5 mb-3 mb-lg-0 icp-query-column">
            <div class="card icp-query-card">
                <div class="card-header">
                    <div>
                        <div class="icp-tool-panel-kicker"><?= Html::encode('查询条件') ?></div>
                        <h3 class="card-title mb-1"><?= Html::encode('备案查询') ?></h3>
                        <p class="icp-tool-panel-note"><?= Html::encode('批量提交域名，按当前备案查询接口返回结果。') ?></p>
                    </div>
                </div>
                <div class="card-body icp-query-content">
                    <div class="form-group icp-query-field">
                        <label for="icp-query-domains"><?= Html::encode('域名列表') ?></label>
                        <textarea id="icp-query-domains"
                                  class="form-control icp-query-textarea"
                                  name="domains"
                                  rows="16"
                                  data-role="domains"
                                  placeholder="<?= Html::encode("example.com\nwww.example.cn\nx.y.gov.cn") ?>"></textarea>
                        <div class="d-flex flex-wrap justify-content-between align-items-center mt-2 icp-query-meta">
                            <span class="icp-input-helper">
                                <?= Html::encode('一行一个域名，空行不会提交。') ?>
                            </span>
                            <span class="badge badge-light icp-query-count">
                                <span data-role="line-count">0</span><?= Html::encode(' 个域名') ?>
                            </span>
                        </div>
                    </div>

                    <div class="icp-query-alert-slot">
                        <div class="alert alert-info d-none icp-query-alert" role="alert" data-role="notice"></div>
                    </div>

                    <div class="icp-query-actions">
                        <button class="btn btn-primary icp-query-submit" type="button" data-role="submit">
                            <?= Html::encode('开始查询') ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-7 icp-query-column">
            <div class="card icp-query-card">
                <div class="card-header">
                    <div>
                        <div class="icp-tool-panel-kicker"><?= Html::encode('输出状态') ?></div>
                        <h3 class="card-title mb-1"><?= Html::encode('查询结果') ?></h3>
                        <p class="icp-tool-panel-note"><?= Html::encode('展示域名、备案号和错误摘要。') ?></p>
                    </div>
                </div>
                <div class="card-body icp-query-content">
                    <div class="icp-query-result-surface">
                        <div class="icp-query-result-header">
                            <span class="icp-query-result-title"><?= Html::encode('结果区') ?></span>
                            <span class="icp-query-result-caption"><?= Html::encode('查询中、空态、失败提示和结果表格会在此区域切换。') ?></span>
                        </div>

                        <div class="icp-query-loading d-none" data-role="loading" aria-live="polite">
                            <span class="spinner-border spinner-border-sm mr-2" role="status" aria-hidden="true"></span>
                            <span><?= Html::encode('正在查询，请稍候...') ?></span>
                        </div>

                        <div class="icp-query-empty text-muted" data-role="empty">
                            <?= Html::encode('查询完成后将在这里展示域名、备案号和错误摘要。') ?>
                        </div>

                        <div class="table-responsive icp-query-table-wrap d-none" data-role="result-wrap">
                            <table class="table table-sm table-hover table-bordered mb-0 icp-query-table">
                                <thead>
                                <tr>
                                    <th scope="col"><?= Html::encode('域名') ?></th>
                                    <th scope="col"><?= Html::encode('备案号') ?></th>
                                    <th scope="col"><?= Html::encode('错误摘要') ?></th>
                                </tr>
                                </thead>
                                <tbody data-role="result-body"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
