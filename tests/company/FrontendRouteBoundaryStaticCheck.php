<?php

$root = dirname(__DIR__, 2);

$fail = static function (string $message): void {
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
};

$webRouter = require $root . '/config/web-router.php';
$components = is_array($webRouter['components'] ?? null) ? $webRouter['components'] : [];
$guardConfig = is_array($components['globalLoginGuard'] ?? null) ? $components['globalLoginGuard'] : [];
$urlManager = is_array($components['urlManager'] ?? null) ? $components['urlManager'] : [];
$publicRoutes = is_array($guardConfig['publicRoutes'] ?? null) ? $guardConfig['publicRoutes'] : [];
$publicPrefixes = is_array($guardConfig['publicPrefixes'] ?? null) ? $guardConfig['publicPrefixes'] : [];
$jsonPublicRoutes = is_array($guardConfig['jsonPublicRoutes'] ?? null) ? $guardConfig['jsonPublicRoutes'] : [];
$urlRules = is_array($urlManager['rules'] ?? null) ? $urlManager['rules'] : [];

if ($publicRoutes === [] || $urlRules === []) {
    $fail('Company frontend route boundary requires configured publicRoutes and URL rules.');
}

$frontendRoutes = [
    'company/default/index' => 'index.php',
    'company/default/products' => 'products.php',
    'company/default/product-detail' => 'product-detail.php',
    'company/default/factory' => 'factory.php',
    'company/default/cases' => 'cases.php',
    'company/default/kitchen-cabinet' => 'kitchen-cabinet.php',
    'company/default/furniture-bedroom' => 'furniture-bedroom.php',
    'company/default/furniture-dining' => 'furniture-dining.php',
    'company/default/furniture-living' => 'furniture-living.php',
];

foreach ($frontendRoutes as $route => $viewFile) {
    if (!in_array($route, $publicRoutes, true)) {
        $fail('Missing company frontend public route: ' . $route);
    }
    if (($urlRules[$route] ?? null) !== $route) {
        $fail('Missing company frontend URL rule: ' . $route);
    }

    $viewPath = $root . '/modules/company/views/default/' . $viewFile;
    $viewSource = file_get_contents($viewPath);
    if ($viewSource === false) {
        $fail('Unable to read company frontend view: ' . $viewFile);
    }
    if (preg_match('/\b(?:index|products|factory|cases|about|product-detail|kitchen-cabinet|furniture-bedroom|furniture-dining|furniture-living)\.html\b/', $viewSource) === 1) {
        $fail('Company frontend view still contains an internal .html link: ' . $viewFile);
    }
    if (strpos($viewSource, "Url::to(['/company/inquiry/create']") === false) {
        $fail('Company frontend view form action must use Yii route for inquiry create: ' . $viewFile);
    }
}

if (($urlRules[''] ?? null) !== 'company/default/index') {
    $fail('Root URL must route to the public company homepage.');
}

if (($urlRules['company'] ?? null) !== 'company/default/index') {
    $fail('Company short URL must route to the public company homepage.');
}

if (($urlRules['admin'] ?? null) !== 'home/default/application') {
    $fail('Admin URL must route to the protected backend application entry.');
}

if (($urlRules['POST company/inquiry/create'] ?? null) !== 'company/inquiry/create') {
    $fail('Missing public inquiry create POST URL rule.');
}

if (!in_array('company/inquiry/create', $jsonPublicRoutes, true)) {
    $fail('company/inquiry/create must be configured as a JSON public route.');
}

foreach (['company', 'company/'] as $prefix) {
    if (in_array($prefix, $publicPrefixes, true)) {
        $fail('Company module must not be exposed through publicPrefixes.');
    }
}

$protectedRoutes = [
    'admin',
    'home/default/application',
    'home/default/forbidden',
    'home/user/profile',
    'company/inquiry/index',
    'company/inquiry/view',
    'company/inquiry/update-status',
    'company/inquiry/delete',
    'company/product-category/index',
    'company/product/index',
    'company/upload/image',
    'company/homepage/banner',
    'company/case/index',
    'company/settings/index',
    'home/rbac/staff/index',
];

foreach ($protectedRoutes as $route) {
    if (in_array($route, $publicRoutes, true) || in_array($route, $jsonPublicRoutes, true)) {
        $fail('Protected backend route must not be public: ' . $route);
    }
}

echo "Company frontend route boundary static check passed.\n";
