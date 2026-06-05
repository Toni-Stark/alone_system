<?php

$root = dirname(__DIR__, 2);

$fail = static function (string $message): void {
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
};

$webConfig = file_get_contents($root . '/config/web.php');
$guardSource = file_get_contents($root . '/common/components/GlobalLoginGuard.php');
$publicRouteConfigSource = file_get_contents($root . '/common/config/PublicRouteConfig.php');
$urlRulesSource = file_get_contents($root . '/common/config/UrlRules.php');
require_once $root . '/common/config/PublicRouteConfig.php';
require_once $root . '/common/config/UrlRules.php';

if ($webConfig === false || $guardSource === false || $publicRouteConfigSource === false || $urlRulesSource === false) {
    $fail('Unable to read global login guard files.');
}

if (strpos($webConfig, "'bootstrap' => ['log', 'globalLoginGuard']") === false) {
    $fail('globalLoginGuard must be registered in application bootstrap.');
}

if (strpos($webConfig, "app\\\\common\\\\components\\\\GlobalLoginGuard") === false) {
    $fail('GlobalLoginGuard component must be configured in config/web.php.');
}

if (strpos($webConfig, 'PublicRouteConfig::publicRoutes()') === false || strpos($webConfig, 'PublicRouteConfig::jsonPublicRoutes()') === false) {
    $fail('config/web.php must inject public and JSON routes from PublicRouteConfig.');
}

if (strpos($webConfig, 'UrlRules::rules()') === false) {
    $fail('config/web.php must inject urlManager rules from UrlRules.');
}

$publicRoutes = \app\common\config\PublicRouteConfig::publicRoutes();
$jsonPublicRoutes = \app\common\config\PublicRouteConfig::jsonPublicRoutes();
$urlRules = \app\common\config\UrlRules::rules();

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

if (!is_array($publicRoutes)) {
    $fail('PublicRouteConfig public routes must be configured.');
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

$requiredJsonPublicRoutes = [
    'api/infosec/received',
    'api/icp/infosec/received',
    'api/infosec/result',
    'api/icp/infosec/result',
    'api/icp/violation/info-sec-dns-sync',
    'icp/infosec-dns/plugin-task',
    'icp/infosec-dns/plugin-result',
];

foreach ($requiredJsonPublicRoutes as $route) {
    if (!in_array($route, $jsonPublicRoutes, true)) {
        $fail('Missing JSON public route: ' . $route);
    }
}

$requiredUrlRules = [
    '' => 'home/default/application',
    'home/<module_name>/rbac/<controller>/<action>' => 'home/rbac/<controller>/<action>',
    'icp/infosec/dns/<action>' => 'icp/infosec-dns/<action>',
    'GET,POST icp/infosec-dns/plugin-task' => 'icp/infosec-dns/plugin-task',
    'POST icp/infosec-dns/plugin-result' => 'icp/infosec-dns/plugin-result',
    'POST api/infosec/received' => 'api/infosec/received',
    'GET,POST api/infosec/result' => 'api/infosec/result',
    'POST api/icp/infosec/received' => 'api/infosec/received',
    'GET,POST api/icp/infosec/result' => 'api/infosec/result',
    'GET,POST api/icp/violation/info-sec-dns-sync' => 'api/infosec/info-sec-dns-sync',
];

foreach ($requiredUrlRules as $pattern => $route) {
    if (($urlRules[$pattern] ?? null) !== $route) {
        $fail('Missing or changed URL rule: ' . $pattern);
    }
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
