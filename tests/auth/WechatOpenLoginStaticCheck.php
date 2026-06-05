<?php

$root = dirname(__DIR__, 2);

$fail = static function (string $message): void {
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
};

$read = static function (string $relativePath) use ($root, $fail): string {
    $path = $root . '/' . $relativePath;
    if (!is_file($path)) {
        $fail('Missing wechat-open static check target: ' . $relativePath);
    }

    $contents = file_get_contents($path);
    if (!is_string($contents)) {
        $fail('Unable to read wechat-open static check target: ' . $relativePath);
    }

    return $contents;
};

$assertMatches = static function (string $contents, string $pattern, string $label, string $relativePath) use ($fail): void {
    if (preg_match($pattern, $contents) === 1) {
        return;
    }

    $fail(sprintf('Required %s missing in %s', $label, $relativePath));
};

$assertNotMatches = static function (string $contents, string $pattern, string $label, string $relativePath) use ($fail): void {
    if (preg_match($pattern, $contents, $matches, PREG_OFFSET_CAPTURE) !== 1) {
        return;
    }

    $line = substr_count(substr($contents, 0, (int)$matches[0][1]), "\n") + 1;
    $fail(sprintf('Forbidden %s found in %s:%d', $label, $relativePath, $line));
};

$extractBalancedBlock = static function (string $contents, int $openOffset, string $open, string $close) use ($fail): string {
    $length = strlen($contents);
    $depth = 0;
    $quote = null;
    $escape = false;

    for ($i = $openOffset; $i < $length; $i++) {
        $char = $contents[$i];

        if ($quote !== null) {
            if ($escape) {
                $escape = false;
                continue;
            }
            if ($char === '\\') {
                $escape = true;
                continue;
            }
            if ($char === $quote) {
                $quote = null;
            }
            continue;
        }

        if ($char === '"' || $char === "'") {
            $quote = $char;
            continue;
        }

        if ($char === $open) {
            $depth++;
            continue;
        }

        if ($char === $close) {
            $depth--;
            if ($depth === 0) {
                return substr($contents, $openOffset, $i - $openOffset + 1);
            }
        }
    }

    $fail('Unable to extract balanced static check block.');
};

$extractArrayBlock = static function (string $contents, string $arrayKey) use ($extractBalancedBlock, $fail): string {
    if (preg_match('/[\'"]' . preg_quote($arrayKey, '/') . '[\'"]\s*=>\s*\[/i', $contents, $matches, PREG_OFFSET_CAPTURE) !== 1) {
        $fail('Unable to locate array key: ' . $arrayKey);
    }

    $openOffset = strpos($contents, '[', (int)$matches[0][1]);
    if ($openOffset === false) {
        $fail('Unable to locate array opening bracket: ' . $arrayKey);
    }

    return $extractBalancedBlock($contents, $openOffset, '[', ']');
};

$extractMethod = static function (string $contents, string $methodName) use ($extractBalancedBlock, $fail): string {
    if (preg_match('/function\s+' . preg_quote($methodName, '/') . '\s*\(/', $contents, $matches, PREG_OFFSET_CAPTURE) !== 1) {
        $fail('Unable to locate method: ' . $methodName);
    }

    $openOffset = strpos($contents, '{', (int)$matches[0][1]);
    if ($openOffset === false) {
        $fail('Unable to locate method body: ' . $methodName);
    }

    return $extractBalancedBlock($contents, $openOffset, '{', '}');
};

$targets = [
    'config/web.php',
    'config/web-router.php',
    'modules/home/controllers/UserController.php',
    'modules/home/views/user/login.php',
    'modules/home/views/user/profile.php',
    'web/js/auth/login.js',
    'web/js/auth/wechat-bind.js',
];

$contents = [];
foreach ($targets as $target) {
    $contents[$target] = $read($target);
}

$webConfig = $contents['config/web.php'];
$controller = $contents['modules/home/controllers/UserController.php'];
$loginView = $contents['modules/home/views/user/login.php'];
$profileView = $contents['modules/home/views/user/profile.php'];
$loginJs = $contents['web/js/auth/login.js'];
$bindJs = $contents['web/js/auth/wechat-bind.js'];

