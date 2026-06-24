<?php

use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\widgets\LinkPager;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array $categories */

$this->title = '产品管理';

$categoryValue = static function ($category, string $key, $default = null) {
    if (is_array($category)) {
        return $category[$key] ?? $default;
    }

    return $category->{$key} ?? $default;
};

$categoryMap = [];
foreach (($categories ?? []) as $category) {
    $id = (int)$categoryValue($category, 'id', 0);
    if ($id <= 0) {
        continue;
    }

    $categoryMap[$id] = [
        'id'        => $id,
        'parent_id' => (int)$categoryValue($category, 'parent_id', 0),
        'name'      => (string)$categoryValue($category, 'name', ''),
        'level'     => (int)$categoryValue($category, 'level', 1),
    ];
}

$categoryFullPath = static function (int $categoryId) use (&$categoryFullPath, $categoryMap): string {
    if ($categoryId <= 0 || !isset($categoryMap[$categoryId])) {
        return '-';
    }

    $current = $categoryMap[$categoryId];
    $parent  = (int)$current['parent_id'];
    if ($parent <= 0 || !isset($categoryMap[$parent])) {
        return $current['name'];
    }

    return $categoryFullPath($parent) . ' / ' . $current['name'];
};

$categoryOptions = ['' => '全部分类'];
foreach ($categoryMap as $id => $category) {
    $categoryOptions[$id] = $categoryFullPath((int)$id);
}

$filterCategory = (string)Yii::$app->request->get('category_id', '');
$filterStatus   = (string)Yii::$app->request->get('status', '');
$filterKeyword  = (string)Yii::$app->request->get('keyword', '');

$statusOptions = ['' => '全部状态', '1' => '上架', '0' => '下架'];
$statusBadge   = [
    1 => ['text' => '上架', 'class' => 'badge-success'],
    0 => ['text' => '下架', 'class' => 'badge-secondary'],
];

