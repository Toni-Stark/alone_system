<?php

$root = dirname(__DIR__, 2);

$failures = [];

$fail = static function (string $relativePath, string $message) use (&$failures): void {
    $failures[] = $relativePath . ' - ' . $message;
};

$read = static function (string $relativePath) use ($root, $fail): string {
    $path = $root . '/' . $relativePath;
    if (!is_file($path)) {
        $fail($relativePath, 'file is missing');
        return '';
    }

    $contents = file_get_contents($path);
    if (!is_string($contents)) {
        $fail($relativePath, 'file cannot be read');
        return '';
    }

    return $contents;
};

$lineOf = static function (string $contents, int $offset): int {
    return substr_count(substr($contents, 0, $offset), "\n") + 1;
};

$assertMatches = static function (string $relativePath, string $contents, string $pattern, string $label) use ($fail): void {
    if ($contents === '' || preg_match($pattern, $contents) !== 1) {
        $fail($relativePath, 'missing ' . $label);
    }
};

$assertNotMatches = static function (string $relativePath, string $contents, string $pattern, string $label) use ($fail, $lineOf): void {
    if ($contents === '' || preg_match($pattern, $contents, $matches, PREG_OFFSET_CAPTURE) !== 1) {
        return;
    }

    $fail($relativePath, 'forbidden ' . $label . ' at line ' . $lineOf($contents, (int)$matches[0][1]));
};

$assertContainsInOrder = static function (string $relativePath, string $contents, array $needles, string $label) use ($fail): void {
    $offset = 0;
    foreach ($needles as $needle) {
        $nextOffset = strpos($contents, $needle, $offset);
        if ($contents === '' || $nextOffset === false) {
            $fail($relativePath, 'missing ordered sequence for ' . $label . ': ' . $needle);
            return;
        }

        $offset = $nextOffset + strlen($needle);
    }
};

$extractBalancedBlock = static function (string $relativePath, string $contents, int $openOffset, string $open, string $close) use ($fail): string {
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

    $fail($relativePath, 'unable to extract balanced block');
    return '';
};

$extractMethod = static function (string $relativePath, string $contents, string $methodName) use ($extractBalancedBlock, $fail): string {
    if ($contents === '' || preg_match('/function\s+' . preg_quote($methodName, '/') . '\s*\(/', $contents, $matches, PREG_OFFSET_CAPTURE) !== 1) {
        $fail($relativePath, 'missing method ' . $methodName);
        return '';
    }

    $openOffset = strpos($contents, '{', (int)$matches[0][1]);
    if ($openOffset === false) {
        $fail($relativePath, 'missing method body for ' . $methodName);
        return '';
    }

    return $extractBalancedBlock($relativePath, $contents, $openOffset, '{', '}');
};

$targets = [
    'migrations/m260529_000600_create_app_log_tables.php',
    'common/models/applog/AppAccessLog.php',
    'common/models/applog/AppErrLogs.php',
    'common/services/applog/AppLogService.php',
    'common/components/StaffBaseController.php',
    'modules/home/controllers/DefaultController.php',
    'controllers/SiteController.php',
];

$contents = [];
foreach ($targets as $target) {
    $contents[$target] = $read($target);
}

$migrationPath = 'migrations/m260529_000600_create_app_log_tables.php';
$migration = $contents[$migrationPath];
$migrationRules = [
    '/class\s+m260529_000600_create_app_log_tables\s+extends\s+Migration/' => 'migration class',
    '/function\s+safeUp\s*\(/' => 'safeUp method',
    '/function\s+safeDown\s*\(/' => 'safeDown method',
    '/tableExists\s*\(\s*[\'"]\{\{%app_access_log\}\}[\'"]\s*\)/' => 'app_access_log existence check',
    '/tableExists\s*\(\s*[\'"]\{\{%app_err_logs\}\}[\'"]\s*\)/' => 'app_err_logs existence check',
    '/createTable\s*\(\s*[\'"]\{\{%app_access_log\}\}[\'"]/' => 'app_access_log table creation',
    '/createTable\s*\(\s*[\'"]\{\{%app_err_logs\}\}[\'"]/' => 'app_err_logs table creation',
    '/idx_access_staff_time/' => 'access staff/time index',
    '/idx_access_app_time/' => 'access app/time index',
    '/idx_access_merchant_time/' => 'access merchant/time index',
    '/idx_err_app_time/' => 'error app/time index',
    '/idx_err_merchant_time/' => 'error merchant/time index',
    '/utf8mb4_unicode_ci/' => 'utf8mb4 table options',
    '/getTableSchema\s*\(/' => 'schema based table check',
];
foreach ($migrationRules as $pattern => $label) {
    $assertMatches($migrationPath, $migration, $pattern, $label);
}

