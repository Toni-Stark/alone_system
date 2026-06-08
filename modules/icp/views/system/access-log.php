<?php

use app\assets\IcpAsset;
use app\common\models\applog\AppAccessLog;
use app\common\services\menu\AppMenuService;
use yii\data\ActiveDataProvider;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\LinkPager;

/** @var yii\web\View $this */
/** @var ActiveDataProvider $dataProvider */
/** @var yii\data\Pagination $pagination */
/** @var array $filters */
/** @var array $merchantContext */
/** @var array $pageSizeOptions */

IcpAsset::register($this);

$this->title = '员工访问日志';
$this->params['breadcrumbs'][] = '系统管理';
$this->params['breadcrumbs'][] = $this->title;

$indexUrl = Url::to(['/icp/system/access-log']);
$models = $dataProvider->getModels();
$totalCount = $dataProvider->getTotalCount();
$pageSize = $pagination->getPageSize();
$currentPageCount = count($models);
$labels = (new AppAccessLog())->attributeLabels();
$applicationLabels = [];
foreach (AppMenuService::applications() as $appId => $config) {
    if (!is_array($config)) {
        continue;
    }

    $id = (int)($config['app_id'] ?? $appId);
    if ($id <= 0) {
        continue;
    }

    $label = trim((string)($config['label'] ?? ''));
    if ($label === '') {
        $brand = $config['brand'] ?? '';
        $label = is_scalar($brand) ? trim((string)$brand) : '';
    }
    if ($label === '') {
        $label = trim((string)($config['module'] ?? ''));
    }

    $applicationLabels[$id] = $label !== '' ? $label : (string)$id;
}
$applicationOptions = ['' => '全部应用'];
foreach ($applicationLabels as $appId => $label) {
    $applicationOptions[(string)$appId] = $label !== '' ? $label : (string)$appId;
}

$filterValue = static function (array $filters, string $key): string {
    $value = $filters[$key] ?? '';

    return is_scalar($value) ? (string)$value : '';
};

$displayText = static function ($value, string $fallback = '-'): string {
    if ($value === null) {
        return $fallback;
    }

    $text = trim((string)$value);

    return $text === '' ? $fallback : $text;
};

$displayApplication = static function ($appId) use ($applicationLabels, $displayText): string {
    $id = (int)$appId;
    if (isset($applicationLabels[$id]) && $applicationLabels[$id] !== '') {
        return $applicationLabels[$id];
    }

    return $id > 0 ? (string)$id : $displayText('');
};

$renderLongText = static function ($value, int $summaryLength = 80) use ($displayText): string {
    $text = $displayText($value, '');
    if ($text === '') {
        return Html::encode('-');
    }

    $summary = mb_strlen($text, 'UTF-8') > $summaryLength
        ? mb_substr($text, 0, $summaryLength, 'UTF-8') . '...'
        : $text;

    return Html::tag(
        'details',
        Html::tag('summary', Html::encode($summary), ['class' => 'text-break icp-access-log-details-summary'])
        . Html::tag('div', nl2br(Html::encode($text)), ['class' => 'small text-muted mt-2 text-break icp-access-log-details-body']),
        ['class' => 'icp-access-log-details']
    );
};

