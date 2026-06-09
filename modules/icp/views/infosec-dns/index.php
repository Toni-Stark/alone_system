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
/** @var array $pluginVerifyUrls */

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
$pluginVerifyUrls = is_array($pluginVerifyUrls ?? null) ? $pluginVerifyUrls : [];

$filterValue = static function (array $filters, string $key): string {
    $value = $filters[$key] ?? '';
    return is_scalar($value) ? (string)$value : '';
};

$currentMerchantId = (string)($merchantContext['merchant_id'] ?? '');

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
$emptyBatchNoFilter = '__batch_no_empty__';
$batchFilterOptions = $normalizeOptions(is_array($filterOptions['batch'] ?? null) ? $filterOptions['batch'] : []);
$batchOptions = $withAllOption([$emptyBatchNoFilter => '无批次'] + $batchFilterOptions, '全部批次号');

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

$renderStatusPill = static function (string $type, string $labelPrefix, $value, array $map) use ($badgeClass): string {
    $rawValue = is_scalar($value) ? trim((string)$value) : '';
    $statusValue = is_numeric($rawValue) ? (int)$rawValue : $rawValue;
    $label = $map[$statusValue] ?? ($rawValue === '' ? '-' : $rawValue);
    $typeClass = str_replace('_', '-', $type);
    $stateClass = $type === 'filter_status' && $statusValue === InfosecDnsStatus::FILTER_FAILED ? ' infosec-dns-status--failed' : '';

    return Html::tag('span', Html::tag('span', Html::encode($label), ['class' => 'infosec-dns-status-value']), [
        'class' => 'badge infosec-dns-status-pill infosec-dns-status-pill--' . $typeClass . $stateClass . ' ' . (is_int($statusValue) ? $badgeClass($type, $statusValue) : 'badge-light'),
        'aria-label' => $labelPrefix . '：' . $label,
    ]);
};

$renderStatusCompact = static function (InfosecDns $model) use ($renderStatusPill, $statusMaps): string {
    return Html::tag('div', implode('', [
        $renderStatusPill('is_export', '导出状态', $model->is_export, $statusMaps['exportStatusMap'] ?? InfosecDnsStatus::exportStatusMap()),
        $renderStatusPill('status', '业务状态', $model->status, $statusMaps['statusMap'] ?? InfosecDnsStatus::statusMap()),
        $renderStatusPill('filter_status', '处理状态', $model->filter_status, $statusMaps['filterStatusMap'] ?? InfosecDnsStatus::filterStatusMap()),
    ]), [
        'class' => 'infosec-dns-status-group infosec-dns-status-compact',
    ]);
};

$displayText = static function ($value, string $fallback = '-'): string {
    if ($value === null) {
        return $fallback;
    }

    $text = trim((string)$value);
    return $text === '' ? $fallback : $text;
};

$splitDomainList = static function ($value): array {
    $text = trim((string)$value);
    if ($text === '') {
        return [];
    }

    $parts = preg_split('/[|,\x{FF0C}\s]+/u', $text) ?: [];
    $domains = [];
    $seen = [];
    foreach ($parts as $part) {
        $domain = trim((string)$part);
        if ($domain === '') {
            continue;
        }

        $key = strtolower($domain);
        if (isset($seen[$key])) {
            continue;
        }

        $seen[$key] = true;
        $domains[] = $domain;
    }

    return $domains;
};

$splitPortList = static function ($value): array {
    $text = trim((string)$value);
    if ($text === '') {
        return [];
    }

    $parts = preg_split('/[|,\x{FF0C}\s]+/u', $text) ?: [];
    $ports = [];
    foreach ($parts as $part) {
        $port = trim((string)$part);
        if ($port !== '') {
            $ports[] = $port;
        }
    }

    return $ports;
};

$renderPortList = static function ($value) use ($splitPortList, $displayText): string {
    $ports = $splitPortList($value);
    if ($ports === []) {
        return Html::tag('span', Html::encode($displayText($value)), ['class' => 'infosec-dns-port-chip infosec-dns-port-chip--empty']);
    }

    $items = [];
    foreach ($ports as $port) {
        $items[] = Html::tag('span', Html::encode($port), ['class' => 'infosec-dns-port-chip']);
    }

    return implode('', $items);
};

