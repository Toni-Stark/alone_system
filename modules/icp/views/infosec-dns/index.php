<?php

use app\assets\IcpAsset;
use app\common\models\infosec\InfosecDns;
use app\common\services\infosec\InfosecDnsStatus;
use yii\data\ActiveDataProvider;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\widgets\LinkPager;

/** @var yii\web\View $this */
/** @var ActiveDataProvider $dataProvider */
/** @var yii\data\Pagination $pagination */
/** @var array $filters */
/** @var array $statusMaps */
/** @var array $filterOptions */
/** @var array $merchantOptions */
/** @var array $merchantContext */

$this->title = '漏覆盖发现';
$this->params['breadcrumbs'][] = '漏覆盖发现';
$this->params['breadcrumbs'][] = $this->title;
$this->registerJsFile('@web/js/icp/infosec-dns/index.js', ['depends' => [IcpAsset::class]]);

$indexUrl = Url::to(['/icp/infosec-dns/index']);
$exportUrl = Url::to(['/icp/infosec-dns/export']);
$batchStatusUrl = Url::to(['/icp/infosec-dns/batch-status']);
$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->getCsrfToken();
$exportLimit = max(1, (int)(Yii::$app->params['infosecDns']['exportLimit'] ?? 5000));
$models = $dataProvider->getModels();
$totalCount = $dataProvider->getTotalCount();
$pageSize = $pagination->getPageSize();
$currentPageCount = count($models);
$canSelectMerchant = !empty($merchantContext['can_select_merchant']);

$filterValue = static function (array $filters, string $key): string {
    $value = $filters[$key] ?? '';
    return is_scalar($value) ? (string)$value : '';
};

$currentMerchantId = $canSelectMerchant
    ? $filterValue($filters, 'merchant_id')
    : (string)($merchantContext['merchant_id'] ?? '');

$withAllOption = static function (array $map, string $label): array {
    $options = ['' => $label];
    foreach ($map as $value => $text) {
        $options[(string)$value] = (string)$text;
    }

    return $options;
};

$normalizeOptions = static function (array $map): array {
    $options = [];
    foreach ($map as $value => $text) {
        $value = (string)$value;
        $options[$value] = (string)$text;
    }

    return $options;
};

$merchantSelectOptions = $normalizeOptions($merchantOptions ?? []);
if ($currentMerchantId !== '' && !array_key_exists($currentMerchantId, $merchantSelectOptions)) {
    $merchantSelectOptions[$currentMerchantId] = '商户 ' . $currentMerchantId;
}

$provinceCity = is_array($filterOptions['provinceCity'] ?? null) ? $filterOptions['provinceCity'] : [];
$provinceCityJson = Json::encode($provinceCity);
$selectedCity = $filterValue($filters, 'city_name');
$cityOptions = $normalizeOptions(is_array($filterOptions['city'] ?? null) ? $filterOptions['city'] : []);
if ($selectedCity !== '' && !array_key_exists($selectedCity, $cityOptions)) {
    $cityOptions[$selectedCity] = $selectedCity;
}

$badgeClass = static function (string $type, int $value): string {
    $classes = [
        'filter_status' => [
            InfosecDnsStatus::FILTER_PENDING => 'badge-warning',
            InfosecDnsStatus::FILTER_ROBOT_PENDING => 'badge-info',
            InfosecDnsStatus::FILTER_FAILED => 'badge-danger',
            InfosecDnsStatus::FILTER_HANDLED => 'badge-success',
        ],
        'status' => [
            InfosecDnsStatus::STATUS_DELETED => 'badge-dark',
            InfosecDnsStatus::STATUS_DISCARDED => 'badge-secondary',
            InfosecDnsStatus::STATUS_NORMAL => 'badge-success',
        ],
        'is_export' => [
            InfosecDnsStatus::EXPORT_NO => 'badge-secondary',
            InfosecDnsStatus::EXPORT_YES => 'badge-primary',
        ],
    ];

    return $classes[$type][$value] ?? 'badge-light';
};

$renderBadge = static function (string $type, int $value, array $map) use ($badgeClass): string {
    $label = $map[$value] ?? (string)$value;

    return Html::tag('span', Html::encode($label), [
        'class' => 'badge ' . $badgeClass($type, $value),
    ]);
};

