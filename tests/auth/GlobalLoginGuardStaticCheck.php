<?php

$root = dirname(__DIR__, 2);

$fail = static function (string $message): void {
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
};

$webConfig = file_get_contents($root . '/config/web.php');
$guardSource = file_get_contents($root . '/common/components/GlobalLoginGuard.php');
$publicRouteConfigSource = file_get_contents($root . '/common/config/PublicRouteConfig.php');
$webRouterSource = file_get_contents($root . '/config/web-router.php');
require_once $root . '/common/config/PublicRouteConfig.php';

if ($webConfig === false || $guardSource === false || $publicRouteConfigSource === false || $webRouterSource === false) {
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

if (strpos($webConfig, "require __DIR__ . '/web-router.php'") === false || strpos($webConfig, "'rules' => \$webRouter") === false) {
    $fail('config/web.php must inject urlManager rules from config/web-router.php.');
}

$publicRoutes = \app\common\config\PublicRouteConfig::publicRoutes();
$jsonPublicRoutes = \app\common\config\PublicRouteConfig::jsonPublicRoutes();
$pageRoutes = \app\common\config\PublicRouteConfig::pageRoutes();
$apiRoutes = \app\common\config\PublicRouteConfig::apiRoutes();
$pluginJsonRoutes = \app\common\config\PublicRouteConfig::pluginJsonRoutes();
$urlRules = require $root . '/config/web-router.php';
if (!is_array($urlRules)) {
    $fail('config/web-router.php must return URL rules array.');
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
    if (!in_array($route, $pageRoutes, true)) {
        $fail('Public auth route must be classified as a page route: ' . $route);
    }
}

$protectedRoutes = [
    'home/default/forbidden',
    'home/default/application',
    'home/user/profile',
    'home/user/wechat-open-bind-config',
    'home/user/wechat-open-bind-callback',
    'home/user/wechat-open-unbind',
    'icp/infosec-dns/index',
    'icp/infosec-dns/export',
    'icp/infosec-dns/audit-helper',
];

foreach ($protectedRoutes as $route) {
    if (in_array($route, $publicRoutes, true) || in_array($route, $jsonPublicRoutes, true)) {
        $fail($route . ' must require login.');
    }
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

foreach ($apiRoutes as $route) {
    if (!in_array($route, $publicRoutes, true) || !in_array($route, $jsonPublicRoutes, true)) {
        $fail('API public route must remain both public and JSON: ' . $route);
    }
}

foreach ($pluginJsonRoutes as $route) {
    if (!in_array($route, $jsonPublicRoutes, true)) {
        $fail('Plugin route must remain JSON public: ' . $route);
    }
    if (in_array($route, $publicRoutes, true)) {
        $fail('Plugin JSON route should be classified through jsonPublicRoutes, not page/api publicRoutes: ' . $route);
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

if (is_file($root . '/common/config/UrlRules.php')) {
    $fail('URL rules must live in config/web-router.php, not common/config/UrlRules.php.');
}

foreach (['UNAUTHENTICATED', 'redirect', 'expectsJsonResponse'] as $needle) {
    if (strpos($guardSource, $needle) === false) {
        $fail('GlobalLoginGuard is missing required behavior: ' . $needle);
    }
}

if (preg_match('/jsonPublicRoutes\s*=\s*\[/', $guardSource) === 1) {
    $fail('GlobalLoginGuard must not keep an internal jsonPublicRoutes default array.');
}

if (strpos($guardSource, 'isJsonPublicRoute') === false || strpos($guardSource, 'Response::FORMAT_JSON') === false) {
    $fail('GlobalLoginGuard must preserve JSON public route response semantics.');
}

if (strpos($guardSource, 'app\\modules\\') !== false || strpos($guardSource, 'app\\\\modules\\\\') !== false) {
    $fail('GlobalLoginGuard must not depend on module/controller classes.');
}

if (strpos($webConfig, 'BaseController::jsonPublicRoutes') !== false || strpos($webConfig, 'controllers\\BaseController') !== false || strpos($webConfig, 'controllers\\\\BaseController') !== false) {
    $fail('config/web.php must not call controller methods.');
}

echo "GlobalLoginGuard static check passed.\n";
