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
    'common/services/applog/AppLogQueryService.php',
    'common/services/backend/BackendRequestContextService.php',
    'modules/icp/controllers/SystemController.php',
    'modules/icp/views/system/access-log.php',
    'modules/icp/views/system/error-log.php',
    'common/services/menu/AppMenuService.php',
    'web/css/icp/admin.css',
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

$queryServicePath = 'common/services/applog/AppLogQueryService.php';
$queryService = $contents[$queryServicePath];
$queryServiceRules = [
    '/class\s+AppLogQueryService\b/' => 'AppLogQueryService class',
    '/use\s+app\\\\common\\\\models\\\\applog\\\\AppAccessLog\s*;/' => 'AppAccessLog query model import',
    '/use\s+app\\\\common\\\\models\\\\applog\\\\AppErrLogs\s*;/' => 'AppErrLogs query model import',
    '/public\s+function\s+buildAccessLogQuery\s*\(/' => 'access log query builder',
    '/public\s+function\s+buildErrorLogQuery\s*\(/' => 'error log query builder',
    '/AppAccessLog::find\s*\(/' => 'access log model query',
    '/AppErrLogs::find\s*\(/' => 'error log model query',
    '/merchant_id/' => 'merchant boundary filter',
    '/created_time/' => 'created_time range filter',
    '/orderBy\s*\(\s*\[\s*[\'"]id[\'"]\s*=>\s*SORT_DESC\s*\]\s*\)/' => 'newest first ordering',
];
foreach ($queryServiceRules as $pattern => $label) {
    $assertMatches($queryServicePath, $queryService, $pattern, $label);
}
$assertMatches($queryServicePath, $queryService, '/return\s+max\s*\(\s*0\s*,\s*\$merchantId\s*\)\s*;/', 'merchant_id 0 remains queryable');
$assertNotMatches($queryServicePath, $queryService, '/merchantId\s*>\s*0\s*\?\s*\$merchantId\s*:\s*-1/', 'merchant_id 0 converted to impossible value');
$assertNotMatches($queryServicePath, $queryService, '/DEFAULT_RANGE_DAYS|defaultDateRange\s*\(/', 'hidden default date range for log lists');

$systemControllerPath = 'modules/icp/controllers/SystemController.php';
$systemController = $contents[$systemControllerPath];
$systemControllerRules = [
    '/class\s+SystemController\s+extends\s+BaseController/' => 'SystemController BaseController inheritance',
    '/use\s+app\\\\common\\\\services\\\\applog\\\\AppLogQueryService\s*;/' => 'AppLogQueryService import',
    '/use\s+app\\\\common\\\\services\\\\backend\\\\BackendRequestContextService\s*;/' => 'BackendRequestContextService import',
    '/use\s+yii\\\\data\\\\ActiveDataProvider\s*;/' => 'ActiveDataProvider import',
    '/function\s+verbs\s*\(/' => 'verbs method',
    '/[\'"]access-log[\'"]\s*=>\s*\[\s*[\'"]GET[\'"]\s*\]/' => 'access-log GET verb',
    '/[\'"]error-log[\'"]\s*=>\s*\[\s*[\'"]GET[\'"]\s*\]/' => 'error-log GET verb',
    '/public\s+function\s+actionAccessLog\s*\(\s*\)\s*:\s*string/' => 'actionAccessLog action',
    '/public\s+function\s+actionErrorLog\s*\(\s*\)\s*:\s*string/' => 'actionErrorLog action',
    '/new\s+BackendRequestContextService\s*\(/' => 'BackendRequestContextService usage',
    '/buildAccessLogQuery\s*\(\s*\$filters\s*,\s*\$merchantContext\[[\'"]merchant_id[\'"]\]\s*\)/' => 'access log query service call',
    '/buildErrorLogQuery\s*\(\s*\$filters\s*,\s*\$merchantContext\[[\'"]merchant_id[\'"]\]\s*\)/' => 'error log query service call',
    '/new\s+ActiveDataProvider\s*\(/' => 'ActiveDataProvider usage',
    '/[\'"]pageSizeParam[\'"]\s*=>\s*[\'"]page_size[\'"]/' => 'page_size pagination parameter',
    '/render\s*\(\s*[\'"]access-log[\'"]/' => 'access log view render',
    '/render\s*\(\s*[\'"]error-log[\'"]/' => 'error log view render',
    '/[\'"]dataProvider[\'"]\s*=>\s*\$dataProvider[\s\S]*[\'"]pagination[\'"]\s*=>\s*\$dataProvider->pagination[\s\S]*[\'"]filters[\'"]\s*=>\s*\$filters[\s\S]*[\'"]merchantContext[\'"]\s*=>\s*\$merchantContext[\s\S]*[\'"]pageSizeOptions[\'"]\s*=>\s*\$contextService->pageSizeOptions\s*\(/' => 'required view parameters',
];
foreach ($systemControllerRules as $pattern => $label) {
    $assertMatches($systemControllerPath, $systemController, $pattern, $label);
}
$assertNotMatches($systemControllerPath, $systemController, '/private\s+function\s+(requestParams|merchantContext|staffIdentity|pageSize|positiveInteger)\s*\(/', 'duplicated backend context private method');