$displayText = static function ($value, string $fallback = '-'): string {
    if ($value === null) {
        return $fallback;
    }

    $text = trim((string)$value);
    return $text === '' ? $fallback : $text;
};
?>
<div class="infosec-dns-page"
     data-infosec-dns-page
     data-batch-status-url="<?= Html::encode($batchStatusUrl) ?>"
     data-export-limit="<?= Html::encode((string)$exportLimit) ?>"
     data-province-city="<?= Html::encode($provinceCityJson) ?>"
     data-csrf-param="<?= Html::encode($csrfParam) ?>"
     data-csrf-token="<?= Html::encode($csrfToken) ?>">
    <div class="card infosec-dns-filter-card">
        <div class="card-header d-flex align-items-center justify-content-between infosec-dns-card-header">
            <h3 class="card-title mb-0 infosec-dns-card-title"><?= Html::encode('漏覆盖发现筛选') ?></h3>
            <span class="badge badge-light infosec-dns-total">
                <?= Html::encode('共 ' . $totalCount . ' 条') ?>
            </span>
        </div>
        <div class="card-body">
            <?= Html::beginForm($indexUrl, 'get', ['class' => 'infosec-dns-filter-form']) ?>
                <div class="infosec-dns-filter-grid">
                    <div class="form-group">
                        <label for="infosec-dns-date-begin"><?= Html::encode('开始日期') ?></label>
                        <?= Html::input('date', 'date_begin', $filterValue($filters, 'date_begin'), [
                            'id' => 'infosec-dns-date-begin',
                            'class' => 'form-control',
                        ]) ?>
                    </div>
                    <div class="form-group">
                        <label for="infosec-dns-date-end"><?= Html::encode('结束日期') ?></label>
                        <?= Html::input('date', 'date_end', $filterValue($filters, 'date_end'), [
                            'id' => 'infosec-dns-date-end',
                            'class' => 'form-control',
                        ]) ?>
                    </div>
                    <div class="form-group">
                        <label for="infosec-dns-keyword"><?= Html::encode('关键字') ?></label>
                        <?= Html::textInput('keyword', $filterValue($filters, 'keyword'), [
                            'id' => 'infosec-dns-keyword',
                            'class' => 'form-control',
                            'placeholder' => 'IP / 域名 / 批次 / ID',
                        ]) ?>
                    </div>
                    <div class="form-group">
                        <label for="infosec-dns-isp"><?= Html::encode('运营商') ?></label>
                        <?= Html::dropDownList('isp', $filterValue($filters, 'isp'), $withAllOption($filterOptions['isp'] ?? [], '全部运营商'), [
                            'id' => 'infosec-dns-isp',
                            'class' => 'form-control',
                        ]) ?>
                    </div>
                    <div class="form-group">
                        <label for="infosec-dns-province"><?= Html::encode('省份') ?></label>
                        <?= Html::dropDownList('province_name', $filterValue($filters, 'province_name'), $withAllOption($filterOptions['province'] ?? [], '全部省份'), [
                            'id' => 'infosec-dns-province',
                            'class' => 'form-control',
                            'data-role' => 'province-filter',
                        ]) ?>
                    </div>
                    <div class="form-group">
                        <label for="infosec-dns-city"><?= Html::encode('城市') ?></label>
                        <?= Html::dropDownList('city_name', $selectedCity, $withAllOption($cityOptions, '全部城市'), [
                            'id' => 'infosec-dns-city',
                            'class' => 'form-control',
                            'data-role' => 'city-filter',
                        ]) ?>
                    </div>
                    <div class="form-group">
                        <label for="infosec-dns-merchant"><?= Html::encode('数据来源/商户') ?></label>
                        <?php if ($canSelectMerchant): ?>
                            <?= Html::dropDownList('merchant_id', $currentMerchantId, $withAllOption($merchantSelectOptions, '全部商户'), [
                                'id' => 'infosec-dns-merchant',
                                'class' => 'form-control',
                            ]) ?>
                        <?php else: ?>
                            <?= Html::hiddenInput('merchant_id', $currentMerchantId) ?>
                            <?= Html::dropDownList('merchant_id_display', $currentMerchantId, $merchantSelectOptions, [
                                'id' => 'infosec-dns-merchant',
                                'class' => 'form-control',
                                'disabled' => true,
                            ]) ?>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="infosec-dns-batch"><?= Html::encode('批次号') ?></label>
                        <?= Html::dropDownList('batch_no', $filterValue($filters, 'batch_no'), $withAllOption($filterOptions['batch'] ?? [], '全部批次号'), [
                            'id' => 'infosec-dns-batch',
                            'class' => 'form-control',
                        ]) ?>
                    </div>
                    <div class="form-group">
                        <label for="infosec-dns-status"><?= Html::encode('业务状态') ?></label>
                        <?= Html::dropDownList('status', $filterValue($filters, 'status'), $withAllOption($filterOptions['status'] ?? $statusMaps['statusMap'] ?? [], '全部业务状态'), [
                            'id' => 'infosec-dns-status',
                            'class' => 'form-control',
                        ]) ?>
                    </div>
                    <div class="form-group">
                        <label for="infosec-dns-filter-status"><?= Html::encode('处理状态') ?></label>
                        <?= Html::dropDownList('filter_status', $filterValue($filters, 'filter_status'), $withAllOption($filterOptions['filterStatus'] ?? $statusMaps['filterStatusMap'] ?? [], '全部处理状态'), [
                            'id' => 'infosec-dns-filter-status',
                            'class' => 'form-control',
                        ]) ?>
                    </div>
                    <div class="form-group">
                        <label for="infosec-dns-export-status"><?= Html::encode('导出状态') ?></label>
                        <?= Html::dropDownList('is_export', $filterValue($filters, 'is_export'), $withAllOption($filterOptions['exportStatus'] ?? $statusMaps['exportStatusMap'] ?? [], '全部导出状态'), [
                            'id' => 'infosec-dns-export-status',
                            'class' => 'form-control',
                        ]) ?>
                    </div>
                    <div class="form-group">
                        <label for="infosec-dns-page-size"><?= Html::encode('每页条数') ?></label>
                        <?= Html::dropDownList('page_size', (string)$pageSize, [
                            '20' => '20 条',
                            '50' => '50 条',
                            '100' => '100 条',
                        ], [
                            'id' => 'infosec-dns-page-size',
                            'class' => 'form-control',
                        ]) ?>
                    </div>
                </div>
                <div class="infosec-dns-filter-actions">
                    <?= Html::submitButton('筛选', ['class' => 'btn btn-primary']) ?>
                    <?= Html::a('重置', $indexUrl, ['class' => 'btn btn-outline-secondary']) ?>
                    <button class="btn btn-outline-success"
                            type="submit"
                            formaction="<?= Html::encode($exportUrl) ?>"
                            formmethod="post"
                            data-role="export-submit">
                        <?= Html::encode('导出当前筛选') ?>
                    </button>
                </div>
            <?= Html::endForm() ?>
        </div>
    </div>

    <div class="card infosec-dns-list-card">
        <div class="card-header d-flex flex-wrap align-items-center infosec-dns-card-header infosec-dns-list-header">
            <h3 class="card-title mb-0 infosec-dns-card-title"><?= Html::encode('漏覆盖发现数据') ?></h3>
            <div class="infosec-dns-batch-actions ml-auto">
                <div class="input-group input-group-sm infosec-dns-batch-control">
                    <?= Html::dropDownList('batch_filter_status', '', [
                        '' => '批量处理状态',
                        (string)InfosecDnsStatus::FILTER_HANDLED => $statusMaps['filterStatusMap'][InfosecDnsStatus::FILTER_HANDLED] ?? '已处理',
                        (string)InfosecDnsStatus::FILTER_FAILED => $statusMaps['filterStatusMap'][InfosecDnsStatus::FILTER_FAILED] ?? '处理失败',
                    ], [
                        'class' => 'form-control',
                        'data-role' => 'batch-status',
                    ]) ?>
                    <div class="input-group-append">
                        <button class="btn btn-outline-primary" type="button" data-role="batch-submit">
                            <?= Html::encode('应用') ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="infosec-dns-alert d-none" role="alert" data-role="notice"></div>
            <div class="table-responsive infosec-dns-table-wrap">
                <table class="table table-hover table-bordered mb-0 infosec-dns-table">
                    <thead>
                    <tr>
                        <th scope="col" class="infosec-dns-check-cell">
                            <label class="infosec-dns-check-label">
                                <?= Html::checkbox('select_all', false, [
                                    'value' => '1',
                                    'data-role' => 'select-all',
                                    'aria-label' => '全选当前页',
                                ]) ?>
                                <span class="sr-only"><?= Html::encode('全选当前页') ?></span>
                            </label>
                        </th>
                        <th scope="col"><?= Html::encode('ID') ?></th>
                        <th scope="col"><?= Html::encode('核查日期') ?></th>
                        <th scope="col"><?= Html::encode('运营商') ?></th>
                        <th scope="col"><?= Html::encode('省市') ?></th>
                        <th scope="col"><?= Html::encode('IP') ?></th>
                        <th scope="col"><?= Html::encode('域名') ?></th>
                        <th scope="col"><?= Html::encode('存活端口') ?></th>
                        <th scope="col"><?= Html::encode('批次号') ?></th>
                        <th scope="col"><?= Html::encode('处理状态') ?></th>
                        <th scope="col"><?= Html::encode('业务状态') ?></th>
                        <th scope="col"><?= Html::encode('导出') ?></th>
                        <th scope="col"><?= Html::encode('更新时间') ?></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($models === []): ?>
                        <tr>
                            <td colspan="13">
                                <div class="infosec-dns-empty text-muted">
                                    <?= Html::encode('暂无符合条件的漏覆盖数据。') ?>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($models as $model): ?>
                        <?php if (!$model instanceof InfosecDns) {
                            continue;
                        } ?>
                        <tr>
                            <td class="infosec-dns-check-cell">
                                <?= Html::checkbox('ids[]', false, [
                                    'value' => (string)$model->id,
                                    'data-role' => 'row-check',
                                    'aria-label' => '选择 ID ' . (int)$model->id,
                                ]) ?>
                            </td>
                            <td class="infosec-dns-id-cell"><?= Html::encode((string)(int)$model->id) ?></td>
                            <td class="infosec-dns-date-cell"><?= Html::encode($displayText($model->check_date)) ?></td>
                            <td class="infosec-dns-text-cell"><?= Html::encode($displayText($model->isp)) ?></td>
                            <td class="infosec-dns-location-cell">
                                <?= Html::encode(trim($displayText($model->province_name, '') . ' ' . $displayText($model->city_name, '')) ?: '-') ?>
                            </td>
                            <td class="infosec-dns-text-cell"><?= Html::encode($displayText($model->ip)) ?></td>
                            <td class="infosec-dns-domain-cell"><?= Html::encode($displayText($model->domain_list)) ?></td>
                            <td class="infosec-dns-port-cell">
                                <span class="badge badge-light"><?= Html::encode((string)(int)$model->port_active_num) ?></span>
                                <span><?= Html::encode($displayText($model->port_active_list)) ?></span>
                            </td>
                            <td class="infosec-dns-batch-cell"><?= Html::encode($displayText($model->batch_no)) ?></td>
                            <td><?= $renderBadge('filter_status', (int)$model->filter_status, $statusMaps['filterStatusMap'] ?? []) ?></td>
                            <td><?= $renderBadge('status', (int)$model->status, $statusMaps['statusMap'] ?? []) ?></td>
                            <td><?= $renderBadge('is_export', (int)$model->is_export, $statusMaps['exportStatusMap'] ?? []) ?></td>
                            <td class="infosec-dns-date-cell"><?= Html::encode($displayText($model->updated_time)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer d-flex flex-wrap align-items-center">
            <div class="text-muted infosec-dns-page-summary">
                <?= Html::encode('本页 ' . $currentPageCount . ' 条 / 共 ' . $totalCount . ' 条') ?>
            </div>
            <div class="ml-auto infosec-dns-pager">
                <?= LinkPager::widget([
                    'pagination' => $pagination,
                    'options' => ['class' => 'pagination pagination-sm mb-0'],
                    'linkContainerOptions' => ['class' => 'page-item'],
                    'linkOptions' => ['class' => 'page-link'],
                    'disabledListItemSubTagOptions' => ['tag' => 'span', 'class' => 'page-link'],
                ]) ?>
            </div>
        </div>
    </div>
</div>
