<?php

use yii\helpers\Html;
use yii\helpers\Url;

$path = trim(Yii::$app->request->pathInfo, '/');
$isPathActive = function ($route) use ($path) {
    $route = trim($route, '/');

    return $path === $route || strpos($path, $route . '/') === 0;
};
$items = [
    [
        'label' => '首页',
        'icon' => 'fas fa-th-large',
        'url' => Url::to(['/']),
        'active' => $path === '',
    ],
    [
        'label' => 'ICP 占位',
        'icon' => 'fas fa-archive',
        'url' => Url::to(['/icp']),
        'active' => $path === 'icp',
    ],
    [
        'label' => '备案占位',
        'icon' => 'fas fa-file-alt',
        'url' => Url::to(['/beian']),
        'active' => $path === 'beian',
    ],
];
$rbacItems = [
    [
        'label' => '部门管理',
        'icon' => 'far fa-circle',
        'url' => Url::to(['/home/rbac/department/index']),
        'active' => $isPathActive('home/rbac/department'),
    ],
    [
        'label' => '员工管理',
        'icon' => 'far fa-circle',
        'url' => Url::to(['/home/rbac/staff/index']),
        'active' => $isPathActive('home/rbac/staff'),
    ],
    [
        'label' => '角色管理',
        'icon' => 'far fa-circle',
        'url' => Url::to(['/home/rbac/role/index']),
        'active' => $isPathActive('home/rbac/role'),
    ],
    [
        'label' => '权限管理',
        'icon' => 'far fa-circle',
        'url' => Url::to(['/home/rbac/action/index']),
        'active' => $isPathActive('home/rbac/action'),
    ],
    [
        'label' => '角色授权',
        'icon' => 'far fa-circle',
        'url' => Url::to(['/home/rbac/auth/index']),
        'active' => $isPathActive('home/rbac/auth'),
    ],
];
$isRbacActive = $isPathActive('home/rbac');
?>
<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <a href="<?= Url::to(['/']) ?>" class="brand-link">
        <span class="brand-text font-weight-light"><?= Html::encode(Yii::$app->name) ?></span>
    </a>
    <div class="sidebar">
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu">
                <?php foreach ($items as $item): ?>
                    <li class="nav-item">
                        <a href="<?= Html::encode($item['url']) ?>" class="nav-link<?= $item['active'] ? ' active' : '' ?>">
                            <i class="nav-icon <?= Html::encode($item['icon']) ?>"></i>
                            <p><?= Html::encode($item['label']) ?></p>
                        </a>
                    </li>
                <?php endforeach; ?>
                <li class="nav-item has-treeview<?= $isRbacActive ? ' menu-open' : '' ?>">
                    <a href="#" class="nav-link<?= $isRbacActive ? ' active' : '' ?>">
                        <i class="nav-icon fas fa-user-shield"></i>
                        <p>
                            权限管理
                            <i class="right fas fa-angle-left"></i>
                        </p>
                    </a>
                    <ul class="nav nav-treeview">
                        <?php foreach ($rbacItems as $item): ?>
                            <li class="nav-item">
                                <a href="<?= Html::encode($item['url']) ?>" class="nav-link<?= $item['active'] ? ' active' : '' ?>">
                                    <i class="nav-icon <?= Html::encode($item['icon']) ?>"></i>
                                    <p><?= Html::encode($item['label']) ?></p>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </li>
            </ul>
        </nav>
    </div>
</aside>
