<?php

$root = dirname(__DIR__, 2);

$fail = static function (string $message): void {
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
};

$read = static function (string $relativePath) use ($root, $fail): string {
    $path = $root . '/' . $relativePath;
    if (!is_file($path)) {
        $fail('Missing ICP IP query static check target: ' . $relativePath);
    }

    $contents = file_get_contents($path);
    if (!is_string($contents)) {
        $fail('Unable to read ICP IP query static check target: ' . $relativePath);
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
    'modules/icp/views/tool/ip-query.php',
    'web/js/icp/tools/ip-query.js',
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

$ipQueryItem = $findByLabel($toolGroup['items'] ?? [], 'IP 查询');
if ($ipQueryItem === null) {
    $fail('AppMenuService must contain ICP 工具集合 / IP 查询 menu item.');
}

$assertSame('/icp/tool/ip-query', $ipQueryItem['route'][0] ?? null, 'ICP IP query menu route mismatch.');
if (!empty($ipQueryItem['placeholder'])) {
    $fail('ICP IP query menu item must not be placeholder.');
}
$assertSame(
    ['icp/tool/ip-query', 'icp/tool/ip-query/*'],
    $ipQueryItem['activeRoutes'] ?? null,
    'ICP IP query menu activeRoutes mismatch.'
);

$controllerPath = 'modules/icp/controllers/ToolController.php';
$controller = $contents[$controllerPath];
$assertMatches($controller, '/namespace\s+app\\\\modules\\\\icp\\\\controllers\s*;/', 'ICP ToolController namespace', $controllerPath);
$assertMatches($controller, '/class\s+ToolController\s+extends\s+BaseController\b/', 'ToolController BaseController inheritance', $controllerPath);
$assertMatches($controller, '/function\s+actionIpQuery\s*\([^)]*\)\s*(?::\s*string\s*)?\{/', 'actionIpQuery method', $controllerPath);
$assertMatches($controller, '/return\s+\$this->render\s*\(\s*[\'"]ip-query[\'"]\s*\)\s*;/', 'ip-query view render call', $controllerPath);

$controllerForbidden = [
    '/cms_v2/i' => 'legacy cms_v2 dependency',
    '/\bToolsService\b/' => 'legacy ToolsService dependency',
    '/\bStaticAssetsHelper\b/' => 'legacy StaticAssetsHelper dependency',
    '/GlobalUrlService::buildWwwStaticUrl|GlobalUrlService\b/' => 'legacy GlobalUrlService dependency',
    '/\bcommon_ops\b/i' => 'legacy common_ops dependency',
];
foreach ($controllerForbidden as $pattern => $label) {
    $assertNotMatches($controller, $pattern, $label, $controllerPath);
}

if (preg_match('/function\s+actionIpQuery\s*\([^)]*\)[^{]*\{(?P<body>[\s\S]*?)^\s*\}\s*(?:public|private|protected)\s+function/sm', $controller, $matches) !== 1) {
    $fail('Unable to isolate actionIpQuery body in ' . $controllerPath);
}
$assertNotMatches(
    $matches['body'],
    '/request->(?:post|bodyParams)|\$_POST\b|isPost/i',
    'POST handling in IP query page action',
    $controllerPath
);

$viewPath = 'modules/icp/views/tool/ip-query.php';
$view = $contents[$viewPath];
$assertMatches($view, '/\$this->title\s*=\s*[\'"]IP 查询[\'"]\s*;/', 'IP query page title', $viewPath);
$assertMatches($view, '/data-icp-ip-query/', 'IP query root data hook', $viewPath);
$assertMatches(
    $view,
    '/registerJsFile\s*\(\s*[\'"]@web\/js\/icp\/tools\/ip-query\.js[\'"]\s*,\s*\[[\s\S]*?IcpAsset::class/s',
    'view registered IP query script with IcpAsset dependency',
    $viewPath
);
foreach (['ranges', 'targets', 'result'] as $role) {
    $assertMatches(
        $view,
        '/(?:[\'"]data-role[\'"]\s*=>\s*[\'"]' . preg_quote($role, '/') . '[\'"]|data-role="' . preg_quote($role, '/') . '")/',
        'textarea data-role ' . $role,
        $viewPath
    );
}
$assertMatches($view, '/(?:[\'"]readonly[\'"]\s*=>\s*true|\breadonly\b)/', 'readonly result textarea', $viewPath);
$assertMatches($view, '/data-mode\s*=\s*[\'"]in[\'"]/', 'in-range action button', $viewPath);
$assertMatches($view, '/data-mode\s*=\s*[\'"]out[\'"]/', 'out-of-range action button', $viewPath);

$legacyViewPatterns = [
    '/cms_v2/i' => 'legacy cms_v2 reference',
    '/\bcommon_ops\b/i' => 'legacy common_ops reference',
    '/GlobalUrlService::buildWwwStaticUrl|GlobalUrlService\b/' => 'legacy GlobalUrlService reference',
    '/\bStaticAssetsHelper\b/' => 'legacy StaticAssetsHelper reference',
    '/\bbox\b/' => 'legacy Bootstrap 3 box layout class',
    '/col-xs-/' => 'legacy Bootstrap 3 col-xs layout class',
    '/style\s*=/' => 'inline style attribute',
    '/<script\b/i' => 'inline script tag',
];
foreach ($legacyViewPatterns as $pattern => $label) {
    $assertNotMatches($view, $pattern, $label, $viewPath);
}

$scriptPath = 'web/js/icp/tools/ip-query.js';
$script = $contents[$scriptPath];
$assertMatches($script, '/^\s*\(function\s*\(\)\s*\{[\s\S]*\}\s*\(\)\s*\);\s*$/', 'IIFE wrapper', $scriptPath);
$assertMatches($script, '/querySelector\s*\(\s*[\'"]\[data-icp-ip-query\][\'"]\s*\)/', 'root scoped page lookup', $scriptPath);
$assertMatches($script, '/root\.querySelector\s*\(\s*[\'"]\[data-role="ranges"\][\'"]\s*\)/', 'root-scoped ranges lookup', $scriptPath);
$assertMatches($script, '/root\.querySelector\s*\(\s*[\'"]\[data-role="targets"\][\'"]\s*\)/', 'root-scoped targets lookup', $scriptPath);
$assertMatches($script, '/root\.querySelector\s*\(\s*[\'"]\[data-role="result"\][\'"]\s*\)/', 'root-scoped result lookup', $scriptPath);
$assertMatches($script, '/root\.querySelectorAll\s*\(\s*[\'"]\[data-mode\][\'"]\s*\)/', 'root-scoped action lookup', $scriptPath);
$assertMatches($script, '/__icpIpQueryBound/', 'single initialization guard', $scriptPath);
$assertMatches($script, '/addEventListener\s*\(\s*[\'"]click[\'"]/', 'click event binding', $scriptPath);
$assertMatches($script, '/function\s+ipToNumber\s*\(/', 'IPv4 number conversion function', $scriptPath);
$assertMatches($script, '/split\s*\(\s*[\'"]\.[\'"]\s*\)/', 'IPv4 dot split', $scriptPath);
$assertMatches($script, '/parts\.length\s*!==\s*4/', 'IPv4 four-part validation', $scriptPath);
$assertMatches($script, '/\\\\d\{1,3\}/', 'IPv4 decimal segment validation', $scriptPath);
$assertMatches($script, '/part\s*<\s*0\s*\|\|\s*part\s*>\s*255/', 'IPv4 segment 0..255 validation', $scriptPath);
$assertMatches($script, '/total\s*=\s*\(total\s*\*\s*256\)\s*\+\s*part/', 'unsigned-safe IPv4 numeric accumulation', $scriptPath);
$assertMatches($script, '/indexOf\s*\(\s*[\'"]:[\'"]\s*\)\s*!==\s*-1/', 'IPv6 colon skip', $scriptPath);
$assertMatches($script, '/Math\.min\s*\(\s*start\s*,\s*end\s*\)[\s\S]*Math\.max\s*\(\s*start\s*,\s*end\s*\)/', 'reverse range normalization', $scriptPath);
$assertMatches($script, '/value\.split\s*\(\s*\/\\\\r\?\\\\n\//', 'line-oriented textarea parsing', $scriptPath);
$assertMatches($script, '/mode\s*===\s*[\'"]in[\'"]\s*\?\s*matched\s*:\s*!matched/', 'in and out filter modes', $scriptPath);
$assertMatches($script, '/resultInput\.value\s*=\s*selected\.join\s*\(\s*[\'"]\\\\n[\'"]\s*\)/', 'textarea value result output', $scriptPath);
$assertMatches($script, '/alertBox\.textContent\s*=/', 'text-only alert output', $scriptPath);

$legacyScriptPatterns = [
    '/cms_v2/i' => 'legacy cms_v2 reference',
    '/\bcommon_ops\b/i' => 'legacy common_ops reference',
    '/GlobalUrlService|StaticAssetsHelper/' => 'legacy static resource helper reference',
    '/\b(fetch|XMLHttpRequest)\s*\(|\.ajax\s*\(/i' => 'network request in local IP query script',
    '/innerHTML|outerHTML|insertAdjacentHTML/i' => 'HTML output from user-controlled data',
    '/\bparseInt\s*\(/' => 'loose IPv4 parsing via parseInt',
    '/<<|>>>|>>|\|\s*0/' => 'signed or bitwise IPv4 numeric conversion',
    '/col-xs-|\bbox\b/' => 'legacy layout reference in script',
];
foreach ($legacyScriptPatterns as $pattern => $label) {
    $assertNotMatches($script, $pattern, $label, $scriptPath);
}

echo "ICP IP query static checks passed.\n";