$modelRules = [
    'common/models/applog/AppAccessLog.php' => [
        '/namespace\s+app\\\\common\\\\models\\\\applog\s*;/' => 'applog namespace',
        '/class\s+AppAccessLog\s+extends\s+ActiveRecord/' => 'AppAccessLog ActiveRecord class',
        '/return\s+[\'"]\{\{%app_access_log\}\}[\'"]\s*;/' => 'app_access_log tableName',
        '/query_params.*max[\'"]?\s*=>\s*10000/s' => 'query_params max length 10000',
        '/referer_url|target_url|staff_name|created_time/' => 'access log fields',
        '/function\s+attributeLabels\s*\(/' => 'attribute labels',
    ],
    'common/models/applog/AppErrLogs.php' => [
        '/namespace\s+app\\\\common\\\\models\\\\applog\s*;/' => 'applog namespace',
        '/class\s+AppErrLogs\s+extends\s+ActiveRecord/' => 'AppErrLogs ActiveRecord class',
        '/return\s+[\'"]\{\{%app_err_logs\}\}[\'"]\s*;/' => 'app_err_logs tableName',
        '/content.*max[\'"]?\s*=>\s*5000/s' => 'content max length 5000',
        '/request_uri|referer|cookies|created_time/' => 'error log fields',
        '/function\s+attributeLabels\s*\(/' => 'attribute labels',
    ],
];

foreach ($modelRules as $path => $rules) {
    foreach ($rules as $pattern => $label) {
        $assertMatches($path, $contents[$path], $pattern, $label);
    }
    $assertNotMatches($path, $contents[$path], '/cms_db/i', 'legacy cms_db connection reference');
    $assertNotMatches($path, $contents[$path], '/function\s+getDb\s*\(/i', 'custom getDb override');
    $assertNotMatches($path, $contents[$path], '/Yii::\$app->get\s*\(\s*[\'"]cms_db[\'"]\s*\)/i', 'Yii cms_db lookup');
}

$servicePath = 'common/services/applog/AppLogService.php';
$service = $contents[$servicePath];
$serviceRules = [
    '/class\s+AppLogService\b/' => 'AppLogService class',
    '/use\s+app\\\\common\\\\models\\\\applog\\\\AppAccessLog\s*;/' => 'AppAccessLog model import',
    '/use\s+app\\\\common\\\\models\\\\applog\\\\AppErrLogs\s*;/' => 'AppErrLogs model import',
    '/public\s+static\s+function\s+addStaffAccessLog\s*\(/' => 'addStaffAccessLog public method',
    '/public\s+static\s+function\s+addErrLog\s*\(/' => 'addErrLog public method',
    '/public\s+static\s+function\s+addExceptionLog\s*\(/' => 'addExceptionLog public method',
    '/FILTERED/' => 'sensitive value replacement marker',
    '/SENSITIVE_KEYWORDS[\s\S]*(password|passwd|pwd)[\s\S]*token[\s\S]*(secret|key)[\s\S]*cookie[\s\S]*(captcha|verify_code)[\s\S]*(signature|sign)[\s\S]*csrf/' => 'sensitive keyword list',
    '/filterSensitive\s*\(/' => 'recursive sensitive filtering',
    '/filterSensitiveText\s*\(/' => 'sensitive text filtering',
    '/truncate\s*\(/' => 'field truncation',
    '/stableJson\s*\(|json_encode\s*\(/' => 'stable JSON formatting',
    '/shouldIgnore\s*\(/' => 'ignore route logic',
    '/IGNORE_ROUTES|IGNORE_PATTERNS/' => 'ignore route definitions',
    '/catch\s*\(\s*Throwable\s+\$[a-zA-Z_][a-zA-Z0-9_]*\s*\)/' => 'Throwable exception protection',
    '/save\s*\(\s*false\s*\)/' => 'silent model save',
    '/getQueryParams\s*\(|getBodyParams\s*\(|\$_GET|\$_POST/' => 'GET and POST collection',
    '/cookiesJson\s*\(/' => 'cookie summary handling',
];
foreach ($serviceRules as $pattern => $label) {
    $assertMatches($servicePath, $service, $pattern, $label);
}

$addStaffAccessLog = $extractMethod($servicePath, $service, 'addStaffAccessLog');
$assertMatches($servicePath, $addStaffAccessLog, '/new\s+AppAccessLog\s*\(/', 'access log model instantiation');
$assertMatches($servicePath, $addStaffAccessLog, '/shouldIgnore\s*\(/', 'access log ignore guard');
$assertMatches($servicePath, $addStaffAccessLog, '/paramsJson\s*\(/', 'access log parameter formatting');
$assertMatches($servicePath, $addStaffAccessLog, '/save\s*\(\s*false\s*\)/', 'access log silent save');