$models  = $dataProvider->getModels();
$success = Yii::$app->session->getFlash('success');
$error   = Yii::$app->session->getFlash('error');
?>
<?php if ($success): ?>
    <div class="alert alert-success"><?= Html::encode($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= Html::encode($error) ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="card-title mb-0">产品列表</h3>
                <?= Html::a('新增产品', ['create'], ['class' => 'btn btn-primary btn-sm']) ?>
            </div>
            <div class="card-body">
                <?= Html::beginForm(['index'], 'get', ['class' => 'admin-filter-toolbar']) ?>
                    <div class="form-group">
                        <label class="sr-only" for="product-filter-category">分类</label>
                        <?= Html::dropDownList('category_id', $filterCategory, $categoryOptions, [
                            'class' => 'form-control',
                            'id'    => 'product-filter-category',
                        ]) ?>
                    </div>
                    <div class="form-group">
                        <label class="sr-only" for="product-filter-status">状态</label>
                        <?= Html::dropDownList('status', $filterStatus, $statusOptions, [
                            'class' => 'form-control',
                            'id'    => 'product-filter-status',
                        ]) ?>
                    </div>
                    <div class="form-group">
                        <label class="sr-only" for="product-filter-keyword">关键词</label>
                        <?= Html::textInput('keyword', $filterKeyword, [
                            'class'       => 'form-control',
                            'id'          => 'product-filter-keyword',
                            'placeholder' => '产品名称关键词',
                        ]) ?>
                    </div>
                    <div class="form-group">
                        <?= Html::submitButton('<i class="fas fa-search mr-1"></i>筛选', ['class' => 'btn btn-secondary']) ?>
                        <?= Html::a('<i class="fas fa-undo mr-1"></i>重置', ['index'], ['class' => 'btn btn-link']) ?>
                    </div>
                <?= Html::endForm() ?>

                <div class="d-flex align-items-center mb-3 product-batch-toolbar">
                    <div class="btn-group btn-group-sm mr-2" role="group" aria-label="checkbox 全选反选">
                        <?= Html::button('全选', ['class' => 'btn btn-outline-secondary', 'id' => 'product-check-all-button', 'type' => 'button']) ?>
                        <?= Html::button('反选', ['class' => 'btn btn-outline-secondary', 'id' => 'product-check-invert-button', 'type' => 'button']) ?>
                    </div>
                    <?= Html::dropDownList('batch_action', '', [
                        ''          => '批量操作',
                        'on_shelf'  => '上架',
                        'off_shelf' => '下架',
                        'delete'    => '删除',
                    ], [
                        'class' => 'form-control form-control-sm mr-2',
                        'id'    => 'product-batch-action',
                        'style' => 'max-width: 150px;',
                    ]) ?>
                    <?= Html::button('应用', ['class' => 'btn btn-outline-primary btn-sm', 'id' => 'product-batch-submit', 'type' => 'button']) ?>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-sm mb-0">
                        <thead>
                        <tr>
                            <th style="width:42px;" class="text-center">
                                <input type="checkbox" id="product-check-all" aria-label="全选产品">
                            </th>
                            <th style="width:90px;">封面</th>
                            <th>名称</th>
                            <th>所属分类全路径</th>
                            <th style="width:80px;">置顶</th>
                            <th style="width:80px;">状态</th>
                            <th style="width:80px;">排序</th>
                            <th style="width:150px;">创建时间</th>
                            <th style="width:140px;">操作</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($models)): ?>
                            <tr>
                                <td colspan="9" class="text-center text-muted py-3">暂无产品。</td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($models as $product): ?>
                            <?php
                            $status = (int)$product->status;
                            $badge  = $statusBadge[$status] ?? ['text' => '未知', 'class' => 'badge-secondary'];
                            ?>
                            <tr>
                                <td class="text-center align-middle">
                                    <input type="checkbox" class="product-row-checkbox" value="<?= Html::encode((string)$product->id) ?>" aria-label="选择产品">
                                </td>
                                <td>
                                    <?php if (!empty($product->cover_image)): ?>
                                        <?= Html::img((string)$product->cover_image, [
                                            'alt'   => Html::encode((string)$product->name),
                                            'class' => 'img-thumbnail',
                                            'style' => 'width:70px;height:52px;object-fit:cover;',
                                        ]) ?>
                                    <?php else: ?>
                                        <span class="text-muted">无封面</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= Html::encode((string)$product->name) ?></td>
                                <td><?= Html::encode($categoryFullPath((int)$product->category_id)) ?></td>
                                <td>
                                    <?php if ((int)$product->is_top === 1): ?>
                                        <span class="badge badge-primary">置顶</span>
                                    <?php else: ?>
                                        <span class="badge badge-light">普通</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= Html::encode($badge['class']) ?>">
                                        <?= Html::encode($badge['text']) ?>
                                    </span>
                                </td>
                                <td><?= Html::encode((string)$product->sort) ?></td>
                                <td><?= Html::encode(date('Y-m-d H:i', (int)$product->created_at)) ?></td>
                                <td>
                                    <?= Html::a('编辑', ['update', 'id' => $product->id], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
                                    <?= Html::beginForm(['delete'], 'post', [
                                        'class'    => 'd-inline',
                                        'onsubmit' => "return confirm('确认删除该产品？删除后不可恢复。');",
                                    ]) ?>
                                        <?= Html::hiddenInput('id', (string)$product->id) ?>
                                        <?= Html::submitButton('删除', ['class' => 'btn btn-outline-danger btn-sm']) ?>
                                    <?= Html::endForm() ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    <?= LinkPager::widget(['pagination' => $dataProvider->pagination]) ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$batchUrl = Url::to(['batch']);
$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->csrfToken;
$batchConfig = Json::htmlEncode([
    'url'       => $batchUrl,
    'csrfParam' => $csrfParam,
    'csrfToken' => $csrfToken,
]);

$this->registerJs(<<<JS
var productBatchConfig = {$batchConfig};
var masterCheckbox = document.getElementById('product-check-all');
var rowCheckboxes = function () {
    return Array.prototype.slice.call(document.querySelectorAll('.product-row-checkbox'));
};

function setAllProductCheckboxes(checked) {
    rowCheckboxes().forEach(function (checkbox) {
        checkbox.checked = checked;
    });
    if (masterCheckbox) {
        masterCheckbox.checked = checked;
    }
}

function refreshMasterCheckbox() {
    var boxes = rowCheckboxes();
    if (!masterCheckbox || boxes.length === 0) {
        return;
    }
    masterCheckbox.checked = boxes.every(function (checkbox) {
        return checkbox.checked;
    });
}

if (masterCheckbox) {
    masterCheckbox.addEventListener('change', function () {
        setAllProductCheckboxes(masterCheckbox.checked);
    });
}

document.getElementById('product-check-all-button').addEventListener('click', function () {
    setAllProductCheckboxes(true);
});

document.getElementById('product-check-invert-button').addEventListener('click', function () {
    rowCheckboxes().forEach(function (checkbox) {
        checkbox.checked = !checkbox.checked;
    });
    refreshMasterCheckbox();
});

rowCheckboxes().forEach(function (checkbox) {
    checkbox.addEventListener('change', refreshMasterCheckbox);
});

document.getElementById('product-batch-submit').addEventListener('click', function () {
    var action = document.getElementById('product-batch-action').value;
    var ids = rowCheckboxes().filter(function (checkbox) {
        return checkbox.checked;
    }).map(function (checkbox) {
        return parseInt(checkbox.value, 10);
    });

    if (!action) {
        alert('请选择批量操作');
        return;
    }
    if (ids.length === 0) {
        alert('请至少选择一个产品');
        return;
    }
    if (action === 'delete' && !confirm('确认批量删除选中的产品？删除后不可恢复。')) {
        return;
    }

    fetch(productBatchConfig.url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': productBatchConfig.csrfToken
        },
        body: JSON.stringify({ids: ids, action: action})
    }).then(function (response) {
        return response.json().then(function (data) {
            return {ok: response.ok, data: data};
        });
    }).then(function (result) {
        if (!result.ok || !result.data.success) {
            alert(result.data.message || '批量操作失败');
            return;
        }
        window.location.reload();
    }).catch(function () {
        alert('批量操作请求失败');
    });
});
JS);
?>