if (strpos($webConfig, "require __DIR__ . '/web-router.php'") === false || strpos($webConfig, '$webRouterComponents') === false) {
    $fail('config/web.php must consume components from config/web-router.php for wechat-open routes.');
}

$webRouter = require $root . '/config/web-router.php';
$components = is_array($webRouter['components'] ?? null) ? $webRouter['components'] : [];
$guardConfig = is_array($components['globalLoginGuard'] ?? null) ? $components['globalLoginGuard'] : [];
$urlManager = is_array($components['urlManager'] ?? null) ? $components['urlManager'] : [];
$publicRoutes = is_array($guardConfig['publicRoutes'] ?? null) ? $guardConfig['publicRoutes'] : [];
$jsonPublicRoutes = is_array($guardConfig['jsonPublicRoutes'] ?? null) ? $guardConfig['jsonPublicRoutes'] : [];
$urlRules = is_array($urlManager['rules'] ?? null) ? $urlManager['rules'] : null;
if (!is_array($urlRules)) {
    $fail('config/web-router.php must return components.urlManager.rules array.');
}

$requiredPublicRoutes = [
    'home/user/wechat-open-config',
    'home/user/wechat-open-callback',
];
$forbiddenPublicRoutes = [
    'home/user/profile',
    'home/user/wechat-open-bind-config',
    'home/user/wechat-open-bind-callback',
    'home/user/wechat-open-unbind',
];

foreach ($requiredPublicRoutes as $route) {
    if (!in_array($route, $publicRoutes, true)) {
        $fail('Missing public route from config/web-router.php: ' . $route);
    }
}
foreach ($forbiddenPublicRoutes as $route) {
    if (in_array($route, $publicRoutes, true) || in_array($route, $jsonPublicRoutes, true)) {
        $fail('Protected wechat route must not be public: ' . $route);
    }
}

$requiredUrlRules = [
    'home/user/wechat-open-config',
    'home/user/wechat-open-callback',
    'home/user/profile',
    'home/user/wechat-open-bind-config',
    'home/user/wechat-open-bind-callback',
    'home/user/wechat-open-unbind',
];
foreach ($requiredUrlRules as $route) {
    if (($urlRules[$route] ?? null) !== $route) {
        $fail('Missing or changed URL rule from config/web-router.php: ' . $route);
    }
}

$assertNotMatches($controller, '/enableCsrfValidation\s*=\s*false/i', 'CSRF validation disablement in UserController', 'modules/home/controllers/UserController.php');

$behaviors = $extractMethod($controller, 'behaviors');
$assertMatches($behaviors, '/VerbFilter::class/', 'VerbFilter behavior', 'modules/home/controllers/UserController.php');
$assertMatches(
    $behaviors,
    '/[\'"]wechat-open-unbind[\'"]\s*=>\s*\[\s*[\'"]POST[\'"]\s*\]/',
    'wechat-open-unbind POST verb filter',
    'modules/home/controllers/UserController.php'
);

$requiredActions = [
    'actionWechatOpenConfig',
    'actionWechatOpenCallback',
    'actionProfile',
    'actionWechatOpenBindConfig',
    'actionWechatOpenBindCallback',
    'actionWechatOpenUnbind',
];
foreach ($requiredActions as $action) {
    $extractMethod($controller, $action);
}

$loginConfig = $extractMethod($controller, 'actionWechatOpenConfig');
$assertMatches($loginConfig, '/Response::FORMAT_JSON/', 'JSON login config response', 'modules/home/controllers/UserController.php');
$assertMatches($loginConfig, '/isAvailable\s*\(\s*WechatOpenLoginConfig::SCENE_LOGIN\s*\)/', 'login config availability check', 'modules/home/controllers/UserController.php');
$assertMatches($loginConfig, '/createLoginState\s*\(/', 'server-side login state creation', 'modules/home/controllers/UserController.php');
$assertMatches($loginConfig, '/toWxLoginConfig\s*\(\s*WechatOpenLoginConfig::SCENE_LOGIN\s*,\s*\$state\s*\)/', 'WxLogin login payload creation', 'modules/home/controllers/UserController.php');

