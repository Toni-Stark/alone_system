<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */

$moduleAdmin = $this->params['moduleAdmin'] ?? [];
$contextConfig = $this->params['moduleAdminContext']
    ?? $this->params['rbacModuleContext']
    ?? $this->params['rbacContext']
    ?? [];
$moduleAdmin = is_array($moduleAdmin) ? $moduleAdmin : [];
$contextConfig = is_array($contextConfig) ? $contextConfig : [];

$moduleName = $moduleAdmin['moduleName']
    ?? $moduleAdmin['module_name']
    ?? $contextConfig['moduleName']
    ?? $contextConfig['module_name']
    ?? (Yii::$app->request->get('module_name') ?: null);
$configuredContexts = Yii::$app->params['rbacModuleContexts'] ?? [];
if (is_string($moduleName) && isset($configuredContexts[$moduleName]) && is_array($configuredContexts[$moduleName])) {
    $moduleAdmin = array_replace($configuredContexts[$moduleName], $contextConfig, $moduleAdmin);
} else {
    $moduleAdmin = array_replace($contextConfig, $moduleAdmin);
}

$defaultRoute = $moduleAdmin['defaultRoute'] ?? $moduleAdmin['homeUrl'] ?? ['/'];
$brand = $moduleAdmin['brand'] ?? [];
$brand = is_array($brand) ? $brand : ['label' => (string)$brand];
$brandLabel = $brand['label']
    ?? $brand['name']
    ?? $moduleAdmin['brandLabel']
    ?? (!empty($moduleAdmin['label']) ? $moduleAdmin['label'] . ' 管理后台' : Yii::$app->name);
$brandUrl = $brand['url'] ?? $brand['route'] ?? $defaultRoute;
$brandTitle = $brand['title'] ?? $brandLabel;

$menuSource = $this->params['moduleAdminMenu']
    ?? $moduleAdmin['menu']
    ?? $moduleAdmin['menuItems']
    ?? null;

if ($menuSource === null && !empty($moduleAdmin['menuConfig']) && is_string($moduleAdmin['menuConfig'])) {
    $menuConfigPath = Yii::getAlias($moduleAdmin['menuConfig'], false);
    if (is_string($menuConfigPath) && is_file($menuConfigPath)) {
        $menuSource = require $menuConfigPath;
    }
}

if (is_array($menuSource) && isset($menuSource['items']) && is_array($menuSource['items'])) {
    $menuItems = $menuSource['items'];
} elseif (is_array($menuSource)) {
    $menuItems = $menuSource;
} else {
    $menuItems = [];
}

$normalizeRoute = static function ($route): string {
    if (is_array($route)) {
        $route = reset($route);
    }

    return trim((string)$route, '/');
};

$routeMatches = static function (string $current, string $pattern) use ($normalizeRoute): bool {
    $current = $normalizeRoute($current);
    $pattern = $normalizeRoute($pattern);

    if ($current === '' || $pattern === '') {
        return $current === $pattern;
    }

    if (substr($pattern, -2) === '/*') {
        $prefix = substr($pattern, 0, -2);

        return $current === $prefix || strpos($current, $prefix . '/') === 0;
    }

    if (substr($pattern, -1) === '*') {
        return strpos($current, rtrim($pattern, '*')) === 0;
    }

    return $current === $pattern;
};

$requestPath = Yii::$app->request->pathInfo ?? '';
$controllerRoute = Yii::$app->controller->route ?? '';

$resolveUrl = static function (array $item): string {
    if (!empty($item['placeholder'])) {
        return '#';
    }

    if (isset($item['url'])) {
        return is_array($item['url']) ? Url::to($item['url']) : (string)$item['url'];
    }

    if (isset($item['route'])) {
        return Url::to($item['route']);
    }

    return '#';
};

$urlPathMatches = static function (string $url, string $requestPath): bool {
    if ($url === '' || $url === '#') {
        return false;
    }

    $path = parse_url($url, PHP_URL_PATH);
    if (!is_string($path)) {
        return false;
    }

    $path = trim($path, '/');
    $requestPath = trim($requestPath, '/');

    return $path !== '' && ($requestPath === $path || strpos($requestPath, $path . '/') === 0);
};

$resolveItems = function (array $items) use (&$resolveItems, $resolveUrl, $normalizeRoute, $routeMatches, $urlPathMatches, $requestPath, $controllerRoute): array {
    $resolved = [];

    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }

        $children = !empty($item['items']) && is_array($item['items'])
            ? $resolveItems($item['items'])
            : [];

        $item['items'] = $children;
        $item['url'] = $resolveUrl($item);
        $active = !empty($item['active']);

        $patterns = [];
        if (isset($item['route'])) {
            $patterns[] = $normalizeRoute($item['route']);
        }
        if (!empty($item['activeRoutes']) && is_array($item['activeRoutes'])) {
            foreach ($item['activeRoutes'] as $activeRoute) {
                $patterns[] = $normalizeRoute($activeRoute);
            }
        }

        foreach (array_filter($patterns) as $pattern) {
            if ($routeMatches((string)$controllerRoute, $pattern) || $routeMatches((string)$requestPath, $pattern)) {
                $active = true;
                break;
            }
        }

        if (!$active && $urlPathMatches((string)$item['url'], (string)$requestPath)) {
            $active = true;
        }

        foreach ($children as $child) {
            if (!empty($child['active'])) {
                $active = true;
                break;
            }
        }

        $item['active'] = $active;
        $item['open'] = !empty($children) && $active;
        $item['placeholder'] = !empty($item['placeholder']);
        $resolved[] = $item;
    }

    return $resolved;
};

$menuItems = $resolveItems($menuItems);

$renderItems = function (array $items) use (&$renderItems) {
    foreach ($items as $item) {
        $hasChildren = !empty($item['items']);
        $isPlaceholder = !empty($item['placeholder']);
        $itemClass = 'nav-item' . ($hasChildren ? ' has-treeview' : '') . (!empty($item['open']) ? ' menu-open' : '');
        $linkClass = 'nav-link' . (!empty($item['active']) ? ' active' : '') . ($isPlaceholder ? ' disabled' : '');
        $label = $item['label'] ?? '';
        $title = $item['title'] ?? ($isPlaceholder ? $label . '（暂未接入）' : $label);
        ?>
        <li class="<?= Html::encode($itemClass) ?>">
            <a href="<?= Html::encode($item['url'] ?? '#') ?>" class="<?= Html::encode($linkClass) ?>" title="<?= Html::encode($title) ?>">
                <i class="nav-icon <?= Html::encode($item['icon'] ?? 'far fa-circle') ?>"></i>
                <p>
                    <?= Html::encode($label) ?>
                    <?php if ($hasChildren): ?>
                        <i class="right fas fa-angle-left"></i>
                    <?php endif; ?>
                </p>
            </a>
            <?php if ($hasChildren): ?>
                <ul class="nav nav-treeview">
                    <?php $renderItems($item['items']); ?>
                </ul>
            <?php endif; ?>
        </li>
        <?php
    }
};
?>
<aside class="main-sidebar sidebar-dark-primary elevation-4 module-admin-sidebar">
    <a href="<?= Html::encode(Url::to($brandUrl)) ?>" class="brand-link" title="<?= Html::encode($brandTitle) ?>">
        <span class="brand-text font-weight-light"><?= Html::encode($brandLabel) ?></span>
    </a>
    <div class="sidebar">
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu">
                <?php $renderItems($menuItems); ?>
            </ul>
        </nav>
    </div>
</aside>
