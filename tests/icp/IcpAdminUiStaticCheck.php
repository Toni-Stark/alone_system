<?php

$root = dirname(__DIR__, 2);

$fail = static function (string $message): void {
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
};

$read = static function (string $relativePath) use ($root, $fail): string {
    $path = $root . '/' . $relativePath;
    if (!is_file($path)) {
        $fail('Missing ICP admin UI static check target: ' . $relativePath);
    }

    $contents = file_get_contents($path);
    if (!is_string($contents)) {
        $fail('Unable to read ICP admin UI static check target: ' . $relativePath);
    }

    return $contents;
};

$lineOfOffset = static function (string $contents, int $offset): int {
    return substr_count(substr($contents, 0, $offset), "\n") + 1;
};

$assertMatches = static function (string $contents, string $pattern, string $label, string $relativePath) use ($fail): void {
    if (preg_match($pattern, $contents) === 1) {
        return;
    }

    $fail(sprintf('Required %s missing in %s', $label, $relativePath));
};

$assertNotMatches = static function (string $contents, string $pattern, string $label, string $relativePath) use ($fail, $lineOfOffset): void {
    if (preg_match($pattern, $contents, $matches, PREG_OFFSET_CAPTURE) !== 1) {
        return;
    }

    $fail(sprintf(
        'Forbidden %s found in %s:%d',
        $label,
        $relativePath,
        $lineOfOffset($contents, (int)$matches[0][1])
    ));
};

$assertPathNotMatches = static function (string $relativePath, string $pattern, string $label) use ($read, $assertNotMatches): void {
    $assertNotMatches($read($relativePath), $pattern, $label, $relativePath);
};

$targets = [
    'assets/IcpAsset.php',
    'web/css/module-admin.css',
    'web/css/icp/admin.css',
    'views/layouts/module-admin.php',
    'views/layouts/module-admin/_navbar.php',
    'views/layouts/module-admin/_sidebar.php',
    'modules/icp/views/default/index.php',
    'modules/icp/views/tool/ip-query.php',
    'modules/icp/views/tool/icp-query.php',
    'modules/icp/views/infosec-dns/index.php',
    'web/js/icp/infosec-dns/index.js',
    'modules/icp/views/system/access-log.php',
    'modules/icp/views/system/error-log.php',
    'modules/home/views/rbac/staff/index.php',
    'modules/home/views/rbac/staff/form.php',
    'modules/home/views/rbac/auth/index.php',
    'modules/home/views/rbac/_tree.php',
];

$contents = [];
foreach ($targets as $target) {
    $contents[$target] = $read($target);
}

$assetPath = 'assets/IcpAsset.php';
$assertMatches($contents[$assetPath], '/css\/icp\/admin\.css/', 'ICP admin CSS asset entry', $assetPath);
$assertMatches($contents[$assetPath], '/ModuleAdminAsset::class/', 'ModuleAdminAsset dependency', $assetPath);

$layoutCssPath = 'web/css/module-admin.css';
$layoutCss = $contents[$layoutCssPath];
foreach ([
    'body.module-admin-icp' => 'ICP module-admin body scope',
    'module-admin-navbar' => 'navbar style entry',
    'module-admin-sidebar' => 'sidebar style entry',
    'module-admin-page-title' => 'page title style entry',
    'admin-filter-toolbar' => 'shared filter toolbar style',
    'admin-table-container' => 'shared table container style',
    'admin-empty-state' => 'shared empty state style',
    'admin-long-text-cell' => 'shared long text cell style',
    'rbac-admin-table' => 'RBAC table inheritance style',
    'rbac-tree-card' => 'RBAC tree card style',
    'rbac-auth-card' => 'RBAC auth card style',
    'rbac-staff-form-card' => 'RBAC staff form card style',
] as $needle => $label) {
    $assertMatches($layoutCss, '/' . preg_quote($needle, '/') . '/', $label, $layoutCssPath);
}
$assertMatches($layoutCss, '/@media\s*\(max-width:\s*767\.98px\)[\s\S]*rbac-auth-layout[\s\S]*rbac-tree-node[\s\S]*rbac-staff-form-actions/', 'RBAC mobile inheritance rule', $layoutCssPath);
$assertMatches($layoutCss, '/admin-long-text-cell[\s\S]*overflow-wrap\s*:\s*anywhere/', 'long text wrapping rule', $layoutCssPath);

$layoutPath = 'views/layouts/module-admin.php';
$assertMatches($contents[$layoutPath], '/module-admin\b/', 'module-admin body class', $layoutPath);
$assertMatches($contents[$layoutPath], '/module-admin-\'\s*\.\s*\$moduleSlug/', 'module-specific body class', $layoutPath);
$assertMatches($contents[$layoutPath], '/IcpAsset|ModuleAdminAsset/', 'module admin layout asset registration', $layoutPath);

$sidebarPath = 'views/layouts/module-admin/_sidebar.php';
$assertMatches($contents[$sidebarPath], '/module-admin-sidebar/', 'module-admin sidebar class', $sidebarPath);
$assertMatches($contents[$sidebarPath], '/placeholder|disabled/', 'placeholder disabled rendering', $sidebarPath);