$loginCallback = $extractMethod($controller, 'actionWechatOpenCallback');
$assertMatches($loginCallback, '/consumeLoginState\s*\(\s*\$state\s*\)/', 'one-time login state consumption', 'modules/home/controllers/UserController.php');
$assertMatches($loginCallback, '/exchangeCode\s*\(\s*\$code\s*,\s*WechatOpenLoginConfig::SCENE_LOGIN\s*\)/', 'wechat login code exchange', 'modules/home/controllers/UserController.php');
$assertMatches($loginCallback, '/findWechatOpenStaff\s*\(/', 'wechat identity binding lookup', 'modules/home/controllers/UserController.php');
$assertMatches($loginCallback, '/loginResolvedStaff\s*\(/', 'existing staffAuth login issuance', 'modules/home/controllers/UserController.php');
$assertNotMatches($loginCallback, '/new\s+Staff\s*\(|save\s*\(/', 'automatic staff creation in login callback', 'modules/home/controllers/UserController.php');

$bindConfig = $extractMethod($controller, 'actionWechatOpenBindConfig');
$assertMatches($bindConfig, '/currentStaff\s*\(\)/', 'authenticated staff requirement for bind config', 'modules/home/controllers/UserController.php');
$assertMatches($bindConfig, '/createBindState\s*\(\s*\(int\)\$staff->uid\s*,\s*\(int\)\$staff->merchant_id\s*\)/', 'bind state tied to current staff', 'modules/home/controllers/UserController.php');
$assertMatches($bindConfig, '/toWxLoginConfig\s*\(\s*WechatOpenLoginConfig::SCENE_BIND\s*,\s*\$state\s*\)/', 'WxLogin bind payload creation', 'modules/home/controllers/UserController.php');

$bindCallback = $extractMethod($controller, 'actionWechatOpenBindCallback');
$assertMatches($bindCallback, '/currentStaff\s*\(\)/', 'authenticated staff requirement for bind callback', 'modules/home/controllers/UserController.php');
$assertMatches($bindCallback, '/consumeBindState\s*\(\s*\$state\s*,\s*\(int\)\$staff->uid\s*,\s*\(int\)\$staff->merchant_id\s*\)/', 'bind callback state and staff match', 'modules/home/controllers/UserController.php');
$assertMatches($bindCallback, '/exchangeCode\s*\(\s*\$code\s*,\s*WechatOpenLoginConfig::SCENE_BIND\s*\)/', 'wechat bind code exchange', 'modules/home/controllers/UserController.php');
$assertMatches($bindCallback, '/bindWechatOpen\s*\(\s*\$staff\s*,/', 'current staff wechat binding', 'modules/home/controllers/UserController.php');
$assertMatches($bindCallback, '/redirect\s*\(\s*\[\s*[\'"]\/home\/user\/profile[\'"]\s*\]\s*\)/', 'bind callback redirects to profile', 'modules/home/controllers/UserController.php');

$unbind = $extractMethod($controller, 'actionWechatOpenUnbind');
$assertMatches($unbind, '/currentStaff\s*\(\)/', 'authenticated staff requirement for unbind', 'modules/home/controllers/UserController.php');
$assertMatches($unbind, '/isAvailable\s*\(\s*WechatOpenLoginConfig::SCENE_BIND\s*\)/', 'unbind availability check', 'modules/home/controllers/UserController.php');
$assertMatches($unbind, '/unbindWechatOpen\s*\(\s*\$staff\s*\)/', 'current staff only unbind operation', 'modules/home/controllers/UserController.php');
$assertNotMatches($unbind, '/request->(?:get|post)\s*\(/', 'request supplied identity in unbind operation', 'modules/home/controllers/UserController.php');

