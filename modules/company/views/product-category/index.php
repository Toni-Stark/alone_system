<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var array $tree */

$this->title = '产品分类管理';

$success = Yii::$app->session->getFlash('success');
$error   = Yii::$app->session->getFlash('error');

$value = static function ($node, string $key, $default = null) {
    if (is_array($node)) {
        return $node[$key] ?? $default;
    }

    return $node->{$key} ?? $default;
};

$statusLabels = [
    0 => ['text' => '禁用', 'class' => 'badge-secondary'],
    1 => ['text' => '启用', 'class' => 'badge-success'],
];

$renderTree = static function (array $nodes, int $depth = 0) use (&$renderTree, $value, $statusLabels): string {
    $html = '<ul class="product-category-tree product-category-tree-level-' . $depth . '">';

    foreach ($nodes as $index => $node) {
        $id       = (int)$value($node, 'id', 0);
        $name     = (string)$value($node, 'name', '');
        $level    = (int)$value($node, 'level', $depth + 1);
        $sort     = (int)$value($node, 'sort', 0);
        $status   = (int)$value($node, 'status', 0);
        $children = (array)$value($node, 'children', []);
        $badge    = $statusLabels[$status] ?? ['text' => '未知', 'class' => 'badge-secondary'];
        $targetId = 'category-children-' . $depth . '-' . $index . '-' . $id;

        $html .= '<li class="product-category-node">';
        $html .= '<div class="product-category-row">';

        if (!empty($children)) {
            $html .= Html::button('<i class="fas fa-chevron-down"></i>', [
                'type'          => 'button',
                'class'         => 'btn btn-link btn-sm product-category-toggle',
                'data-target'   => '#' . $targetId,
                'aria-expanded' => 'true',
                'title'         => '折叠/展开',
            ]);
        } else {
            $html .= '<span class="product-category-toggle-placeholder"></span>';
        }

        $html .= '<span class="product-category-name">' . Html::encode($name) . '</span>';
        $html .= '<span class="text-muted">Level ' . Html::encode((string)$level) . '</span>';
        $html .= '<span class="badge ' . Html::encode($badge['class']) . '">' . Html::encode($badge['text']) . '</span>';
        $html .= '<span class="text-muted">排序 ' . Html::encode((string)$sort) . '</span>';
        $html .= '<span class="product-category-actions">';
        $html .= Html::a('编辑', ['update', 'id' => $id], ['class' => 'btn btn-outline-secondary btn-sm']);
        $html .= Html::beginForm(['delete'], 'post', [
            'class'    => 'd-inline',
            'onsubmit' => "return confirm('确认删除该分类？删除后不可恢复。');",
        ]);
        $html .= Html::hiddenInput('id', (string)$id);
        $html .= Html::submitButton('删除', ['class' => 'btn btn-outline-danger btn-sm']);
        $html .= Html::endForm();
        $html .= '</span>';
        $html .= '</div>';

        if (!empty($children)) {
            $html .= '<div id="' . Html::encode($targetId) . '" class="product-category-children">';
            $html .= $renderTree($children, $depth + 1);
            $html .= '</div>';
        }

        $html .= '</li>';
    }

    $html .= '</ul>';
    return $html;
};
?>
<?php if ($success): ?>
    <div class="alert alert-success"><?= Html::encode($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= Html::encode($error) ?></div>
<?php endif; ?>

<style>
    .product-category-tree {
        list-style: none;
        margin: 0;
        padding-left: 0;
    }

    .product-category-tree .product-category-tree {
        margin-top: .5rem;
        padding-left: 1.75rem;
    }

    .product-category-node {
        margin-bottom: .5rem;
    }

    .product-category-row {
        align-items: center;
        border: 1px solid #dee2e6;
        border-radius: 4px;
        display: flex;
        gap: .75rem;
        min-height: 44px;
        padding: .5rem .75rem;
    }

    .product-category-toggle,
    .product-category-toggle-placeholder {
        flex: 0 0 28px;
        height: 28px;
        padding: 0;
        width: 28px;
    }

    .product-category-name {
        flex: 1 1 auto;
        font-weight: 600;
        min-width: 120px;
    }

    .product-category-actions {
        display: inline-flex;
        flex: 0 0 auto;
        gap: .5rem;
    }

    .product-category-children.is-collapsed {
        display: none;
    }

    .product-category-toggle.is-collapsed .fas {
        transform: rotate(-90deg);
    }
</style>

<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="card-title mb-0">产品分类树</h3>
                <?= Html::a('新增分类', ['create'], ['class' => 'btn btn-primary btn-sm']) ?>
            </div>
            <div class="card-body">
                <?php if (empty($tree)): ?>
                    <div class="text-center text-muted py-3">暂无产品分类。</div>
                <?php else: ?>
                    <?= $renderTree($tree) ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
$this->registerJs(<<<'JS'
document.querySelectorAll('.product-category-toggle').forEach(function (button) {
    button.addEventListener('click', function () {
        var target = document.querySelector(button.getAttribute('data-target'));
        if (!target) {
            return;
        }

        var collapsed = target.classList.toggle('is-collapsed');
        button.classList.toggle('is-collapsed', collapsed);
        button.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
    });
});
JS);
?>