$pageSizeItems = [];
foreach ($pageSizeOptions as $value => $label) {
    $pageSizeItems[(string)$value] = (string)$label . ' 条';
}
?>
<div class="icp-access-log-page">
    <div class="card icp-access-log-filter-card">
        <div class="card-header d-flex align-items-center justify-content-between icp-access-log-card-header">
            <h3 class="card-title mb-0 icp-access-log-card-title"><?= Html::encode('访问日志筛选') ?></h3>
            <span class="badge badge-light icp-access-log-total">
                <?= Html::encode('共 ' . $totalCount . ' 条') ?>
            </span>
        </div>
        <div class="card-body">
            <?= Html::beginForm($indexUrl, 'get', ['class' => 'icp-access-log-filter-form']) ?>
                <div class="row icp-log-filter-grid">
                    <div class="col-md-3 col-sm-6">
                        <div class="form-group">
                            <label for="access-log-date-begin"><?= Html::encode('开始日期') ?></label>
                            <?= Html::input('date', 'date_begin', $filterValue($filters, 'date_begin'), [
                                'id' => 'access-log-date-begin',
                                'class' => 'form-control',
                            ]) ?>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="form-group">
                            <label for="access-log-date-end"><?= Html::encode('结束日期') ?></label>
                            <?= Html::input('date', 'date_end', $filterValue($filters, 'date_end'), [
                                'id' => 'access-log-date-end',
                                'class' => 'form-control',
                            ]) ?>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="form-group">
                            <label for="access-log-app-id"><?= Html::encode('应用') ?></label>
                            <?= Html::dropDownList('app_id', $filterValue($filters, 'app_id'), $applicationOptions, [
                                'id' => 'access-log-app-id',
                                'class' => 'form-control',
                            ]) ?>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="form-group">
                            <label for="access-log-staff-name"><?= Html::encode($labels['staff_name']) ?></label>
                            <?= Html::textInput('staff_name', $filterValue($filters, 'staff_name'), [
                                'id' => 'access-log-staff-name',
                                'class' => 'form-control',
                                'placeholder' => '员工展示名',
                            ]) ?>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="form-group">
                            <label for="access-log-target-url"><?= Html::encode($labels['target_url']) ?></label>
                            <?= Html::textInput('target_url', $filterValue($filters, 'target_url'), [
                                'id' => 'access-log-target-url',
                                'class' => 'form-control',
                                'placeholder' => '目标 URL',
                            ]) ?>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="form-group">
                            <label for="access-log-ip"><?= Html::encode($labels['ip']) ?></label>
                            <?= Html::textInput('ip', $filterValue($filters, 'ip'), [
                                'id' => 'access-log-ip',
                                'class' => 'form-control',
                                'placeholder' => '客户端 IP',
                            ]) ?>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="form-group">
                            <label for="access-log-page-size"><?= Html::encode('每页条数') ?></label>
                            <?= Html::dropDownList('page_size', (string)$pageSize, $pageSizeItems, [
                                'id' => 'access-log-page-size',
                                'class' => 'form-control',
                            ]) ?>
                        </div>
                    </div>
                </div>
                <div class="form-group mb-0">
                    <?= Html::submitButton('筛选', ['class' => 'btn btn-primary icp-log-action-btn']) ?>
                    <?= Html::a('重置', $indexUrl, ['class' => 'btn btn-outline-secondary icp-log-action-btn']) ?>
                </div>
            <?= Html::endForm() ?>
        </div>
    </div>

    <div class="card icp-access-log-list-card">
        <div class="card-header d-flex align-items-center justify-content-between icp-access-log-card-header">
            <h3 class="card-title mb-0 icp-access-log-card-title"><?= Html::encode('访问日志列表') ?></h3>
            <span class="text-muted small">
                <?= Html::encode('本页 ' . $currentPageCount . ' 条') ?>
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-bordered mb-0 icp-access-log-table">
                    <thead>
                    <tr>
                        <th scope="col"><?= Html::encode('ID') ?></th>
                        <th scope="col"><?= Html::encode('应用') ?></th>
                        <th scope="col"><?= Html::encode('员工') ?></th>
                        <th scope="col"><?= Html::encode('目标/来源 URL') ?></th>
                        <th scope="col"><?= Html::encode('IP') ?></th>
                        <th scope="col"><?= Html::encode('IP 归属地') ?></th>
                        <th scope="col"><?= Html::encode('请求参数') ?></th>
                        <th scope="col"><?= Html::encode('User-Agent') ?></th>
                        <th scope="col"><?= Html::encode('备注') ?></th>
                        <th scope="col"><?= Html::encode('创建时间') ?></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($models === []): ?>
                        <tr>
                            <td colspan="10" class="text-center text-muted icp-log-empty">
                                <?= Html::encode('暂无符合条件的访问日志。') ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($models as $model): ?>
                        <?php if (!$model instanceof AppAccessLog) {
                            continue;
                        } ?>
                        <tr>
                            <td class="icp-log-id-cell"><?= Html::encode((string)(int)$model->id) ?></td>
                            <td class="icp-log-meta-cell"><?= Html::encode($displayApplication($model->app_id)) ?></td>
                            <td class="icp-log-meta-cell">
                                <div class="text-break"><?= Html::encode($displayText($model->staff_name)) ?></div>
                            </td>
                            <td class="icp-log-url-cell">
                                <div class="text-break icp-log-url-line">
                                    <span class="badge badge-primary icp-log-url-badge"><?= Html::encode('目标') ?></span>
                                    <span class="icp-log-url-value"><?= Html::encode($displayText($model->target_url)) ?></span>
                                </div>
                                <div class="small text-muted text-break mt-1 icp-log-url-line">
                                    <span class="badge badge-light icp-log-url-badge"><?= Html::encode('来源') ?></span>
                                    <span class="icp-log-url-value"><?= Html::encode($displayText($model->referer_url)) ?></span>
                                </div>
                            </td>
                            <td class="text-break icp-log-meta-cell"><?= Html::encode($displayText($model->ip)) ?></td>
                            <td class="text-break icp-log-meta-cell"><?= Html::encode($displayText($model->ip_desc)) ?></td>
                            <td class="icp-log-long-cell"><?= $renderLongText($model->query_params) ?></td>
                            <td class="icp-log-long-cell"><?= $renderLongText($model->ua) ?></td>
                            <td class="icp-log-long-cell"><?= $renderLongText($model->note) ?></td>
                            <td class="icp-log-date-cell"><?= Html::encode($displayText($model->created_time)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer d-flex flex-wrap align-items-center">
            <div class="text-muted icp-log-page-summary">
                <?= Html::encode('本页 ' . $currentPageCount . ' 条 / 共 ' . $totalCount . ' 条') ?>
            </div>
            <div class="ml-auto icp-log-pager">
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