$navbarPath = 'views/layouts/module-admin/_navbar.php';
$assertMatches($contents[$navbarPath], '/module-admin-navbar/', 'module-admin navbar class', $navbarPath);
$assertMatches($contents[$navbarPath], '/module-admin-navbar-context/', 'navbar context class', $navbarPath);

$icpCssPath = 'web/css/icp/admin.css';
$icpCss = $contents[$icpCssPath];
foreach ([
    'icp-tool-entry-card' => 'tool entry cards',
    'icp-tool-entry-card.is-disabled' => 'disabled tool entry state',
    'icp-ip-query-layout' => 'IP query layout',
    'icp-ip-query-result-panel' => 'IP query result panel',
    'icp-query-result-surface' => 'beian query result surface',
    'infosec-dns-filter-grid' => 'infosec filter grid',
    'infosec-dns-table-wrap' => 'infosec table wrapper',
    'infosec-dns-status-stack' => 'infosec status stack',
    'infosec-dns-empty' => 'infosec empty state',
    'icp-access-log-page' => 'log page scope',
    'icp-access-log-details' => 'log long details',
    'icp-log-long-cell' => 'log long text cell',
] as $needle => $label) {
    $assertMatches($icpCss, '/' . preg_quote($needle, '/') . '/', $label, $icpCssPath);
}
$assertMatches($icpCss, '/@media\s*\(max-width:\s*575\.98px\)/', 'ICP mobile breakpoint', $icpCssPath);
$assertMatches($icpCss, '/infosec-dns-table-wrap[\s\S]*overflow-x\s*:\s*auto/', 'infosec horizontal scroll containment', $icpCssPath);
$assertMatches($icpCss, '/icp-access-log-page\s+\.table-responsive[\s\S]*overflow-x\s*:\s*auto/', 'log horizontal scroll containment', $icpCssPath);
$assertMatches($icpCss, '/icp-log-long-cell[\s\S]*overflow-wrap\s*:\s*anywhere/', 'log long text wrapping', $icpCssPath);

$dashboardPath = 'modules/icp/views/default/index.php';
$dashboard = $contents[$dashboardPath];
foreach (['icp-tool-entry-page', 'icp-tool-entry-grid', 'icp-tool-entry-card', 'is-disabled', 'disabled', 'IP 查询', '备案查询', '暂未接入'] as $needle) {
    $assertMatches($dashboard, '/' . preg_quote($needle, '/') . '/', 'dashboard tool entry ' . $needle, $dashboardPath);
}
$assertMatches($dashboard, '/Url::to\s*\(\s*\$item\[\'url\'\]\s*\)/', 'available tool URL rendering', $dashboardPath);

$ipQueryPath = 'modules/icp/views/tool/ip-query.php';
$ipQuery = $contents[$ipQueryPath];
$assertMatches($ipQuery, '/registerJsFile\s*\(\s*[\'"]@web\/js\/icp\/tools\/ip-query\.js[\'"]\s*,\s*\[[\s\S]*?IcpAsset::class/s', 'IP query script registration', $ipQueryPath);
foreach (['data-icp-ip-query', 'data-role="ranges"', 'data-role="targets"', 'data-role="result"', 'data-role="submit"', 'data-mode="in"', 'data-mode="out"', 'icp-ip-query-layout', 'icp-ip-query-result-panel'] as $needle) {
    $assertMatches($ipQuery, '/' . preg_quote($needle, '/') . '/', 'IP query hook or layout ' . $needle, $ipQueryPath);
}

$beianQueryPath = 'modules/icp/views/tool/icp-query.php';
$beianQuery = $contents[$beianQueryPath];
$assertMatches($beianQuery, '/registerJsFile\s*\(\s*[\'"]@web\/js\/icp\/tools\/icp-query\.js[\'"]\s*,\s*\[[\s\S]*?IcpAsset::class/s', 'beian query script registration', $beianQueryPath);
foreach (['data-icp-icp-query', 'data-search-url', 'data-csrf-param', 'data-csrf-token', 'data-role="domains"', 'data-role="line-count"', 'data-role="notice"', 'data-role="loading"', 'data-role="empty"', 'data-role="result-wrap"', 'data-role="result-body"', 'table-responsive', 'icp-query-result-surface'] as $needle) {
    $assertMatches($beianQuery, '/' . preg_quote($needle, '/') . '/', 'beian query hook or layout ' . $needle, $beianQueryPath);
}

$infosecViewPath = 'modules/icp/views/infosec-dns/index.php';
$infosecView = $contents[$infosecViewPath];
$assertMatches($infosecView, '/registerJsFile\s*\(\s*[\'"]@web\/js\/icp\/infosec-dns\/index\.js[\'"]\s*,\s*\[[\s\S]*?IcpAsset::class/s', 'infosec script registration', $infosecViewPath);
foreach (['data-infosec-dns-page', 'data-batch-status-url', 'data-export-limit', 'data-province-city', 'data-role="select-all"', "'data-role' => 'row-check'", 'data-role="batch-open"', "'data-role' => 'batch-status'", 'data-role="batch-submit"', 'data-role="export-submit"', 'data-role="notice"', 'data-role="plugin-verify"', 'infosec-dns-filter-grid', 'table-responsive infosec-dns-table-wrap', 'infosec-dns-status-stack', 'infosec-dns-empty'] as $needle) {
    $assertMatches($infosecView, '/' . preg_quote($needle, '/') . '/', 'infosec hook or layout ' . $needle, $infosecViewPath);
}

