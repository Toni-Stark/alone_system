<?php

$root = dirname(__DIR__, 2);

$fail = static function (string $message): void {
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
};

$read = static function (string $relativePath) use ($root, $fail): string {
    $path = $root . '/' . $relativePath;
    if (!is_file($path)) {
        $fail('Missing ICP beian query static check target: ' . $relativePath);
    }

    $contents = file_get_contents($path);
    if (!is_string($contents)) {
        $fail('Unable to read ICP beian query static check target: ' . $relativePath);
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

$assertSame = static function ($expected, $actual, string $message) use ($fail): void {
    if ($expected === $actual) {
        return;
    }

    $fail($message . ' Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
};

$assertContains = static function (array $haystack, string $needle, string $message) use ($fail): void {
    if (in_array($needle, $haystack, true)) {
        return;
    }

    $fail($message . ' Missing ' . $needle . ' in ' . var_export($haystack, true));
};

$findByLabel = static function (array $items, string $label) use (&$findByLabel): ?array {
    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }
        if (($item['label'] ?? null) === $label) {
            return $item;
        }
        if (!empty($item['items']) && is_array($item['items'])) {
            $found = $findByLabel($item['items'], $label);
            if ($found !== null) {
                return $found;
            }
        }
    }

    return null;
};

$assertNoLegacyAdminMenuReferences = static function (array $scanRoots) use ($root, $fail, $lineOfOffset): void {
    $legacyFileBasename = 'admin-menu' . '.php';
    $patterns = [
        '/config\/admin-menu\.php|admin-menu\.php|@app\/config\/admin-menu\.php/' => 'legacy admin menu config reference',
    ];
    $patterns['/adminMenu' . 'Config/'] = 'legacy admin menu config helper';

    foreach ($scanRoots as $relativeRoot) {
        $absoluteRoot = $root . '/' . $relativeRoot;
        if (!is_dir($absoluteRoot)) {
            continue;
        }

        $directory = new RecursiveDirectoryIterator($absoluteRoot, FilesystemIterator::SKIP_DOTS);
        $filter = new RecursiveCallbackFilterIterator(
            $directory,
            static function (SplFileInfo $current): bool {
                if (!$current->isDir()) {
                    return true;
                }

                return !in_array($current->getBasename(), ['vendor', 'runtime', 'web/assets'], true);
            }
        );

        foreach (new RecursiveIteratorIterator($filter) as $file) {
            if (!$file instanceof SplFileInfo || !$file->isFile()) {
                continue;
            }

            $path = $file->getPathname();
            $relativePath = ltrim(str_replace($root, '', $path), '/');
            if ($file->getBasename() === $legacyFileBasename) {
                $fail('Forbidden legacy admin menu config file found in ' . $relativePath);
            }

            $contents = file_get_contents($path);
            if (!is_string($contents)) {
                continue;
            }

            foreach ($patterns as $pattern => $label) {
                if (preg_match($pattern, $contents, $matches, PREG_OFFSET_CAPTURE) !== 1) {
                    continue;
                }

                $fail(sprintf(
                    'Forbidden %s found in %s:%d',
                    $label,
                    $relativePath,
                    $lineOfOffset($contents, (int)$matches[0][1])
                ));
            }
        }
    }
};

$targets = [
    'common/services/menu/AppMenuService.php',
    'modules/icp/controllers/ToolController.php',
    'modules/icp/views/tool/icp-query.php',
    'web/js/icp/tools/icp-query.js',
];

$contents = [];
foreach ($targets as $target) {
    $contents[$target] = $read($target);
}

$assertNoLegacyAdminMenuReferences(['config', 'common', 'modules', 'views', 'scripts']);

require_once $root . '/common/services/menu/AppMenuService.php';
$icpItems = \app\common\services\menu\AppMenuService::moduleItems('icp');
if (!is_array($icpItems)) {
    $fail('AppMenuService::moduleItems("icp") must be an array.');
}

$toolGroup = $findByLabel($icpItems, '工具集合');
if ($toolGroup === null) {
    $fail('AppMenuService must contain ICP 工具集合 menu group.');
}

$beianItem = $findByLabel($toolGroup['items'] ?? [], '备案查询');
if ($beianItem === null) {
    $fail('AppMenuService must contain ICP 工具集合 / 备案查询 menu item.');
}

$assertSame('/icp/tool/icp-query', $beianItem['route'][0] ?? null, 'ICP beian query menu route mismatch.');
if (!empty($beianItem['placeholder'])) {
    $fail('ICP beian query menu item must not be placeholder.');
}
$activeRoutes = $beianItem['activeRoutes'] ?? [];
if (!is_array($activeRoutes)) {
    $fail('ICP beian query menu activeRoutes must be an array.');
}
foreach (['icp/tool/icp-query', 'icp/tool/icp-query/*', 'icp/tool/icp-query-search'] as $route) {
    $assertContains($activeRoutes, $route, 'ICP beian query menu activeRoutes mismatch.');
}

$controllerPath = 'modules/icp/controllers/ToolController.php';
$controller = $contents[$controllerPath];
$assertMatches($controller, '/namespace\s+app\\\\modules\\\\icp\\\\controllers\s*;/', 'ICP ToolController namespace', $controllerPath);
$assertMatches($controller, '/class\s+ToolController\s+extends\s+BaseController\b/', 'ToolController BaseController inheritance', $controllerPath);
$assertMatches($controller, '/use\s+app\\\\common\\\\services\\\\icp\\\\IcpBeianQueryService\s*;/', 'IcpBeianQueryService import', $controllerPath);
$assertMatches($controller, '/function\s+actionIcpQuery\s*\([^)]*\)\s*(?::\s*string\s*)?\{/', 'actionIcpQuery page action', $controllerPath);
$assertMatches($controller, '/return\s+\$this->render\s*\(\s*[\'"]icp-query[\'"]\s*\)\s*;/', 'icp-query view render call', $controllerPath);
$assertMatches($controller, '/function\s+actionIcpQuerySearch\s*\([^)]*\)\s*(?::\s*array\s*)?\{/', 'actionIcpQuerySearch JSON action', $controllerPath);
$assertMatches($controller, '/Response::FORMAT_JSON/', 'JSON response format', $controllerPath);
$assertMatches($controller, '/request->isPost/', 'POST-only query action guard', $controllerPath);
$assertMatches($controller, '/json_decode\s*\(/', 'JSON request parsing', $controllerPath);
$assertMatches($controller, '/new\s+IcpBeianQueryService\s*\(/', 'service-layer query delegation', $controllerPath);
$assertMatches($controller, '/CONFIG_MISSING|REQUEST_INVALID|EMPTY_DOMAIN|SERVER_ERROR/', 'stable response codes', $controllerPath);

$viewPath = 'modules/icp/views/tool/icp-query.php';
$view = $contents[$viewPath];
$assertMatches($view, '/\$this->title\s*=\s*[\'"]备案查询[\'"]\s*;/', 'beian query page title', $viewPath);
$assertMatches($view, '/data-icp-icp-query/', 'beian query root data hook', $viewPath);
$assertMatches(
    $view,
    '/registerJsFile\s*\(\s*[\'"]@web\/js\/icp\/tools\/icp-query\.js[\'"]\s*,\s*\[[\s\S]*?IcpAsset::class/s',
    'view registered beian query script with IcpAsset dependency',
    $viewPath
);
$assertMatches($view, '/Url::to\s*\(\s*\[\s*[\'"]\/icp\/tool\/icp-query-search[\'"]\s*\]\s*\)/', 'search route URL helper', $viewPath);
$assertMatches($view, '/(?:Html::textarea\s*\(|<textarea\b[\s\S]*?Html::encode\s*\([\s\S]*?<\/textarea>)/', 'safe textarea markup', $viewPath);
$assertMatches($view, '/Html::encode\s*\(/', 'safe text encoding helper', $viewPath);
$assertMatches($view, '/data-search-url/', 'search URL data attribute', $viewPath);
$assertMatches($view, '/data-csrf-param/', 'CSRF parameter data attribute', $viewPath);
$assertMatches($view, '/data-csrf-token/', 'CSRF token data attribute', $viewPath);
$assertMatches($view, '/(?:data-role[\'"]\s*=>\s*[\'"]domains[\'"]|data-role="domains")/', 'domains textarea role', $viewPath);
$assertMatches($view, '/data-role="result-wrap"/', 'result wrapper role', $viewPath);
$assertMatches($view, '/data-role="result-body"/', 'result body role', $viewPath);
$assertMatches($view, '/table-responsive/', 'responsive result table wrapper', $viewPath);
$assertMatches($view, '/\bcard\b/', 'AdminLTE 3 card layout', $viewPath);
$assertMatches($view, '/\bform-control\b/', 'Bootstrap 4 form control', $viewPath);

$scriptPath = 'web/js/icp/tools/icp-query.js';
$script = $contents[$scriptPath];
$assertMatches($script, '/^\s*\(function\s*\(\)\s*\{[\s\S]*\}\s*\(\)\s*\);\s*$/', 'IIFE wrapper', $scriptPath);
$assertMatches($script, '/querySelector\s*\(\s*[\'"]\[data-icp-icp-query\][\'"]\s*\)/', 'root scoped page lookup', $scriptPath);
$assertMatches($script, '/__icpIcpQueryBound/', 'single initialization guard', $scriptPath);
foreach (['domains', 'submit', 'line-count', 'notice', 'loading', 'empty', 'result-wrap', 'result-body'] as $role) {
    $assertMatches($script, '/root\.querySelector\s*\(\s*[\'"]\[data-role="' . preg_quote($role, '/') . '"\][\'"]\s*\)/', 'root-scoped lookup for ' . $role, $scriptPath);
}
$assertMatches($script, '/value\.split\s*\(\s*\/\\\\r\?\\\\n\//', 'line-oriented textarea parsing', $scriptPath);
$assertMatches($script, '/lineCount\.textContent\s*=/', 'line count text rendering', $scriptPath);
$assertMatches($script, '/notice\.textContent\s*=/', 'notice text rendering', $scriptPath);
$assertMatches($script, '/cell\.textContent\s*=/', 'table cell safe text rendering', $scriptPath);
$assertMatches($script, '/document\.createElement\s*\(\s*[\'"]tr[\'"]\s*\)/', 'DOM row creation', $scriptPath);
$assertMatches($script, '/document\.createElement\s*\(\s*[\'"]td[\'"]\s*\)/', 'DOM cell creation', $scriptPath);
$assertMatches($script, '/getMetaContent\s*\(\s*[\'"]csrf-param[\'"]\s*\)/', 'CSRF parameter meta fallback', $scriptPath);
$assertMatches($script, '/getMetaContent\s*\(\s*[\'"]csrf-token[\'"]\s*\)/', 'CSRF token meta fallback', $scriptPath);
$assertMatches($script, '/X-CSRF-Token/', 'CSRF request header', $scriptPath);
$assertMatches($script, '/fetch\s*\(|\.ajax\s*\(/', 'Ajax query submission', $scriptPath);
$assertMatches($script, '/method\s*:\s*[\'"]POST[\'"]/', 'POST query submission', $scriptPath);
$assertMatches($script, '/Content-Type[\'"]?\s*:\s*[\'"]application\/json[\'"]/', 'JSON request content type', $scriptPath);
$assertMatches($script, '/JSON\.stringify\s*\(/', 'JSON request body', $scriptPath);
$assertMatches($script, '/addEventListener\s*\(\s*[\'"]input[\'"]/', 'input event binding', $scriptPath);
$assertMatches($script, '/addEventListener\s*\(\s*[\'"]click[\'"]/', 'click event binding', $scriptPath);

$forbiddenByFile = [
    $controllerPath => [
        '/cms_v2/i' => 'legacy cms_v2 dependency',
        '/\bcommon_ops\b/i' => 'legacy common_ops dependency',
        '/\bToolsService\b/' => 'legacy ToolsService dependency',
        '/\bStaticAssetsHelper\b/' => 'legacy StaticAssetsHelper dependency',
        '/GlobalUrlService\b/' => 'legacy GlobalUrlService dependency',
        '/curl_|file_get_contents\s*\(\s*https?:\/\//i' => 'direct third-party request in controller',
        '/https?:\/\//i' => 'hard-coded absolute HTTP endpoint in controller',
    ],
    $viewPath => [
        '/cms_v2/i' => 'legacy cms_v2 reference',
        '/\bcommon_ops\b/i' => 'legacy common_ops reference',
        '/GlobalUrlService|StaticAssetsHelper/' => 'legacy static resource helper reference',
        '/\bbox\b/' => 'legacy Bootstrap 3 box layout class',
        '/col-xs-/' => 'legacy Bootstrap 3 col-xs layout class',
        '/<script\b/i' => 'inline script tag',
        '/style\s*=/' => 'inline style attribute',
        '/innerHTML|outerHTML|insertAdjacentHTML/i' => 'HTML output in view',
        '/https?:\/\//i' => 'hard-coded absolute HTTP endpoint in view',
    ],
    $scriptPath => [
        '/cms_v2/i' => 'legacy cms_v2 reference',
        '/\bcommon_ops\b/i' => 'legacy common_ops reference',
        '/\blayer\b/i' => 'legacy layer dependency',
        '/GlobalUrlService|StaticAssetsHelper/' => 'legacy static resource helper reference',
        '/\bbox\b|col-xs-/' => 'legacy Bootstrap 3 layout reference in script',
        '/innerHTML|outerHTML|insertAdjacentHTML/i' => 'HTML output from user-controlled data',
        '/https?:\/\//i' => 'hard-coded absolute HTTP endpoint in script',
    ],
];

foreach ($forbiddenByFile as $relativePath => $patterns) {
    foreach ($patterns as $pattern => $label) {
        $assertNotMatches($contents[$relativePath], $pattern, $label, $relativePath);
    }
}

echo "ICP beian query static checks passed.\n";