$accessLogAction = $extractMethod($systemControllerPath, $systemController, 'actionAccessLog');
$assertContainsInOrder($systemControllerPath, $accessLogAction, [
    'requestParams',
    'merchantContext',
    'pageSize',
    'buildAccessLogQuery',
    'render',
], 'access log action query and render flow');

$errorLogAction = $extractMethod($systemControllerPath, $systemController, 'actionErrorLog');
$assertContainsInOrder($systemControllerPath, $errorLogAction, [
    'requestParams',
    'merchantContext',
    'pageSize',
    'buildErrorLogQuery',
    'render',
], 'error log action query and render flow');

$backendContextPath = 'common/services/backend/BackendRequestContextService.php';
$backendContext = $contents[$backendContextPath];
$backendContextRules = [
    '/class\s+BackendRequestContextService\b/' => 'BackendRequestContextService class',
    '/public\s+const\s+DEFAULT_PAGE_SIZE\s*=\s*20\s*;/' => 'default page_size 20',
    '/public\s+const\s+MAX_PAGE_SIZE\s*=\s*100\s*;/' => 'MAX_PAGE_SIZE 100',
    '/public\s+function\s+requestParams\s*\(\s*\)\s*:\s*array/' => 'requestParams method',
    '/public\s+function\s+merchantContext\s*\(/' => 'merchantContext method',
    '/public\s+function\s+staffIdentity\s*\(\s*\)\s*:\s*\?StaffIdentity/' => 'staffIdentity method',
    '/public\s+function\s+pageSize\s*\(/' => 'pageSize method',
    '/public\s+function\s+pageSizeOptions\s*\(\s*\)\s*:\s*array/' => 'pageSizeOptions method',
    '/canSelectMerchant\s*\(/' => 'super admin merchant selection via identity',
    '/min\s*\(\s*\$pageSize\s*,\s*self::MAX_PAGE_SIZE\s*\)/' => 'page_size capped at MAX_PAGE_SIZE',
];
foreach ($backendContextRules as $pattern => $label) {
    $assertMatches($backendContextPath, $backendContext, $pattern, $label);
}

$appMenuServicePath = 'common/services/menu/AppMenuService.php';
$appMenuService = $contents[$appMenuServicePath];
$appMenuRules = [
    '/class\s+AppMenuService\b/' => 'AppMenuService class',
    '/public\s+static\s+function\s+config\s*\(\s*\)\s*:\s*array/' => 'AppMenuService config method',
    '/[\'"]label[\'"]\s*=>\s*[\'"]访问日志[\'"][\s\S]*[\'"]route[\'"]\s*=>\s*\[\s*[\'"]\/icp\/system\/access-log[\'"]\s*\][\s\S]*[\'"]icp\/system\/access-log[\'"]/' => 'access log menu route',
    '/[\'"]label[\'"]\s*=>\s*[\'"]错误日志[\'"][\s\S]*[\'"]route[\'"]\s*=>\s*\[\s*[\'"]\/icp\/system\/error-log[\'"]\s*\][\s\S]*[\'"]icp\/system\/error-log[\'"]/' => 'error log menu route',
];
foreach ($appMenuRules as $pattern => $label) {
    $assertMatches($appMenuServicePath, $appMenuService, $pattern, $label);
}
$assertNotMatches($appMenuServicePath, $appMenuService, '/[\'"]label[\'"]\s*=>\s*[\'"]登录日志[\'"]/', 'login log placeholder menu item');