$infosecScriptPath = 'web/js/icp/infosec-dns/index.js';
$infosecScript = $contents[$infosecScriptPath];
foreach (['[data-infosec-dns-page]', '[data-role="select-all"]', '[data-role="row-check"]', '[data-role="batch-status"]', '[data-role="batch-submit"]', '[data-role="batch-open"]', '[data-role="export-submit"]', '[data-role="plugin-verify"]', '__infosecDnsBound', 'X-CSRF-Token', 'textContent', 'fetch'] as $needle) {
    $assertMatches($infosecScript, '/' . preg_quote($needle, '/') . '/', 'infosec JS hook ' . $needle, $infosecScriptPath);
}

$accessLogPath = 'modules/icp/views/system/access-log.php';
$accessLog = $contents[$accessLogPath];
foreach (['IcpAsset::register', 'icp-access-log-page', 'icp-log-filter-grid', 'table-responsive', 'icp-access-log-table', 'icp-log-url-cell', 'icp-log-long-cell', 'icp-access-log-details', 'icp-log-pager', 'date_begin', 'date_end', 'app_id', 'staff_name', 'target_url', 'ip', 'page_size'] as $needle) {
    $assertMatches($accessLog, '/' . preg_quote($needle, '/') . '/', 'access log UI or filter ' . $needle, $accessLogPath);
}

$errorLogPath = 'modules/icp/views/system/error-log.php';
$errorLog = $contents[$errorLogPath];
foreach (['IcpAsset::register', 'icp-access-log-page', 'icp-log-filter-grid', 'table-responsive', 'icp-error-log-table', 'icp-log-url-cell', 'icp-log-long-cell', 'icp-access-log-details', 'icp-log-pager', 'date_begin', 'date_end', 'app_name', 'request_uri', 'content', 'ip', 'page_size'] as $needle) {
    $assertMatches($errorLog, '/' . preg_quote($needle, '/') . '/', 'error log UI or filter ' . $needle, $errorLogPath);
}

$rbacStaffPath = 'modules/home/views/rbac/staff/index.php';
$rbacStaff = $contents[$rbacStaffPath];
foreach (['admin-filter-toolbar', 'admin-table-container', 'rbac-admin-table', 'admin-long-text-cell', 'admin-status-badge', 'data-staff-status-submit'] as $needle) {
    $assertMatches($rbacStaff, '/' . preg_quote($needle, '/') . '/', 'RBAC staff inherited UI ' . $needle, $rbacStaffPath);
}

$rbacStaffFormPath = 'modules/home/views/rbac/staff/form.php';
$rbacStaffForm = $contents[$rbacStaffFormPath];
foreach (['rbac-staff-form-card', 'rbac-staff-form', 'admin-form-check-list', 'rbac-staff-check-list', 'staff-dept-id'] as $needle) {
    $assertMatches($rbacStaffForm, '/' . preg_quote($needle, '/') . '/', 'RBAC staff form inherited UI ' . $needle, $rbacStaffFormPath);
}

$rbacAuthPath = 'modules/home/views/rbac/auth/index.php';
$rbacAuth = $contents[$rbacAuthPath];
foreach (['rbac-auth-card', 'rbac-auth-permission-card', 'data-role-url', 'data-actions-url', 'data-save-url', 'auth-save-button'] as $needle) {
    $assertMatches($rbacAuth, '/' . preg_quote($needle, '/') . '/', 'RBAC auth inherited UI or hook ' . $needle, $rbacAuthPath);
}

$rbacTreePath = 'modules/home/views/rbac/_tree.php';
$rbacTree = $contents[$rbacTreePath];
foreach (['rbac-tree', 'rbac-tree-level', 'rbac-tree-node', 'rbac-tree-node__actions', 'admin-empty-state'] as $needle) {
    $assertMatches($rbacTree, '/' . preg_quote($needle, '/') . '/', 'RBAC tree inherited UI ' . $needle, $rbacTreePath);
}

$clickableOldRbacPattern = '/(?:href|action)\s*=\s*["\'][^"\']*\/home\/(?:icp\/)?rbac\b|Url::to\s*\(\s*\[\s*["\']\/home\/(?:icp\/)?rbac\//';
foreach ([
    'modules/home/views/rbac/staff/index.php',
    'modules/home/views/rbac/staff/form.php',
    'modules/home/views/rbac/auth/index.php',
    'modules/home/views/rbac/_tree.php',
] as $rbacViewPath) {
    $assertPathNotMatches($rbacViewPath, $clickableOldRbacPattern, 'hardcoded clickable legacy RBAC URL');
}

echo "ICP admin UI static checks passed.\n";