$safeUrl = static function (string $domain): string {
    $value = trim($domain);
    if ($value === '') {
        return '';
    }

    $scheme = parse_url($value, PHP_URL_SCHEME);
    if ($scheme !== false && $scheme !== null && $scheme !== '') {
        $scheme = strtolower($scheme);
        if (!in_array($scheme, ['http', 'https'], true)) {
            return '';
        }

        return filter_var($value, FILTER_VALIDATE_URL) ? $value : '';
    }

    if (strpos($value, '//') === 0) {
        $value = 'https:' . $value;
    } else {
        $value = 'http://' . ltrim($value, '/');
    }

    return filter_var($value, FILTER_VALIDATE_URL) ? $value : '';
};

$renderDomainLinks = static function (array $domains) use ($safeUrl): string {
    if ($domains === []) {
        return Html::tag('span', Html::encode('-'), ['class' => 'text-muted']);
    }

    $items = [];
    foreach ($domains as $domain) {
        $url = $safeUrl($domain);
        $items[] = Html::tag('div', $url === ''
            ? Html::tag('span', Html::encode($domain), ['class' => 'text-muted'])
            : Html::a(Html::encode($domain), $url, [
                'target' => '_blank',
                'rel' => 'noopener noreferrer',
                'data-role' => 'domain-url',
            ]), [
            'class' => 'infosec-dns-domain-item',
        ]);
    }

    return Html::tag('div', implode('', $items), ['class' => 'infosec-dns-domain-list']);
};

$firstSafeUrl = static function (array $domains) use ($safeUrl): string {
    foreach ($domains as $domain) {
        $url = $safeUrl($domain);
        if ($url !== '') {
            return $url;
        }
    }

    return '';
};

$merchantLabel = static function (InfosecDns $model) use ($merchantSelectOptions, $displayText): string {
    $merchantId = (string)$model->merchant_id;
    return $merchantSelectOptions[$merchantId] ?? $displayText($merchantId === '' ? null : '商户 ' . $merchantId);
};