$addErrLog = $extractMethod($servicePath, $service, 'addErrLog');
$assertMatches($servicePath, $addErrLog, '/new\s+AppErrLogs\s*\(/', 'error log model instantiation');
$assertMatches($servicePath, $addErrLog, '/formatErrContent\s*\(/', 'error content formatting');
$assertMatches($servicePath, $addErrLog, '/cookiesJson\s*\(/', 'error cookie filtering');
$assertMatches($servicePath, $addErrLog, '/save\s*\(\s*false\s*\)/', 'error log silent save');

$staffBasePath = 'common/components/StaffBaseController.php';
$staffBase = $contents[$staffBasePath];
$staffBeforeAction = $extractMethod($staffBasePath, $staffBase, 'beforeAction');
$assertMatches($staffBasePath, $staffBase, '/use\s+app\\\\common\\\\services\\\\applog\\\\AppLogService\s*;/', 'AppLogService import');
$assertMatches($staffBasePath, $staffBeforeAction, '/currentStaffIdentity\s*\(/', 'authenticated identity gate before access logging');
$assertMatches($staffBasePath, $staffBeforeAction, '/canAccessRequiredApp\s*\(/', 'application permission gate before access logging');
$assertMatches($staffBasePath, $staffBeforeAction, '/canAccessCurrentAction\s*\(/', 'RBAC permission gate before access logging');
$assertContainsInOrder($staffBasePath, $staffBeforeAction, [
    'exposeModuleContextToView',
    'parent::beforeAction',
    'AppLogService::addStaffAccessLog',
    'return $parentAllowed',
], 'access log after successful parent beforeAction');

if (substr_count($staffBeforeAction, 'addStaffAccessLog') !== 1) {
    $fail($staffBasePath, 'expected exactly one addStaffAccessLog call in beforeAction');
}

$homePath = 'modules/home/controllers/DefaultController.php';
$homeController = $contents[$homePath];
$homeActionError = $extractMethod($homePath, $homeController, 'actionError');
$homeRecordExceptionLog = $extractMethod($homePath, $homeController, 'recordExceptionLog');
$assertMatches($homePath, $homeController, '/use\s+app\\\\common\\\\services\\\\applog\\\\AppLogService\s*;/', 'AppLogService import');
$assertContainsInOrder($homePath, $homeActionError, [
    'Yii::$app->errorHandler->exception',
    'recordExceptionLog',
    'render',
], 'home error logging before rendering');
$assertMatches($homePath, $homeRecordExceptionLog, '/AppLogService::addExceptionLog\s*\(\s*\$exception\s*,\s*[\'"]home[\'"]\s*\)/', 'home addExceptionLog call');
$assertMatches($homePath, $homeRecordExceptionLog, '/catch\s*\(\s*Throwable\s+\$[a-zA-Z_][a-zA-Z0-9_]*\s*\)/', 'home logging exception guard');
$assertMatches($homePath, $homeController, '/resolveErrorName\s*\(/', 'existing error name resolver');
$assertMatches($homePath, $homeController, '/resolveErrorMessage\s*\(/', 'existing error message resolver');

$sitePath = 'controllers/SiteController.php';
$siteController = $contents[$sitePath];
$siteActionError = $extractMethod($sitePath, $siteController, 'actionError');
$siteRecordExceptionLog = $extractMethod($sitePath, $siteController, 'recordExceptionLog');
$assertMatches($sitePath, $siteController, '/use\s+app\\\\common\\\\services\\\\applog\\\\AppLogService\s*;/', 'AppLogService import');
$assertContainsInOrder($sitePath, $siteActionError, [
    'Yii::$app->errorHandler->exception',
    'recordExceptionLog',
    'Response::FORMAT_HTML',
    'render',
], 'site error logging before HTML rendering');
$assertMatches($sitePath, $siteRecordExceptionLog, '/AppLogService::addExceptionLog\s*\(\s*\$exception\s*,\s*[\'"]site[\'"]\s*\)/', 'site addExceptionLog call');
$assertMatches($sitePath, $siteRecordExceptionLog, '/catch\s*\(\s*Throwable\s+\$[a-zA-Z_][a-zA-Z0-9_]*\s*\)/', 'site logging exception guard');

if ($failures !== []) {
    fwrite(STDERR, "App log static check failed:\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, '- ' . $failure . "\n");
    }
    exit(1);
}

echo "App log static check passed.\n";
