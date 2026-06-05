<?php

$root = dirname(__DIR__, 2);

$fail = static function (string $message): void {
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
};

$webConfig = file_get_contents($root . '/config/web.php');
$paramsConfig = require $root . '/config/params.php';
$guardSource = file_get_contents($root . '/common/components/GlobalLoginGuard.php');

if ($webConfig === false || $guardSource === false) {
    $fail('Unable to read global login guard files.');
}

if (strpos($webConfig, "'bootstrap' => ['log', 'globalLoginGuard']") === false) {
    $fail('globalLoginGuard must be registered in application bootstrap.');
}

if (strpos($webConfig, "app\\\\common\\\\components\\\\GlobalLoginGuard") === false) {
    $fail('GlobalLoginGuard component must be configured in config/web.php.');
}

$removedSwitchRoute = implode('/', ['home', 'default', 'switch-application']);
$legacyMainLayout = implode('/', ['views', 'layouts', 'main.php']);
$legacyIcpLayout = implode('/', ['modules', 'icp', 'views', 'layouts', 'admin.php']);

$forbiddenWebConfigNeedles = [
    $removedSwitchRoute => 'removed switch-application route',
    'switch-application' => 'removed switch-application URL rule',
    $legacyMainLayout => 'legacy global layout reference',
    $legacyIcpLayout => 'legacy ICP layout reference',
];

foreach ($forbiddenWebConfigNeedles as $needle => $label) {
    if (strpos($webConfig, $needle) !== false) {
        $fail('Forbidden ' . $label . ' found in config/web.php.');
    }
}

$publicRoutes = $paramsConfig['auth']['publicRoutes'] ?? null;
if (!is_array($publicRoutes)) {
    $fail('auth.publicRoutes must be configured.');
}

$requiredPublicRoutes = [
    'home/user/login',
    'home/user/captcha',
    'home/user/logout',
    'home/default/error',
];

foreach ($requiredPublicRoutes as $route) {
    if (!in_array($route, $publicRoutes, true)) {
        $fail('Missing public auth route: ' . $route);
    }
}

if (in_array('home/default/forbidden', $publicRoutes, true)) {
    $fail('home/default/forbidden must require login.');
}

if (in_array('home/default/application', $publicRoutes, true)) {
    $fail('home/default/application must require login.');
}

foreach (['UNAUTHENTICATED', 'redirect', 'expectsJsonResponse'] as $needle) {
    if (strpos($guardSource, $needle) === false) {
        $fail('GlobalLoginGuard is missing required behavior: ' . $needle);
    }
}

if (strpos($guardSource, 'app\\modules\\') !== false || strpos($guardSource, 'app\\\\modules\\\\') !== false) {
    $fail('GlobalLoginGuard must not depend on module/controller classes.');
}

if (strpos($webConfig, 'BaseController::jsonPublicRoutes') !== false || strpos($webConfig, 'controllers\\BaseController') !== false || strpos($webConfig, 'controllers\\\\BaseController') !== false) {
    $fail('config/web.php must not call controller methods.');
}

echo "GlobalLoginGuard static check passed.\n";
