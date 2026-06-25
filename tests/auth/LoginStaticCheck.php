<?php

$root = dirname(__DIR__, 2);

$fail = static function (string $message): void {
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
};

$loginTargets = [
    'modules/home/views/user/login.php',
    'web/js/auth/login.js',
];

$applicationSelectionTargets = [
    'modules/home/views/default/application.php',
    'modules/home/controllers/DefaultController.php',
    'config/web.php',
];

$navbarTarget = 'views/layouts/module-admin/_navbar.php';
$applicationAccessService = 'common/services/auth/ApplicationAccessService.php';
$paramsTarget = 'config/params.php';
$appServiceTarget = 'common/services/AppService.php';
$appMenuServiceTarget = 'common/services/menu/AppMenuService.php';
$staffBaseControllerTarget = 'common/components/StaffBaseController.php';
$staffControllerTarget = 'modules/home/controllers/rbac/StaffController.php';
$targets = array_merge($loginTargets, $applicationSelectionTargets, [
    $navbarTarget,
    $applicationAccessService,
    $paramsTarget,
    $appServiceTarget,
    $appMenuServiceTarget,
    $staffBaseControllerTarget,
    $staffControllerTarget,
]);

foreach ($targets as $relativePath) {
    $path = $root . '/' . $relativePath;
    if (!is_file($path)) {
        $fail('Missing login static check target: ' . $relativePath);
    }
}

$forbiddenPatterns = [
    '/window\s*\.\s*_captchaCode/i' => 'prototype captcha answer global',
    '/\b(admin123|admin888|123456|12345678|password123)\b/i' => 'fixed prototype password',
    '/\b(user|username|loginName|login_name|account)\s*!==\s*[\'"]admin[\'"]/i' => 'front-end fixed account comparison',
    '/\b(user|username|loginName|login_name|account)\s*={1,3}\s*[\'"]admin[\'"]/i' => 'front-end fixed account assignment/comparison',
    '/\b(password|pwd|pass)\s*!==\s*[\'"][^\'"]{4,}[\'"]/i' => 'front-end fixed password comparison',
    '/\b(password|pwd|pass)\s*={1,3}\s*[\'"](admin123|admin888|123456|12345678|password123)[\'"]/i' => 'front-end fixed password assignment/comparison',
    '/\b(captcha|captchaVal|captchaValue|captchaCode|captchaAnswer|expectedCaptcha|correctCaptcha)\s*!==\s*[\'"][A-Za-z0-9]{4,6}[\'"]/i' => 'front-end fixed captcha comparison',
    '/\b(captchaCode|captchaAnswer|expectedCaptcha|correctCaptcha)\s*={1,3}\s*[\'"][A-Za-z0-9]{4,6}[\'"]/i' => 'front-end captcha answer assignment/comparison',
    '/captchaVal\s*!==/i' => 'prototype captcha comparison variable',
    '/\bmock(Account|User|Captcha)\b/i' => 'mocked login credential logic',
    '/\b(appSecret|app_secret|access_token|refresh_token)\b/i' => 'wechat sensitive field output',
    '/\b(openid|unionid)\b/i' => 'wechat raw identity output',
    '/\bMath\s*\.\s*random\s*\(/i' => 'fake QR random generator',
    '/\b(create|draw|render|generate)(Fake|Mock|Local)?Qr(Code)?\b/i' => 'fake QR generator function',
    '/\b(fake|mock|prototype|local)Qr(Code)?\b/i' => 'fake QR generator naming',
    '/\bqr-(grid|cell)\b/i' => 'fake QR grid markup',
    '/<canvas\b/i' => 'local QR canvas renderer',
];

$assertNoPattern = static function (string $relativePath, string $pattern, string $label) use ($root, $fail): void {
    $contents = file_get_contents($root . '/' . $relativePath);
    if (!is_string($contents)) {
        $fail('Unable to read static check target: ' . $relativePath);
    }

    if (preg_match($pattern, $contents, $matches, PREG_OFFSET_CAPTURE) !== 1) {
        return;
    }

    $line = substr_count(substr($contents, 0, (int)$matches[0][1]), "\n") + 1;
    $fail(sprintf(
        'Forbidden %s found in %s:%d',
        $label,
        $relativePath,
        $line
    ));
};

$assertHasPattern = static function (string $relativePath, string $pattern, string $label) use ($root, $fail): void {
    $contents = file_get_contents($root . '/' . $relativePath);
    if (!is_string($contents)) {
        $fail('Unable to read static check target: ' . $relativePath);
    }

    if (preg_match($pattern, $contents) === 1) {
        return;
    }

    $fail(sprintf(
        'Required %s missing in %s',
        $label,
        $relativePath
    ));
};

foreach ($loginTargets as $relativePath) {
    foreach ($forbiddenPatterns as $pattern => $label) {
        $assertNoPattern($relativePath, $pattern, $label);
    }
}

$assertHasPattern(
    'modules/home/views/user/login.php',
    '/\$wechatOpenAvailable/',
    'server-side wechat-open availability gate'
);
$assertHasPattern(
    'modules/home/views/user/login.php',
    '/data-config-url\s*=\s*["\'][^"\']*wechatOpenConfigAction/',
    'wechat-open config URL data hook'
);
$assertHasPattern(
    'web/js/auth/login.js',
    '/\/home\/user\/wechat-open-config|wechat-open-config/',
    'wechat-open config endpoint usage'
);
$assertHasPattern(
    'web/js/auth/login.js',
    '/window\s*\.\s*WxLogin|new\s+window\s*\.\s*WxLogin|new\s+WxLogin/',
    'official WxLogin invocation'
);
$assertHasPattern(
    'web/js/auth/login.js',
    '/scope\s*:\s*[\'"]snsapi_login[\'"]/',
    'wechat-open snsapi_login scope'
);
$assertHasPattern(
    'web/js/auth/login.js',
    '/state\s*:\s*currentWechatState|state\s*:\s*state/',
    'server generated wechat-open state usage'
);

