<?php

$root = dirname(__DIR__, 2);

$fail = static function (string $message): void {
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
};

$targets = [
    'modules/home/views/user/login.php',
    'web/js/auth/login.js',
];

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

foreach ($targets as $relativePath) {
    $contents = file_get_contents($root . '/' . $relativePath);
    if (!is_string($contents)) {
        $fail('Unable to read login static check target: ' . $relativePath);
    }

    foreach ($forbiddenPatterns as $pattern => $label) {
        if (preg_match($pattern, $contents, $matches, PREG_OFFSET_CAPTURE) !== 1) {
            continue;
        }

        $line = substr_count(substr($contents, 0, (int)$matches[0][1]), "\n") + 1;
        $fail(sprintf(
            'Forbidden %s found in %s:%d',
            $label,
            $relativePath,
            $line
        ));
    }
}

echo "Login static check passed.\n";
