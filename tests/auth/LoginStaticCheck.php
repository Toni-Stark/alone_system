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
$targets = array_merge($loginTargets, $applicationSelectionTargets, [$navbarTarget, $applicationAccessService]);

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