$foundTime = static function (InfosecDns $model) use ($displayText): string {
    foreach ([$model->check_date, $model->created_time, $model->updated_time] as $value) {
        $text = $displayText($value, '');
        if ($text !== '') {
            return $text;
        }
    }

    return '-';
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
                    <div class="form-group infosec-dns-filter-field">
                        <label for="infosec-dns-date-begin"><?= Html::encode('开始日期') ?></label>
                        <?= Html::input('date', 'date_begin', $filterValue($filters, 'date_begin'), [
                            'id' => 'infosec-dns-date-begin',
                            'class' => 'form-control',
                        ]) ?>
                    </div>
                    <div class="form-group infosec-dns-filter-field">
                        <label for="infosec-dns-date-end"><?= Html::encode('结束日期') ?></label>
                        <?= Html::input('date', 'date_end', $filterValue($filters, 'date_end'), [
                            'id' => 'infosec-dns-date-end',
                            'class' => 'form-control',
                        ]) ?>
                    </div>
                    <div class="form-group infosec-dns-filter-field">
                        <label for="infosec-dns-keyword"><?= Html::encode('关键字') ?></label>
                        <?= Html::textInput('keyword', $filterValue($filters, 'keyword'), [
                            'id' => 'infosec-dns-keyword',
                            'class' => 'form-control',
                            'placeholder' => 'IP / 域名 / 批次 / ID',
                        ]) ?>
                    </div>
                    <div class="form-group infosec-dns-filter-field">
                        <label for="infosec-dns-isp"><?= Html::encode('运营商') ?></label>
                        <?= Html::dropDownList('isp', $filterValue($filters, 'isp'), $withAllOption($filterOptions['isp'] ?? [], '全部运营商'), [
                            'id' => 'infosec-dns-isp',
                            'class' => 'form-control',
                        ]) ?>
                    </div>
                    <div class="form-group infosec-dns-filter-field">
                        <label for="infosec-dns-province"><?= Html::encode('省份') ?></label>
                        <?= Html::dropDownList('province_name', $filterValue($filters, 'province_name'), $withAllOption($filterOptions['province'] ?? [], '全部省份'), [
                            'id' => 'infosec-dns-province',
                            'class' => 'form-control',
                            'data-role' => 'province-filter',
                        ]) ?>
                    </div>
                    <div class="form-group infosec-dns-filter-field">
                        <label for="infosec-dns-city"><?= Html::encode('城市') ?></label>
                        <?= Html::dropDownList('city_name', $selectedCity, $withAllOption($cityOptions, '全部城市'), [
                            'id' => 'infosec-dns-city',
                            'class' => 'form-control',
                            'data-role' => 'city-filter',
                        ]) ?>
                    </div>
                    <div class="form-group infosec-dns-filter-field">
                        <label for="infosec-dns-merchant"><?= Html::encode('数据来源/商户') ?></label>
                        <?php if ($canSelectMerchant): ?>
                            <?= Html::dropDownList('merchant_id', $currentMerchantId, $merchantSelectOptions, [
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
                    <div class="form-group infosec-dns-filter-field">
                        <label for="infosec-dns-batch"><?= Html::encode('批次号') ?></label>
                        <?= Html::dropDownList('batch_no', $filterValue($filters, 'batch_no'), $batchOptions, [
                            'id' => 'infosec-dns-batch',
                            'class' => 'form-control',
                        ]) ?>
                    </div>
                    <div class="form-group infosec-dns-filter-field">
                        <label for="infosec-dns-status"><?= Html::encode('业务状态') ?></label>
                        <?= Html::dropDownList('status', $filterValue($filters, 'status'), $withAllOption($filterOptions['status'] ?? $statusMaps['statusMap'] ?? [], '全部业务状态'), [
                            'id' => 'infosec-dns-status',
                            'class' => 'form-control',
                        ]) ?>
                    </div>
                    <div class="form-group infosec-dns-filter-field">
                        <label for="infosec-dns-filter-status"><?= Html::encode('处理状态') ?></label>
                        <?= Html::dropDownList('filter_status', $filterValue($filters, 'filter_status'), $withAllOption($filterOptions['filterStatus'] ?? $statusMaps['filterStatusMap'] ?? [], '全部处理状态'), [
                            'id' => 'infosec-dns-filter-status',
                            'class' => 'form-control',
                        ]) ?>
                    </div>
                    <div class="form-group infosec-dns-filter-field">
                        <label for="infosec-dns-export-status"><?= Html::encode('导出状态') ?></label>
                        <?= Html::dropDownList('is_export', $filterValue($filters, 'is_export'), $withAllOption($filterOptions['exportStatus'] ?? $statusMaps['exportStatusMap'] ?? [], '全部导出状态'), [
                            'id' => 'infosec-dns-export-status',
                            'class' => 'form-control',
                        ]) ?>
                    </div>
                    <div class="form-group infosec-dns-filter-field">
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
            <div class="infosec-dns-batch-actions" role="group" aria-label="<?= Html::encode('批量操作') ?>">
                <div class="input-group input-group-sm flex-nowrap infosec-dns-batch-control">
                    <div class="input-group-prepend">
                        <button class="btn btn-outline-secondary" type="button" data-role="batch-open">
                            <?= Html::encode('批量打开') ?>
                        </button>
                    </div>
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
                    <colgroup>
                        <col class="infosec-dns-col-check">
                        <col class="infosec-dns-col-id">
                        <col class="infosec-dns-col-source">
                        <col class="infosec-dns-col-network">
                        <col class="infosec-dns-col-domain">
                        <col class="infosec-dns-col-status">
                        <col class="infosec-dns-col-date">
                        <col class="infosec-dns-col-action">
                    </colgroup>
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
                        <th scope="col" class="infosec-dns-id-cell"><?= Html::encode('序号') ?></th>
                        <th scope="col" class="infosec-dns-meta-cell"><?= Html::encode('运营商/数据来源/批次') ?></th>
                        <th scope="col" class="infosec-dns-meta-cell infosec-dns-network-cell"><?= Html::encode('IP/端口/地域') ?></th>
                        <th scope="col" class="infosec-dns-domain-cell"><?= Html::encode('网址') ?></th>
                        <th scope="col" class="infosec-dns-status-stack"><?= Html::encode('导出状态/业务状态/处理状态') ?></th>
                        <th scope="col" class="infosec-dns-date-cell"><?= Html::encode('发现时间') ?></th>
                        <th scope="col" class="infosec-dns-action-cell"><?= Html::encode('操作') ?></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($models === []): ?>
                        <tr>
                            <td colspan="8">
                                <div class="infosec-dns-empty text-muted">
                                    <?= Html::encode('暂无符合条件的漏覆盖数据。') ?>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($models as $rowIndex => $model): ?>
                        <?php if (!$model instanceof InfosecDns) {
                            continue;
                        }
                        $domains = $splitDomainList($model->domain_list);
                        $firstUrl = $firstSafeUrl($domains);
                        $location = trim($displayText($model->province_name, '') . ' ' . $displayText($model->city_name, '')) ?: '-';
                        $pluginVerifyUrl = $model->canPluginJudge() ? (string)($pluginVerifyUrls[(int)$model->id] ?? '') : '';
                        ?>
                        <tr data-first-url="<?= Html::encode($firstUrl) ?>">
                            <td class="infosec-dns-check-cell">
                                <?= Html::checkbox('ids[]', false, [
                                    'value' => (string)$model->id,
                                    'data-role' => 'row-check',
                                    'data-first-url' => $firstUrl,
                                    'aria-label' => '选择 ID ' . (int)$model->id,
                                ]) ?>
                            </td>
                            <td class="infosec-dns-id-cell">
                                <div class="infosec-dns-cell-main"><?= Html::encode((string)($pagination->getOffset() + (int)$rowIndex + 1)) ?></div>
                                <div class="infosec-dns-cell-sub"><?= Html::encode('ID ' . (int)$model->id) ?></div>
                            </td>
                            <td class="infosec-dns-meta-cell infosec-dns-source-cell">
                                <div class="infosec-dns-cell-main infosec-dns-isp-text"><?= Html::encode($displayText($model->isp)) ?></div>
                                <div class="infosec-dns-cell-sub infosec-dns-merchant-text"><?= Html::encode($merchantLabel($model)) ?></div>
                                <div class="infosec-dns-cell-sub infosec-dns-batch-cell"><?= Html::encode('批次 ' . $displayText($model->batch_no)) ?></div>
                            </td>
                            <td class="infosec-dns-meta-cell infosec-dns-network-cell">
                                <div class="infosec-dns-network-card">
                                    <div class="infosec-dns-cell-main infosec-dns-ip-text"><?= Html::encode($displayText($model->ip)) ?></div>
                                    <div class="infosec-dns-port-cell">
                                        <span class="infosec-dns-port-count"><?= Html::encode('端口 ' . (int)$model->port_active_num) ?></span>
                                        <span class="infosec-dns-port-list"><?= $renderPortList($model->port_active_list) ?></span>
                                    </div>
                                    <div class="infosec-dns-cell-sub infosec-dns-location-cell">
                                        <span class="infosec-dns-location-label"><?= Html::encode('地域') ?></span>
                                        <span><?= Html::encode($location) ?></span>
                                    </div>
                                </div>
                            </td>
                            <td class="infosec-dns-domain-cell">
                                <?= $renderDomainLinks($domains) ?>
                            </td>
                            <td class="infosec-dns-status-stack">
                                <?= $renderStatusCompact($model) ?>
                            </td>
                            <td class="infosec-dns-date-cell">
                                <div class="infosec-dns-cell-main infosec-dns-date-main"><?= Html::encode($foundTime($model)) ?></div>
                            </td>
                            <td class="infosec-dns-action-cell">
                                <?php if ($pluginVerifyUrl !== ''): ?>
                                    <?= Html::button(Html::encode('插件研判'), [
                                        'type' => 'button',
                                        'class' => 'btn btn-sm btn-outline-info infosec-dns-plugin-button',
                                        'data-role' => 'plugin-verify',
                                        'data-plugin-verify-url' => $pluginVerifyUrl,
                                        'aria-label' => '插件研判 ID ' . (int)$model->id,
                                    ]) ?>
                                <?php else: ?>
                                    <span class="infosec-dns-cell-sub"><?= Html::encode('-') ?></span>
                                <?php endif; ?>
                            </td>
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