$applicationViewPatterns = [
    '/switch-application/i' => 'removed switch-application endpoint',
    '/data-app-switch/i' => 'legacy app switch data hook',
    '/\bfetch\s*\(/i' => 'front-end fetch submission on application selection',
    '/\bPOST\b|method\s*=\s*[\'"]?post/i' => 'POST application selection flow',
    '/_app-card\.php/i' => 'legacy application card partial',
    '/views\/layouts\/main\.php/i' => 'legacy global layout reference',
    '/modules\/icp\/views\/layouts\/admin\.php/i' => 'legacy ICP layout reference',
    '/<form\b/i' => 'form submission on application selection',
];

foreach ($applicationViewPatterns as $pattern => $label) {
    $assertNoPattern('modules/home/views/default/application.php', $pattern, $label);
}

$navbarForbiddenPatterns = [
    '/switch-application/i' => 'removed switch-application endpoint in navbar',
    '/data-app-switch/i' => 'legacy app switch data hook in navbar',
    '/\bfetch\s*\(/i' => 'front-end fetch submission in navbar',
    '/\bPOST\b|method\s*=\s*[\'"]?post/i' => 'POST application selection flow in navbar',
    '/<form\b/i' => 'form submission in navbar',
    '/staffAuth->switchApplication\s*\(/' => 'staffAuth switchApplication call in navbar',
    '/params\s*\[\s*[\'"]applications[\'"]\s*\]/' => 'global applications params source in navbar',
];

foreach ($navbarForbiddenPatterns as $pattern => $label) {
    $assertNoPattern($navbarTarget, $pattern, $label);
}

$assertHasPattern(
    $navbarTarget,
    '/available_apps|getApps\s*\(/',
    'server-authorized application source in navbar'
);
$assertHasPattern(
    $navbarTarget,
    '/[\'"]\/?home\/default\/application[\'"]/',
    'application selection page link in navbar'
);

$switchRouteTargets = [
    'modules/home/controllers/DefaultController.php',
    'config/web.php',
];
$switchRoutePatterns = [
    '/switch-application/i' => 'removed switch-application route',
    '/actionSwitchApplication\b/' => 'removed actionSwitchApplication action',
    '/staffAuth->switchApplication\s*\(/' => 'removed staffAuth switchApplication call',
];

foreach ($switchRouteTargets as $relativePath) {
    foreach ($switchRoutePatterns as $pattern => $label) {
        $assertNoPattern($relativePath, $pattern, $label);
    }
}

$assertNoPattern($applicationAccessService, '/\bStaffRole\b/', 'StaffRole dependency in ApplicationAccessService');

$assertHasPattern($appServiceTarget, '/class\s+AppService\b/', 'AppService application source');
$assertHasPattern($appServiceTarget, '/applications\s*\(/', 'AppService applications provider');
$assertHasPattern($paramsTarget, '/applications[\s\S]*module[\s\S]*company[\s\S]*homeUrl[\s\S]*\/company\/inquiry\/index/', 'default Company protected backend application');
$assertHasPattern($appMenuServiceTarget, '/defaultRoute[\s\S]*\/company\/inquiry\/index/', 'Company protected backend default route');
$assertNoPattern($appServiceTarget, '/module[\s\S]*icp|module[\s\S]*isp/', 'default ICP or ISP applications');
$assertHasPattern($appMenuServiceTarget, '/use\s+app\\\\common\\\\services\\\\AppService\s*;/', 'AppService import in AppMenuService');
$assertHasPattern($appMenuServiceTarget, '/AppService::applications\s*\(\s*\)/', 'AppMenuService AppService application source');

foreach ([$appMenuServiceTarget, $applicationAccessService] as $relativePath) {
    $assertNoPattern(
        $relativePath,
        '/Yii::\$app->params\s*\[\s*[\'"]applications[\'"]\s*\]/',
        'direct applications params source'
    );
}

$applicationConfigMigrationTargets = [
    $staffBaseControllerTarget,
    $staffControllerTarget,
];

foreach ($applicationConfigMigrationTargets as $relativePath) {
    $assertHasPattern($relativePath, '/AppMenuService/', 'AppMenuService application source');
    $assertNoPattern(
        $relativePath,
        '/Yii::\$app->params\s*\[\s*[\'"]applications[\'"]\s*\]/',
        'direct applications params source'
    );
    $assertNoPattern($relativePath, '/config\/admin-menu\.php/', 'legacy admin-menu source');
}

$layoutTargets = [
    'modules/home/views/default/application.php',
    'modules/home/controllers/DefaultController.php',
    'config/web.php',
];
$layoutPatterns = [
    '/views\/layouts\/main\.php/i' => 'legacy global layout reference',
    '/modules\/icp\/views\/layouts\/admin\.php/i' => 'legacy ICP layout reference',
];

foreach ($layoutTargets as $relativePath) {
    foreach ($layoutPatterns as $pattern => $label) {
        $assertNoPattern($relativePath, $pattern, $label);
    }
}

echo "Login static check passed.\n";
