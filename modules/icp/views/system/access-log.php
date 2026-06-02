<?php

use app\assets\IcpAsset;
use app\common\models\applog\AppAccessLog;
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
$canSelectMerchant = !empty($merchantContext['can_select_merchant']);
$finalMerchantId = (string)($merchantContext['merchant_id'] ?? '');
$labels = (new AppAccessLog())->attributeLabels();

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
        Html::tag('summary', Html::encode($summary), ['class' => 'text-break'])
        . Html::tag('div', nl2br(Html::encode($text)), ['class' => 'small text-muted mt-2 text-break']),
        ['class' => 'icp-access-log-details']
    );
};

$pageSizeItems = [];
foreach ($pageSizeOptions as $value => $label) {
    $pageSizeItems[(string)$value] = (string)$label . ' 条';
}
?>
<div class="icp-access-log-page">
    <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h3 class="card-title mb-0"><?= Html::encode('访问日志筛选') ?></h3>
            <span class="badge badge-light">
                <?= Html::encode('共 ' . $totalCount . ' 条') ?>
            </span>
        </div>
        <div class="card-body">
            <?= Html::beginForm($indexUrl, 'get') ?>
                <div class="row">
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
                            <label for="access-log-merchant-id"><?= Html::encode($labels['merchant_id']) ?></label>
                            <?= Html::textInput('merchant_id', $canSelectMerchant ? $filterValue($filters, 'merchant_id') : $finalMerchantId, [
                                'id' => 'access-log-merchant-id',
                                'class' => 'form-control',
                                'placeholder' => '商户 ID',
                                'readonly' => !$canSelectMerchant,
                            ]) ?>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="form-group">
                            <label for="access-log-app-id"><?= Html::encode($labels['app_id']) ?></label>
                            <?= Html::textInput('app_id', $filterValue($filters, 'app_id'), [
                                'id' => 'access-log-app-id',
                                'class' => 'form-control',
                                'placeholder' => '应用 ID',
                            ]) ?>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="form-group">
                            <label for="access-log-staff-id"><?= Html::encode($labels['staff_id']) ?></label>
                            <?= Html::textInput('staff_id', $filterValue($filters, 'staff_id'), [
                                'id' => 'access-log-staff-id',
                                'class' => 'form-control',
                                'placeholder' => '员工 ID',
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
                    <?= Html::submitButton('筛选', ['class' => 'btn btn-primary']) ?>
                    <?= Html::a('重置', $indexUrl, ['class' => 'btn btn-outline-secondary']) ?>
                </div>
            <?= Html::endForm() ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h3 class="card-title mb-0"><?= Html::encode('访问日志列表') ?></h3>
            <span class="text-muted small">
                <?= Html::encode('本页 ' . $currentPageCount . ' 条') ?>
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-bordered mb-0">
                    <thead>
                    <tr>
                        <th scope="col"><?= Html::encode('ID') ?></th>
                        <th scope="col"><?= Html::encode('商户') ?></th>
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
                            <td colspan="11" class="text-center text-muted">
                                <?= Html::encode('暂无符合条件的访问日志。') ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($models as $model): ?>
                        <?php if (!$model instanceof AppAccessLog) {
                            continue;
                        } ?>
                        <tr>
                            <td><?= Html::encode((string)(int)$model->id) ?></td>
                            <td><?= Html::encode((string)(int)$model->merchant_id) ?></td>
                            <td><?= Html::encode((string)(int)$model->app_id) ?></td>
                            <td>
                                <div><?= Html::encode((string)(int)$model->staff_id) ?></div>
                                <div class="small text-muted text-break"><?= Html::encode($displayText($model->staff_name)) ?></div>
                            </td>
                            <td>
                                <div class="text-break">
                                    <span class="badge badge-primary"><?= Html::encode('目标') ?></span>
                                    <?= Html::encode($displayText($model->target_url)) ?>
                                </div>
                                <div class="small text-muted text-break mt-1">
                                    <span class="badge badge-light"><?= Html::encode('来源') ?></span>
                                    <?= Html::encode($displayText($model->referer_url)) ?>
                                </div>
                            </td>
                            <td class="text-break"><?= Html::encode($displayText($model->ip)) ?></td>
                            <td class="text-break"><?= Html::encode($displayText($model->ip_desc)) ?></td>
                            <td><?= $renderLongText($model->query_params) ?></td>
                            <td><?= $renderLongText($model->ua) ?></td>
                            <td><?= $renderLongText($model->note) ?></td>
                            <td><?= Html::encode($displayText($model->created_time)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer d-flex flex-wrap align-items-center">
            <div class="text-muted">
                <?= Html::encode('本页 ' . $currentPageCount . ' 条 / 共 ' . $totalCount . ' 条') ?>
            </div>
            <div class="ml-auto">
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
