<?php

$root = dirname(__DIR__, 2);

$fail = static function (string $message): void {
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
};

$webConfig = file_get_contents($root . '/config/web.php');
$guardSource = file_get_contents($root . '/common/components/GlobalLoginGuard.php');
$webRouterSource = file_get_contents($root . '/config/web-router.php');

if ($webConfig === false || $guardSource === false || $webRouterSource === false) {
    $fail('Unable to read global login guard files.');
}

if (strpos($webConfig, "'bootstrap' => ['log', 'globalLoginGuard']") === false) {
    $fail('globalLoginGuard must be registered in application bootstrap.');
}

if (strpos($webRouterSource, "app\\\\common\\\\components\\\\GlobalLoginGuard") === false) {
    $fail('GlobalLoginGuard component must be configured in config/web-router.php.');
}

if (strpos($webConfig, '$webRouterComponents') === false || strpos($webConfig, 'array_replace_recursive') === false) {
    $fail('config/web.php must merge components from config/web-router.php.');
}

if (strpos($webRouterSource, "'globalLoginGuard'") === false || strpos($webRouterSource, "'urlManager'") === false) {
    $fail('config/web-router.php must define globalLoginGuard and urlManager components.');
}

$webRouter = require $root . '/config/web-router.php';
$components = is_array($webRouter['components'] ?? null) ? $webRouter['components'] : [];
$guardConfig = is_array($components['globalLoginGuard'] ?? null) ? $components['globalLoginGuard'] : [];
$urlManager = is_array($components['urlManager'] ?? null) ? $components['urlManager'] : [];
$publicRoutes = is_array($guardConfig['publicRoutes'] ?? null) ? $guardConfig['publicRoutes'] : null;
$jsonPublicRoutes = is_array($guardConfig['jsonPublicRoutes'] ?? null) ? $guardConfig['jsonPublicRoutes'] : null;
$pageRoutes = [
    'home/user/login',
    'home/user/captcha',
    'home/user/wechat-open-config',
    'home/user/wechat-open-callback',
    'home/user/logout',
    'home/default/error',
];
$apiRoutes = [
    'api/infosec/received',
    'api/icp/infosec/received',
    'api/infosec/result',
    'api/icp/infosec/result',
    'api/icp/violation/info-sec-dns-sync',
];
$pluginJsonRoutes = [
    'icp/infosec-dns/plugin-task',
    'icp/infosec-dns/plugin-result',
];
$urlRules = is_array($urlManager['rules'] ?? null) ? $urlManager['rules'] : null;
if (!is_array($webRouter) || !is_array($urlRules)) {
    $fail('config/web-router.php must return components.urlManager.rules array.');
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

if (!is_array($publicRoutes) || !is_array($jsonPublicRoutes)) {
    $fail('config/web-router.php globalLoginGuard public routes must be configured.');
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

if (is_file($root . '/common/config/PublicRouteConfig.php')) {
    $fail('Public routes must live in config/web-router.php, not common/config/PublicRouteConfig.php.');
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