$viewRules = [
    'modules/icp/views/system/access-log.php' => [
        '/use\s+app\\\\assets\\\\IcpAsset\s*;/' => 'IcpAsset import',
        '/use\s+yii\\\\helpers\\\\Html\s*;/' => 'Html helper import',
        '/use\s+yii\\\\widgets\\\\LinkPager\s*;/' => 'LinkPager import',
        '/use\s+app\\\\common\\\\services\\\\menu\\\\AppMenuService\s*;/' => 'AppMenuService import',
        '/IcpAsset::register\s*\(\s*\$this\s*\)/' => 'IcpAsset registration',
        '/Url::to\s*\(\s*\[\s*[\'"]\/icp\/system\/access-log[\'"]\s*\]\s*\)/' => 'access log route URL',
        '/Html::beginForm\s*\(\s*\$indexUrl\s*,\s*[\'"]get[\'"](?:\s*,\s*\[[^\)]*\])?\s*\)/s' => 'GET filter form',
        '/Html::encode\s*\(/' => 'HTML output encoding',
        '/table-responsive/' => 'responsive table wrapper',
        '/icp-access-log-filter-card[\s\S]*icp-access-log-list-card/' => 'log card classes',
        '/icp-access-log-table/' => 'log table class',
        '/icp-log-empty/' => 'log empty class',
        '/icp-log-page-summary[\s\S]*icp-log-pager/' => 'log pagination classes',
        '/LinkPager::widget\s*\(/' => 'pagination widget',
        '/details/' => 'long text details disclosure',
        '/date_begin[\s\S]*date_end[\s\S]*app_id[\s\S]*staff_name[\s\S]*target_url[\s\S]*ip[\s\S]*page_size/' => 'access log filter fields',
        '/AppMenuService::applications\s*\(\s*\)/' => 'application label config source',
        '/Html::dropDownList\s*\(\s*[\'"]app_id[\'"][\s\S]*\$applicationOptions/' => 'application label dropdown filter',
        '/displayApplication/' => 'application label display helper',
        '/query_params[\s\S]*ua[\s\S]*note/' => 'access log long text fields',
    ],
    'modules/icp/views/system/error-log.php' => [
        '/use\s+app\\\\assets\\\\IcpAsset\s*;/' => 'IcpAsset import',
        '/use\s+yii\\\\helpers\\\\Html\s*;/' => 'Html helper import',
        '/use\s+yii\\\\widgets\\\\LinkPager\s*;/' => 'LinkPager import',
        '/use\s+app\\\\common\\\\services\\\\menu\\\\AppMenuService\s*;/' => 'AppMenuService import',
        '/IcpAsset::register\s*\(\s*\$this\s*\)/' => 'IcpAsset registration',
        '/Url::to\s*\(\s*\[\s*[\'"]\/icp\/system\/error-log[\'"]\s*\]\s*\)/' => 'error log route URL',
        '/Html::beginForm\s*\(\s*\$indexUrl\s*,\s*[\'"]get[\'"](?:\s*,\s*\[[^\)]*\])?\s*\)/s' => 'GET filter form',
        '/Html::encode\s*\(/' => 'HTML output encoding',
        '/table-responsive/' => 'responsive table wrapper',
        '/icp-access-log-filter-card[\s\S]*icp-access-log-list-card/' => 'log card classes',
        '/icp-access-log-table[\s\S]*icp-error-log-table/' => 'error log table classes',
        '/icp-log-empty/' => 'log empty class',
        '/icp-log-page-summary[\s\S]*icp-log-pager/' => 'log pagination classes',
        '/LinkPager::widget\s*\(/' => 'pagination widget',
        '/details/' => 'long text details disclosure',
        '/date_begin[\s\S]*date_end[\s\S]*app_name[\s\S]*request_uri[\s\S]*content[\s\S]*ip[\s\S]*page_size/' => 'error log filter fields',
        '/AppMenuService::applications\s*\(\s*\)/' => 'application label config source',
        '/displayApplication/' => 'application label display helper',
        '/content[\s\S]*ua[\s\S]*cookies/' => 'error log long text fields',
    ],
];
foreach ($viewRules as $path => $rules) {
    foreach ($rules as $pattern => $label) {
        $assertMatches($path, $contents[$path], $pattern, $label);
    }
    $assertNotMatches($path, $contents[$path], '/access-log-merchant-id|error-log-merchant-id|商户 ID|<th[^>]*>\s*<\?=\s*Html::encode\s*\([\'"]商户[\'"]\)/', 'merchant id filter or table column');
    $assertNotMatches($path, $contents[$path], '/access-log-staff-id|员工 ID|\$model->staff_id/', 'staff id filter or table value');
    $assertNotMatches($path, $contents[$path], '/Yii::\$app->params\[[\'"]applications[\'"]\]/', 'direct params applications source');
    $assertNotMatches($path, $contents[$path], '/<script\b/i', 'inline script tag');
    $assertNotMatches($path, $contents[$path], '/style\s*=/i', 'inline style attribute');
}

$cssPath = 'web/css/icp/admin.css';
$css = $contents[$cssPath];
$cssRules = [
    '/\.icp-log-filter-grid\b/' => 'log filter grid CSS class',
    '/\.icp-log-long-cell\b/' => 'icp-log-long-cell CSS class',
    '/\.icp-log-empty\b/' => 'log empty CSS class',
    '/\.icp-log-page-summary\b/' => 'log page summary CSS class',
    '/\.icp-log-pager\b/' => 'log pager CSS class',
    '/\.icp-error-log-table\b/' => 'error log table CSS class',
    '/\.icp-access-log-details-body\b/' => 'log details body CSS class',
    '/overflow-wrap\s*:\s*anywhere/' => 'long text wrapping',
];
foreach ($cssRules as $pattern => $label) {
    $assertMatches($cssPath, $css, $pattern, $label);
}

if ($failures !== []) {
    fwrite(STDERR, "App log static check failed:\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, '- ' . $failure . "\n");
    }
    exit(1);
}

echo "App log static check passed.\n";