$assertMatches($profileView, '/Html::beginForm\s*\(\s*\$unbindUrl\s*,\s*[\'"]post[\'"]/', 'POST unbind form', 'modules/home/views/user/profile.php');
$assertNotMatches($profileView, '/wechat-open-unbind[^<\n\r]*(?:method\s*=\s*[\'"]?get|data-method\s*=\s*[\'"]?get)/i', 'GET unbind form or link', 'modules/home/views/user/profile.php');
$assertMatches($bindJs, '/confirm\s*\(\s*[\'"]确认解绑微信扫码登录/', 'explicit unbind confirmation', 'web/js/auth/wechat-bind.js');

$frontendSensitivePattern = '/\b(appSecret|app_secret|access_token|refresh_token|openid|unionid)\b/i';
foreach ([
    'modules/home/views/user/login.php' => $loginView,
    'web/js/auth/login.js' => $loginJs,
    'web/js/auth/wechat-bind.js' => $bindJs,
] as $relativePath => $body) {
    $assertNotMatches($body, $frontendSensitivePattern, 'wechat sensitive field in frontend asset', $relativePath);
}

$assertNotMatches($profileView, '/\$bindStatus\s*\[\s*[\'"](openid|unionid)[\'"]\s*\]/i', 'raw wechat identity output in profile', 'modules/home/views/user/profile.php');
$assertNotMatches($profileView, '/\$staff->(?:openid|unionid)\b/i', 'staff raw wechat identity output in profile', 'modules/home/views/user/profile.php');
$assertMatches($profileView, '/masked_openid/', 'masked openid display source', 'modules/home/views/user/profile.php');
$assertMatches($profileView, '/masked_unionid/', 'masked unionid display source', 'modules/home/views/user/profile.php');

$controllerSensitivePattern = '/\b(appSecret|app_secret|access_token|refresh_token)\b/i';
$assertNotMatches($controller, $controllerSensitivePattern, 'wechat token or secret output in UserController', 'modules/home/controllers/UserController.php');
foreach (['wechatOpenLoginFailed', 'wechatOpenBindFailed', 'wechatOpenUnbindResult'] as $method) {
    $methodBody = $extractMethod($controller, $method);
    $assertNotMatches($methodBody, '/[\'"](openid|unionid|access_token|refresh_token|appSecret|app_secret)[\'"]\s*=>/i', 'raw wechat identity or token response key', 'modules/home/controllers/UserController.php');
    $assertNotMatches($methodBody, '/get(?:Openid|Unionid)\s*\(/', 'raw wechat identity included in browser-facing helper', 'modules/home/controllers/UserController.php');
}

$assertMatches($loginView, '/\$wechatOpenAvailable/', 'server-side wechat login availability gate', 'modules/home/views/user/login.php');
$assertMatches($loginView, '/data-config-url\s*=\s*["\'][^"\']*wechatOpenConfigAction/', 'login config URL hook', 'modules/home/views/user/login.php');
$assertMatches($loginJs, '/\/home\/user\/wechat-open-config|wechat-open-config/', 'login config endpoint request', 'web/js/auth/login.js');
$assertMatches($loginJs, '/new\s+window\s*\.\s*WxLogin|new\s+WxLogin/', 'official WxLogin rendering', 'web/js/auth/login.js');
$assertMatches($loginJs, '/scope\s*:\s*[\'"]snsapi_login[\'"]/', 'snsapi_login scope', 'web/js/auth/login.js');
$assertMatches($loginJs, '/state\s*:\s*currentWechatState|state\s*:\s*state/', 'server generated state passed to WxLogin', 'web/js/auth/login.js');

$fakeQrPattern = '/\bMath\s*\.\s*random\s*\(|\b(create|draw|render|generate)(Fake|Mock|Local)?Qr(Code)?\b|\b(fake|mock|prototype|local)Qr(Code)?\b|\bqr-(grid|cell)\b|<canvas\b/i';
foreach ([
    'modules/home/views/user/login.php' => $loginView,
    'web/js/auth/login.js' => $loginJs,
] as $relativePath => $body) {
    $assertNotMatches($body, $fakeQrPattern, 'fake QR core generation logic', $relativePath);
}

echo "Wechat open login static check passed.\n";
