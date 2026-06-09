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
    if ($contents !== '' && preg_match($pattern, $contents) === 1) {
        return;
    }

    $fail($relativePath, 'missing ' . $label);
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

$assertArrayContains = static function (string $relativePath, array $haystack, string $needle, string $label) use ($fail): void {
    if (in_array($needle, $haystack, true)) {
        return;
    }

    $fail($relativePath, 'missing ' . $label . ': ' . $needle);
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

$findByLabel = static function (array $items, string $label) use (&$findByLabel): ?array {
    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }
        if (($item['label'] ?? null) === $label) {
            return $item;
        }
        if (isset($item['items']) && is_array($item['items'])) {
            $found = $findByLabel($item['items'], $label);
            if ($found !== null) {
                return $found;
            }
        }
    }

    return null;
};

$assertNoLegacyAdminMenuReferences = static function (array $scanRoots) use ($root, $fail, $lineOf): void {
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
                $fail($relativePath, 'forbidden legacy admin menu config file');
            }

            $contents = file_get_contents($path);
            if (!is_string($contents)) {
                continue;
            }

            foreach ($patterns as $pattern => $label) {
                if (preg_match($pattern, $contents, $matches, PREG_OFFSET_CAPTURE) !== 1) {
                    continue;
                }

                $fail($relativePath, 'forbidden ' . $label . ' at line ' . $lineOf($contents, (int)$matches[0][1]));
            }
        }
    }
};

$targets = [
    'migrations/m260529_000700_create_infosec_dns_table.php',
    'migrations/m260604_000900_create_isp_merchant_table.php',
    'common/models/infosec/InfosecDns.php',
    'common/models/isp/IspMerchant.php',
    'config/web-router.php',
    'common/services/infosec/InfosecDnsStatus.php',
    'common/services/infosec/InfosecDnsPayloadService.php',
    'common/services/infosec/InfosecDnsApiAuthService.php',
    'common/services/infosec/InfosecDnsReceiveService.php',
    'common/services/infosec/InfosecDnsQueryService.php',
    'common/services/infosec/InfosecDnsResultSyncService.php',
    'common/services/infosec/InfosecDnsExportService.php',
    'common/services/infosec/InfosecDnsAuditHelperService.php',
    'common/services/backend/BackendRequestContextService.php',
    'common/services/plugin/ChromePlugService.php',
    'common/services/upload/QiniuUploadTokenService.php',
    'common/services/infosec/fixture/InfosecDnsFixtureDatasetService.php',
    'common/services/infosec/fixture/InfosecDnsFixtureHttpClient.php',
    'common/services/infosec/fixture/InfosecDnsFixtureReportService.php',
    'modules/api/controllers/InfosecController.php',
    'modules/home/controllers/icp/UploadController.php',
    'modules/icp/controllers/BaseController.php',
    'modules/icp/controllers/InfosecDnsController.php',
    'modules/icp/views/infosec-dns/index.php',
    'modules/icp/views/infosec-dns/verify-iframe.php',
    'web/js/icp/infosec-dns/index.js',
    'web/css/icp/admin.css',
    'config/web.php',
    'config/params.php',
    'config/params-local.php',
    'environments/dev/config/params-local.php',
    'environments/test/config/params-local.php',
    'common/components/GlobalLoginGuard.php',
    'common/services/menu/AppMenuService.php',
    'commands/InfosecDnsFixtureController.php',
    'migrations/m260529_000800_seed_infosec_dns_rbac_actions.php',
    'migrations/m260606_000200_seed_infosec_dns_screenshot_rbac_action.php',
];

$contents = [];
foreach ($targets as $target) {
    $contents[$target] = $read($target);
}

$assertNoLegacyAdminMenuReferences(['config', 'common', 'modules', 'views', 'scripts']);

$forbiddenLegacyPatterns = [
    '/cms_v2/i' => 'legacy cms_v2 runtime dependency',
    '/cms_db/i' => 'legacy cms_db connection reference',
    '/Yii::\$app->get\s*\(\s*[\'"]cms_db[\'"]\s*\)/i' => 'Yii cms_db lookup',
];
foreach ($contents as $path => $body) {
    if ($path === 'tests/infosec/InfosecDnsStaticCheck.php') {
        continue;
    }
    foreach ($forbiddenLegacyPatterns as $pattern => $label) {
        $assertNotMatches($path, $body, $pattern, $label);
    }
}

$forbiddenPluginServiceNames = [
    'InfosecDnsPluginSignatureService',
    'InfosecDnsPluginTaskService',
    'InfosecDnsPluginResultService',
];
foreach ($forbiddenPluginServiceNames as $className) {
    $servicePath = 'common/services/infosec/' . $className . '.php';
    if (is_file($root . '/' . $servicePath)) {
        $fail($servicePath, 'forbidden split plugin service class file');
    }

    foreach ($contents as $path => $body) {
        $assertNotMatches($path, $body, '/' . preg_quote($className, '/') . '/', 'split plugin service reference ' . $className);
    }
}

$migrationPath = 'migrations/m260529_000700_create_infosec_dns_table.php';
$migration = $contents[$migrationPath];
$migrationRules = [
    '/class\s+m260529_000700_create_infosec_dns_table\s+extends\s+Migration/' => 'infosec DNS migration class',
    '/createTable\s*\(\s*\$this->tableName\s*,/' => 'infosec_dns table creation',
    '/\{\{%infosec_dns\}\}/' => 'current project infosec_dns table name',
    '/tableExists\s*\(\s*\$this->tableName\s*\)/' => 'safeUp table existence guard',
    '/isInfosecDnsTableOwnedByMigration\s*\(\s*\)/' => 'safeDown ownership guard',
    '/dropTable\s*\(\s*\$this->tableName\s*\)/' => 'guarded safeDown drop',
    '/merchant_id[\s\S]*third_id[\s\S]*batch_no[\s\S]*filter_status[\s\S]*image_status/' => 'core infosec DNS fields',
    '/uk_infosec_dns_merchant_third/' => 'merchant scoped third_id unique index',
    '/idx_infosec_dns_status/' => 'status sync index',
    '/idx_infosec_dns_filter_export/' => 'filter/export list index',
    '/idx_infosec_dns_batch/' => 'batch filter index',
    '/utf8mb4_unicode_ci/' => 'utf8mb4 table option',
    '/getTableSchema\s*\(/' => 'schema based ownership check',
];
foreach ($migrationRules as $pattern => $label) {
    $assertMatches($migrationPath, $migration, $pattern, $label);
}

$apiMerchantMigrationPath = 'migrations/m260604_000900_create_isp_merchant_table.php';
$apiMerchantMigration = $contents[$apiMerchantMigrationPath];
$apiMerchantMigrationRules = [
    '/class\s+m260604_000900_create_isp_merchant_table\s+extends\s+Migration/' => 'ISP merchant migration class',
    '/\{\{%isp_merchant\}\}/' => 'isp_merchant table name',
    '/merchant_id[\s\S]*merchant_name[\s\S]*app_key[\s\S]*secret[\s\S]*status[\s\S]*allow_fixture_state_fields[\s\S]*note[\s\S]*created_time[\s\S]*updated_time/' => 'ISP merchant credential fields',
    '/createIndex\s*\(\s*[\'"]uk_isp_merchant_app_key[\'"]\s*,\s*\$this->tableName\s*,\s*[\'"]app_key[\'"]\s*,\s*true\s*\)/' => 'unique app_key index',
    '/tableExists\s*\(\s*\$this->tableName\s*\)/' => 'safeUp table existence guard',
    '/isIspMerchantTableOwnedByMigration\s*\(\s*\)/' => 'safeDown ownership guard',
    '/dropTable\s*\(\s*\$this->tableName\s*\)/' => 'guarded safeDown drop',
    '/utf8mb4_unicode_ci/' => 'utf8mb4 table option',
];
foreach ($apiMerchantMigrationRules as $pattern => $label) {
    $assertMatches($apiMerchantMigrationPath, $apiMerchantMigration, $pattern, $label);
}

$modelPath = 'common/models/infosec/InfosecDns.php';
$model = $contents[$modelPath];
$modelRules = [
    '/namespace\s+app\\\\common\\\\models\\\\infosec\s*;/' => 'infosec model namespace',
    '/class\s+InfosecDns\s+extends\s+ActiveRecord/' => 'InfosecDns ActiveRecord class',
    '/return\s+[\'"]\{\{%infosec_dns\}\}[\'"]\s*;/' => 'default db tableName',
    '/InfosecDnsStatus::FILTER_PENDING/' => 'default pending filter status',
    '/InfosecDnsStatus::IMAGE_PENDING/' => 'default pending image status',
    '/InfosecDnsStatus::STATUS_NORMAL/' => 'default normal business status',
    '/unique[\s\S]*targetAttribute[\s\S]*merchant_id[\s\S]*third_id/' => 'merchant scoped third_id uniqueness rule',
    '/findByMerchantThirdId\s*\(/' => 'merchant scoped duplicate lookup',
    '/findNormalByMerchant\s*\(/' => 'merchant scoped normal query helper',
    '/validateIpOrDomain\s*\(/' => 'IP or domain validation',
];
foreach ($modelRules as $pattern => $label) {
    $assertMatches($modelPath, $model, $pattern, $label);
}
$assertNotMatches($modelPath, $model, '/function\s+getDb\s*\(/i', 'custom getDb override');

$apiMerchantModelPath = 'common/models/isp/IspMerchant.php';
$apiMerchantModel = $contents[$apiMerchantModelPath];
$apiMerchantModelRules = [
    '/namespace\s+app\\\\common\\\\models\\\\isp\s*;/' => 'ISP merchant model namespace',
    '/class\s+IspMerchant\s+extends\s+ActiveRecord/' => 'IspMerchant ActiveRecord class',
    '/return\s+[\'"]\{\{%isp_merchant\}\}[\'"]\s*;/' => 'isp_merchant tableName',
    '/STATUS_DISABLED\s*=\s*0/' => 'disabled merchant status',
    '/STATUS_ENABLED\s*=\s*1/' => 'enabled merchant status',
    '/merchant_id[\s\S]*merchant_name[\s\S]*app_key[\s\S]*secret[\s\S]*status[\s\S]*allow_fixture_state_fields/' => 'merchant credential attributes',
    '/unique[\s\S]*app_key/' => 'unique app_key validation',
    '/findByAppKey\s*\(/' => 'app_key lookup helper',
    '/isEnabled\s*\(/' => 'enabled status helper',
    '/toAuthClient\s*\(/' => 'auth client context mapper',
];
foreach ($apiMerchantModelRules as $pattern => $label) {
    $assertMatches($apiMerchantModelPath, $apiMerchantModel, $pattern, $label);
}
$assertNotMatches($apiMerchantModelPath, $apiMerchantModel, '/function\s+getDb\s*\(/i', 'custom getDb override');

$statusPath = 'common/services/infosec/InfosecDnsStatus.php';
$status = $contents[$statusPath];
$statusRules = [
    '/class\s+InfosecDnsStatus\b/' => 'InfosecDnsStatus class',
    '/FILTER_PENDING\s*=\s*-20/' => 'legacy pending filter status value',
    '/FILTER_ROBOT_PENDING\s*=\s*-10/' => 'legacy robot pending status value',
    '/FILTER_FAILED\s*=\s*0/' => 'failed filter status value',
    '/FILTER_HANDLED\s*=\s*1/' => 'handled filter status value',
    '/IMAGE_SUCCESS\s*=\s*1/' => 'successful image status value',
    '/STATUS_NORMAL\s*=\s*1/' => 'normal business status value',
    '/filterStatusMap\s*\(/' => 'filter status map',
    '/exportStatusMap\s*\(/' => 'export status map',
    '/statusOptions\s*\(/' => 'status options',
];
foreach ($statusRules as $pattern => $label) {
    $assertMatches($statusPath, $status, $pattern, $label);
}

$payloadPath = 'common/services/infosec/InfosecDnsPayloadService.php';
$payload = $contents[$payloadPath];
$payloadRules = [
    '/FIELD_ALIASES[\s\S]*third_id[\s\S]*domain_list[\s\S]*note/' => 'payload field whitelist and aliases',
    '/FIXTURE_STATE_FIELD_ALIASES[\s\S]*is_export[\s\S]*filter_status[\s\S]*status/' => 'fixture state field aliases',
    '/STRING_LIMITS[\s\S]*batch_no[\s\S]*domain_list[\s\S]*note/' => 'payload length limits',
    '/normalize\s*\([^)]*\$payload[^)]*\$merchantId[^)]*\$fixtureMode\s*=\s*false/' => 'merchant scoped payload normalization with default non-fixture mode',
    '/normalizeItem\s*\([^)]*\$item[^)]*\$merchantId[^)]*\$index\s*=\s*0[^)]*\$fixtureMode\s*=\s*false/' => 'item normalization defaults to non-fixture mode',
    '/merchantId\s*<=\s*0/' => 'merchant context requirement',
    '/array_key_exists\s*\(\s*[\'"]data[\'"]/' => 'legacy data parameter support',
    '/filter_var\s*\([^)]*FILTER_VALIDATE_IP/' => 'IP validation',
    '/if\s*\(\s*\$fixtureMode\s*\)\s*\{[\s\S]*FIXTURE_STATE_FIELD_ALIASES/' => 'fixture mode gates state field parsing',
    '/isAllowedFixtureState\s*\(/' => 'fixture state enum validation',
    '/exportStatusOptions\s*\(\)[\s\S]*filterStatusOptions\s*\(\)[\s\S]*statusOptions\s*\(\)/' => 'fixture state enum whitelists',
    '/AppLogService::filterSensitive/' => 'payload error sensitive filtering',
];
foreach ($payloadRules as $pattern => $label) {
    $assertMatches($payloadPath, $payload, $pattern, $label);
}
$fieldAliasesOffset = strpos($payload, 'private const FIELD_ALIASES');
$fieldAliasesBlock = '';
if ($fieldAliasesOffset === false) {
    $fail($payloadPath, 'missing FIELD_ALIASES block');
} else {
    $fieldAliasesOpenOffset = strpos($payload, '[', $fieldAliasesOffset);
    if ($fieldAliasesOpenOffset === false) {
        $fail($payloadPath, 'missing FIELD_ALIASES array body');
    } else {
        $fieldAliasesBlock = $extractBalancedBlock($payloadPath, $payload, $fieldAliasesOpenOffset, '[', ']');
    }
}
$assertNotMatches($payloadPath, $fieldAliasesBlock, '/[\'"]is_export[\'"]|[\'"]filter_status[\'"]|[\'"]status[\'"]/', 'fixture state fields in default payload aliases');
$assertMatches($payloadPath, $fieldAliasesBlock, '/[\'"]audit_image_url[\'"]\s*=>\s*\[[^\]]*[\'"]upload_img[\'"][^\]]*[\'"]uploadImg[\'"][^\]]*[\'"]upload_image[\'"][^\]]*[\'"]uploadImage[\'"][^\]]*[\'"]audit_image_url[\'"]/s', 'upload_img screenshot aliases before legacy image aliases');
$assertNotMatches($payloadPath, $payload, '/setAttributes\s*\(\s*\$data\s*,\s*null\s*\)/', 'unsafe mass assignment');

$authPath = 'common/services/infosec/InfosecDnsApiAuthService.php';
$auth = $contents[$authPath];
$authRules = [
    '/class\s+InfosecDnsApiAuthService\b/' => 'API auth service class',
    '/use\s+app\\\\common\\\\models\\\\isp\\\\IspMerchant\s*;/' => 'independent merchant credential model dependency',
    '/app_key[\s\S]*timestamp[\s\S]*nonce[\s\S]*sign/' => 'signature input fields',
    '/hash_hmac\s*\(\s*[\'"]sha256[\'"]/' => 'HMAC-SHA256 signature',
    '/hash_equals\s*\(/' => 'constant time signature comparison',
    '/NONCE_CACHE_PREFIX|cache->add|localNonces/' => 'nonce replay protection',
    '/merchant_id/' => 'trusted merchant context from credential source',
    '/secret/' => 'client secret lookup',
    '/allow_fixture_state_fields/' => 'fixture state fields auth context flag',
    '/IspMerchant::findByAppKey\s*\(\s*\$appKey\s*\)/' => 'isp_merchant app_key lookup',
    '/AppLogService::filterSensitive/' => 'auth log sensitive filtering',
    '/baseString\s*\(/' => 'canonical signature base string',
];
foreach ($authRules as $pattern => $label) {
    $assertMatches($authPath, $auth, $pattern, $label);
}
$assertNotMatches($authPath, $auth, '/configuredClient\s*\(/', 'environment client fallback');
$assertNotMatches($authPath, $auth, '/infosecApi[\s\S]*clients|params\[[\'"]infosecApi[\'"]\][\s\S]*clients/', 'infosecApi clients credential source');
$authBaseString = $extractMethod($authPath, $auth, 'baseString');
$assertNotMatches($authPath, $authBaseString, '/allow_fixture_state_fields/', 'fixture state flag in signature base string');
$authClientMethod = $extractMethod($authPath, $auth, 'client');
$assertMatches($authPath, $authClientMethod, '/return\s+\$this->merchantClient\s*\(\s*\$appKey\s*\)\s*;/', 'client only uses merchant credential table');
$assertNotMatches($authPath, $authClientMethod, '/configuredClient|Yii::\$app->params/', 'client environment fallback');
$authAuthenticate = $extractMethod($authPath, $auth, 'authenticate');
$assertNotMatches($authPath, $authAuthenticate, '/\$params\s*\[[\'"]merchant_id[\'"]\]/', 'request body merchant_id as trusted auth source');

$receivePath = 'common/services/infosec/InfosecDnsReceiveService.php';
$receive = $contents[$receivePath];
$receiveRules = [
    '/receive\s*\([^)]*\$payload[^)]*\$merchantId[^)]*\$allowFixtureStateFields\s*=\s*false/' => 'receive defaults to non-fixture state parsing',
    '/receiveWithAuth\s*\(/' => 'receive with auth context entry',
    '/allow_fixture_state_fields/' => 'receive auth fixture state capability',
    '/payloadService->normalize\s*\([^;]*\$allowFixtureStateFields/' => 'receive passes fixture mode into payload normalization',
    '/saveItem\s*\([^;]*\$allowFixtureStateFields/' => 'receive passes fixture mode into save whitelist',
    '/findByMerchantThirdId\s*\(/' => 'merchant scoped duplicate lookup',
    '/DUPLICATE/' => 'duplicate idempotent result code',
    '/allowedSaveFields\s*\([^)]*\$includeFixtureStateFields\s*=\s*false/' => 'save whitelist defaults to excluding fixture state fields',
    '/fixtureStateSaveFields\s*\(/' => 'fixture state save whitelist helper',
    '/array_merge\s*\(\s*\$fields\s*,\s*\$this->fixtureStateSaveFields\s*\(\s*\)\s*\)/' => 'fixture state fields only merged when authorized',
    '/uk_infosec_dns_merchant_third/' => 'unique index conflict context',
    '/filterSensitive/' => 'sensitive log filtering',
];
foreach ($receiveRules as $pattern => $label) {
    $assertMatches($receivePath, $receive, $pattern, $label);
}
$receiveSaveItem = $extractMethod($receivePath, $receive, 'saveItem');
$assertContainsInOrder($receivePath, $receiveSaveItem, [
    'findByMerchantThirdId',
    'duplicateResult',
    'new InfosecDns',
], 'duplicate record returns before create path');
$assertMatches($receivePath, $receiveSaveItem, '/array_key_exists\s*\(\s*[\'"]audit_image_url[\'"]\s*,\s*\$data\s*\)\s*&&\s*\$data\[[\'"]audit_image_url[\'"]\]\s*!==\s*[\'"]{2}[\s\S]*InfosecDnsStatus::IMAGE_SUCCESS/', 'non-empty screenshot sets image_status only on new record');
$receiveDuplicateResult = $extractMethod($receivePath, $receive, 'duplicateResult');
$assertNotMatches($receivePath, $receiveDuplicateResult, '/audit_image_url|image_status|save\s*\(/', 'duplicate result screenshot update');
$receiveAllowedSaveFields = $extractMethod($receivePath, $receive, 'allowedSaveFields');
$assertMatches($receivePath, $receiveAllowedSaveFields, '/[\'"]audit_image_url[\'"]/', 'audit_image_url remains saveable');
$assertNotMatches($receivePath, $receiveAllowedSaveFields, '/[\'"]image_status[\'"]/', 'external image_status in default save whitelist');
$assertNotMatches($receivePath, $receive, '/setAttributes\s*\(\s*\$data\s*,\s*null\s*\)/', 'unsafe mass assignment');

$queryPath = 'common/services/infosec/InfosecDnsQueryService.php';
$query = $contents[$queryPath];
$queryRules = [
    '/buildBackendQuery\s*\([^)]*\$filters[^)]*\$merchantId/' => 'backend query merchant context',
    '/buildBackendFilterOptions\s*\([^)]*\$filters[^)]*\$merchantId/' => 'backend filter option builder',
    '/buildResultSyncQuery\s*\([^)]*\$merchantId/' => 'result sync merchant context',
    '/merchant_id/' => 'merchant_id isolation',
    '/applyBackendMerchantScope\s*\(/' => 'backend all-source merchant scope helper',
    '/if\s*\(\s*\$merchantId\s*>\s*0\s*\)\s*\{[\s\S]*merchant_id[\s\S]*\$merchantId/' => 'backend merchant filter only when selected',
    '/buildResultSyncQuery[\s\S]*requireMerchantId\s*\(\s*\$merchantId\s*\)/' => 'result sync still requires merchant context',
    '/BACKEND_DEFAULT_RANGE_DAYS/' => 'default backend date range',
    '/applyBackendDateRange\s*\(/' => 'backend date range filter',
    '/provinceCityOptions\s*\(/' => 'province/city option builder',
    '/statusOptions\s*\(\)/' => 'business status whitelist',
    '/filterStatusOptions\s*\(\)/' => 'filter status whitelist',
    '/exportStatusOptions\s*\(\)/' => 'export status whitelist',
    '/cursor_id|third_id_from|max_id|log_id/' => 'sync cursor support',
    '/filter_status[\s\S]*status/' => 'sync status filters',
];
foreach ($queryRules as $pattern => $label) {
    $assertMatches($queryPath, $query, $pattern, $label);
}
$queryTextFilters = $extractMethod($queryPath, $query, 'applyTextFilters');
$assertMatches($queryPath, $queryTextFilters, '/\$idKeyword\s*=\s*ctype_digit\s*\(\s*\$keyword\s*\)\s*\?\s*\(int\)\s*\$keyword\s*:\s*null\s*;/', 'numeric keyword primary id normalization');
$assertMatches($queryPath, $queryTextFilters, '/if\s*\(\s*\$idKeyword\s*!==\s*null\s*\)\s*\{[\s\S]*\[[\'"]id[\'"]\s*=>\s*\$idKeyword\]/', 'numeric keyword primary id condition');
$assertMatches($queryPath, $queryTextFilters, '/[\'"]third_id[\'"]\s*=>\s*ctype_digit\s*\(\s*\$keyword\s*\)\s*\?\s*\(int\)\s*\$keyword\s*:\s*-1/', 'keyword third_id match semantics');
$assertNotMatches($queryPath, $queryTextFilters, '/[\'"]id[\'"]\s*=>\s*ctype_digit\s*\(\s*\$keyword\s*\)\s*\?\s*\(int\)\s*\$keyword\s*:\s*-1/', 'non-numeric keyword primary id sentinel');
$assertMatches($queryPath, $query, '/EMPTY_BATCH_NO_FILTER\s*=\s*[\'"]__batch_no_empty__[\'"]/', 'empty batch_no sentinel value');
$assertMatches($queryPath, $query, '/distinctScalarOptions\s*\(\s*[\'"]batch_no[\'"][\s\S]*EMPTY_BATCH_NO_FILTER[\s\S]*无批次/', 'batch_no empty option label');
$assertMatches($queryPath, $queryTextFilters, '/normalizeBatchNoFilter\s*\(/', 'batch_no dedicated filter normalization');
$assertMatches($queryPath, $queryTextFilters, '/\[[\'"]batch_no[\'"]\s*=>\s*[\'"]{2}\]/', 'batch_no empty string exact query');

$resultPath = 'common/services/infosec/InfosecDnsResultSyncService.php';
$result = $contents[$resultPath];
$resultRules = [
    '/syncInfoSecDns\s*\(/' => 'compatible info-sec-dns-sync service entry',
    '/log_id[\s\S]*cursor_id/' => 'legacy log_id cursor support',
    '/third_id_from[\s\S]*max_id/' => 'legacy max_id cursor support',
    '/require_image|image_status/' => 'screenshot success sync filter',
    '/filter_status[\s\S]*status[\s\S]*image_status/' => 'sync status filter payload',
    '/limit\s*\(\s*\$limit\s*\+\s*1\s*\)/' => 'limit plus one pagination',
    '/next_cursor[\s\S]*has_more/' => 'stable cursor response',
];
foreach ($resultRules as $pattern => $label) {
    $assertMatches($resultPath, $result, $pattern, $label);
}

$exportPath = 'common/services/infosec/InfosecDnsExportService.php';
$export = $contents[$exportPath];
$exportRules = [
    '/exportLimit\s*\(/' => 'export limit',
    '/text\/csv/' => 'CSV content type',
    '/is_export/' => 'export status marking',
    '/updateAll\s*\(/' => 'bulk export mark update',
    '/addErrLog\s*\(/' => 'export operation log',
    '/filterSensitive/' => 'export log sensitive filtering',
];
foreach ($exportRules as $pattern => $label) {
    $assertMatches($exportPath, $export, $pattern, $label);
}

$auditPath = 'common/services/infosec/InfosecDnsAuditHelperService.php';
$audit = $contents[$auditPath];
$auditRules = [
    '/task_id[\s\S]*id/' => 'audit-helper task_id/id compatibility',
    '/PERMISSION_DENIED/' => 'audit-helper permission guard',
    '/merchant_id/' => 'audit-helper merchant isolation',
    '/real_ip/' => 'real IP capture',
    '/FILTER_HANDLED[\s\S]*FILTER_FAILED/' => 'audit-helper status transitions',
    '/save\s*\(\s*false\s*,/' => 'targeted status save',
    '/addErrLog\s*\(/' => 'audit-helper operation log',
];
foreach ($auditRules as $pattern => $label) {
    $assertMatches($auditPath, $audit, $pattern, $label);
}

$apiPath = 'modules/api/controllers/InfosecController.php';
$api = $contents[$apiPath];
$apiRules = [
    '/namespace\s+app\\\\modules\\\\api\\\\controllers\s*;/' => 'API controller namespace',
    '/class\s+InfosecController\s+extends\s+Controller\b/' => 'InfosecController web Controller inheritance',
    '/InfosecDnsApiAuthService/' => 'API auth service dependency',
    '/InfosecDnsReceiveService/' => 'receive service dependency',
    '/InfosecDnsResultSyncService/' => 'result sync service dependency',
    '/enableCsrfValidation\s*=\s*false/' => 'CSRF disabled for signed API',
    '/VerbFilter::class/' => 'API verb filter',
    '/[\'"]received[\'"]\s*=>\s*\[\s*[\'"]POST[\'"]\s*\]/' => 'received POST verb',
    '/[\'"]result[\'"]\s*=>\s*\[\s*[\'"]GET[\'"]\s*,\s*[\'"]POST[\'"]\s*\]/' => 'result GET/POST verbs',
    '/[\'"]info-sec-dns-sync[\'"]\s*=>\s*\[\s*[\'"]GET[\'"]\s*,\s*[\'"]POST[\'"]\s*\]/' => 'info-sec-dns-sync GET/POST verbs',
    '/Response::FORMAT_JSON/' => 'JSON response format',
];
foreach ($apiRules as $pattern => $label) {
    $assertMatches($apiPath, $api, $pattern, $label);
}
$assertNotMatches($apiPath, $api, '/StaffBaseController|BaseController|staffAuth|currentStaff/i', 'employee login dependency in external API controller');
foreach (['actionReceived', 'actionResult', 'actionInfoSecDnsSync'] as $method) {
    $methodBody = $extractMethod($apiPath, $api, $method);
    $assertMatches($apiPath, $methodBody, '/authService->authenticate\s*\(/', $method . ' signature authentication');
}
$assertMatches($apiPath, $extractMethod($apiPath, $api, 'actionReceived'), '/receiveService->receiveWithAuth\s*\(/', 'received service delegation');
$assertMatches($apiPath, $extractMethod($apiPath, $api, 'actionResult'), '/resultSyncService->sync\s*\(/', 'result service delegation');
$assertMatches($apiPath, $extractMethod($apiPath, $api, 'actionInfoSecDnsSync'), '/resultSyncService->syncInfoSecDns\s*\(/', 'compatible sync service delegation');

$backendPath = 'modules/icp/controllers/InfosecDnsController.php';
$backend = $contents[$backendPath];
$backendRules = [
    '/class\s+InfosecDnsController\s+extends\s+BaseController\b/' => 'InfosecDnsController BaseController inheritance',
    '/VerbFilter::class/' => 'backend verb filter',
    '/[\'"]export[\'"]\s*=>\s*\[\s*[\'"]GET[\'"]\s*,\s*[\'"]POST[\'"]\s*\]/' => 'export verb filter',
    '/[\'"]batch-status[\'"]\s*=>\s*\[\s*[\'"]POST[\'"]\s*\]/' => 'batch-status POST verb filter',
    '/[\'"]audit-helper[\'"]\s*=>\s*\[\s*[\'"]POST[\'"]\s*\]/' => 'audit-helper POST verb filter',
    '/[\'"]verify-iframe[\'"]\s*=>\s*\[\s*[\'"]GET[\'"]\s*\]/' => 'verify-iframe GET verb filter',
    '/[\'"]plugin-task[\'"]\s*=>\s*\[\s*[\'"]GET[\'"]\s*,\s*[\'"]POST[\'"]\s*\]/' => 'plugin-task GET/POST verb filter',
    '/[\'"]plugin-result[\'"]\s*=>\s*\[\s*[\'"]POST[\'"]\s*\]/' => 'plugin-result POST verb filter',
    '/actionIndex\s*\(/' => 'index action',
    '/actionExport\s*\(/' => 'export action',
    '/actionBatchStatus\s*\(/' => 'batch-status action',
    '/actionAuditHelper\s*\(/' => 'audit-helper action',
    '/actionVerifyIframe\s*\(/' => 'verify-iframe action',
    '/actionPluginTask\s*\(/' => 'plugin-task action',
    '/actionPluginResult\s*\(/' => 'plugin-result action',
    '/use\s+app\\\\common\\\\services\\\\backend\\\\BackendRequestContextService\s*;/' => 'backend request context service import',
    '/use\s+app\\\\common\\\\services\\\\plugin\\\\ChromePlugService\s*;/' => 'Chrome plugin service import',
    '/requestContextService\s*\(\)/' => 'backend request context service accessor',
    '/new\s+BackendRequestContextService\s*\(/' => 'backend request context service construction',
    '/->requestParams\s*\(/' => 'request params delegated to backend context service',
    '/->merchantContext\s*\(/' => 'merchant context delegated to backend context service',
    '/->operatorContext\s*\(/' => 'operator context delegated to backend context service',
    '/->pageSize\s*\(/' => 'page size delegated to backend context service',
    '/pluginService\s*\(\)/' => 'Chrome plugin service accessor',
    '/new\s+ChromePlugService\s*\(/' => 'Chrome plugin service construction',
    '/->pluginVerifyTicket\s*\(/' => 'plugin verify ticket delegation',
    '/->verifyPluginTicket\s*\(/' => 'plugin token verification delegation',
    '/->registerPluginSubmitNonce\s*\(/' => 'plugin-result submit_nonce replay guard delegation',
    '/->pluginResultDecision\s*\(/' => 'plugin result status decision delegation',
    '/->appendPluginNote\s*\(/' => 'plugin result note append delegation',
    '/InfosecDnsQueryService/' => 'query service dependency',
    '/InfosecDnsExportService/' => 'export service dependency',
    '/InfosecDnsAuditHelperService/' => 'audit-helper service dependency',
    '/Response::FORMAT_JSON/' => 'JSON operation response',
];
foreach ($backendRules as $pattern => $label) {
    $assertMatches($backendPath, $backend, $pattern, $label);
}
$backendScreenshot = $extractMethod($backendPath, $backend, 'actionScreenshot');
$assertMatches($backendPath, $backend, '/[\'"]screenshot[\'"]\s*=>\s*\[\s*[\'"]POST[\'"]\s*\]/', 'screenshot POST verb filter');
$assertMatches($backendPath, $backend, '/actionScreenshot\s*\(/', 'screenshot action');
$assertMatches($backendPath, $backendScreenshot, '/positiveInteger\s*\(\s*\$params\[[\'"]id[\'"]\]\s*\?\?\s*null\s*\)/', 'screenshot positive id validation');
$assertMatches($backendPath, $backendScreenshot, '/is_scalar\s*\(\s*\$params\[[\'"]upload_img[\'"]\]\s*\?\?\s*null\s*\)/', 'screenshot upload_img scalar validation');
$assertMatches($backendPath, $backendScreenshot, '/trimScalar\s*\(\s*\$params\[[\'"]upload_img[\'"]\]\s*\)/', 'screenshot upload_img trim');
$assertMatches($backendPath, $backendScreenshot, '/writableMerchantIds\s*\(\s*\$merchantContext\s*\)/', 'screenshot writable merchant scope');
$assertMatches($backendPath, $backendScreenshot, '/andWhere\s*\(\s*\[[\'"]id[\'"]\s*=>\s*\$id\]\s*\)[\s\S]*andWhere\s*\(\s*\[[\'"]merchant_id[\'"]\s*=>\s*\$merchantIds\]\s*\)/', 'screenshot merchant scoped lookup');
$assertMatches($backendPath, $backendScreenshot, '/audit_image_url[\s\S]*InfosecDnsStatus::IMAGE_SUCCESS[\s\S]*save\s*\(\s*false\s*,\s*\[[\'"]audit_image_url[\'"]\s*,\s*[\'"]image_status[\'"]\s*,\s*[\'"]updated_time[\'"]\]\s*\)/', 'screenshot targeted image field save');
$assertNotMatches($backendPath, $backendScreenshot, '/filter_status|is_export|note|plugin/i', 'screenshot unrelated status/plugin mutation');
$assertNotMatches($backendPath, $backend, '/extends\s+Controller\b/', 'direct Controller inheritance');
$assertNotMatches($backendPath, $backend, '/plugin-url/i', 'removed plugin-url action or helper');
$assertNotMatches($backendPath, $backend, '#api/.*/plugin#i', 'legacy /api/.../plugin route literal');
$assertNotMatches($backendPath, $backend, '/signPluginTicket\s*\(/', 'removed plugin HMAC signing helper');
$assertNotMatches($backendPath, $backend, '/pluginTicketBaseString\s*\(/', 'removed plugin canonical base string helper');
$assertNotMatches($backendPath, $backend, '/hash_equals\s*\(/', 'removed plugin constant time signature compare');
$assertNotMatches($backendPath, $backend, '/private\s+function\s+(?:issuePluginToken|verifyPluginTicket|pluginResultDecision|merchantContext|requestParams)\s*\(/', 'legacy private plugin/context controller method');
$assertNotMatches($backendPath, $backend, '/use\s+app\\\\common\\\\models\\\\isp\\\\IspMerchant\s*;/', 'controller direct ISP merchant model dependency');

$pluginServicePath = 'common/services/plugin/ChromePlugService.php';
$pluginService = $contents[$pluginServicePath];
$pluginServiceRules = [
    '/class\s+ChromePlugService\b/' => 'ChromePlugService class',
    '/TOKEN_TTL\s*=\s*300/' => 'plugin token TTL constant',
    '/SUBMIT_NONCE_TTL\s*=\s*300/' => 'plugin submit nonce TTL constant',
    '/DATA_TYPE\s*=\s*40/' => 'plugin data_type=40 constant',
    '/MSG_PREFIX\s*=\s*[\'"]FIND_IP_[\'"]/' => 'plugin msg IP prefix',
    '/issuePluginToken\s*\(/' => 'plugin token issuing service method',
    '/pluginVerifyTicket\s*\(/' => 'plugin iframe verify ticket service method',
    '/verifyPluginTicket\s*\(/' => 'plugin token verification service method',
    '/pluginTokenCacheKey\s*\(/' => 'plugin token cache key service method',
    '/isPluginToken\s*\(/' => 'plugin token format service check',
    '/registerPluginSubmitNonce\s*\(/' => 'plugin-result submit_nonce replay guard service method',
    '/pluginResultDecision\s*\(/' => 'plugin result status decision service method',
    '/appendPluginNote\s*\(/' => 'plugin result note append service method',
    '/cleanPluginText\s*\(/' => 'plugin result note sanitization service method',
    '/random_bytes\s*\(\s*32\s*\)/' => 'plugin token random bytes',
    '/pluginTokenCacheKey\s*\(\s*\$token\s*\)/' => 'plugin token cache key usage',
    '/cache->(?:set|add)\s*\(/' => 'plugin token cache storage',
    '/cache->get\s*\(/' => 'plugin token cache lookup',
    '/expires_at/' => 'plugin token expiration check',
    '/SIGN_EXPIRED/' => 'expired plugin token code',
    '/InfosecDns::findOne/' => 'plugin service model lookup',
    '/pluginMsgIp/' => 'plugin msg IP validation',
    '/cache->add\s*\(/' => 'plugin-result submit_nonce uses atomic add',
    '/submit_nonce/' => 'plugin-result submit_nonce cache namespace',
    '/FILTER_HANDLED[\s\S]*STATUS_NORMAL[\s\S]*PLUGIN_RESULT_HANDLED/' => 'plugin matching IP handled status rule',
    '/FILTER_FAILED[\s\S]*STATUS_DISCARDED[\s\S]*PLUGIN_RESULT_IP_MISMATCH/' => 'plugin mismatched IP discarded status rule',
    '/FILTER_FAILED[\s\S]*STATUS_NORMAL[\s\S]*PLUGIN_RESULT_NETWORK_ERROR/' => 'plugin network error status rule',
    '/AppLogService::filterSensitive/' => 'plugin note sensitive filtering',
    '/MAX_NOTE_LENGTH/' => 'plugin note truncation',
];
foreach ($pluginServiceRules as $pattern => $label) {
    $assertMatches($pluginServicePath, $pluginService, $pattern, $label);
}

$qiniuPath = 'common/services/upload/QiniuUploadTokenService.php';
$qiniu = $contents[$qiniuPath];
$qiniuRules = [
    '/namespace\s+app\\\\common\\\\services\\\\upload\s*;/' => 'Qiniu upload service namespace',
    '/class\s+QiniuUploadTokenService\b/' => 'QiniuUploadTokenService class',
    '/use\s+Qiniu\\\\Auth\s*;/' => 'Qiniu Auth SDK import',
    '/Yii::\$app->params\[[\'"]qiniuUpload[\'"]\]\s*\?\?\s*\[\]/' => 'qiniuUpload local params config source',
    '/createToken\s*\(/' => 'create token entry',
    '/VIOLATION_BUCKET[\s\S]*NOT_RECORD_BUCKET[\s\S]*DEFAULT_VIOLATION_MERCHANT_ID/' => 'cms_v2 compatible bucket constants',
    '/bucket\s*===\s*self::VIOLATION_BUCKET[\s\S]*violationMerchantId[\s\S]*bucket\s*=\s*self::DEFAULT_BUCKET/' => 'violation uses configured violation merchant default bucket',
    '/bucket\s*===\s*self::NOT_RECORD_BUCKET[\s\S]*violationMerchantId/' => 'not-record uses configured violation merchant',
    '/getUploadKey\s*\(\s*array\s+\$qiniuConfig\s*,\s*int\s+\$merchantId/' => 'merchant qiniu config lookup',
    '/new\s+Auth\s*\(\s*\$ak\s*,\s*\$sk\s*\)/' => 'Qiniu Auth construction',
    '/->uploadToken\s*\(\s*\$realBucket\s*,\s*\$key\s*,\s*\$expires\s*\)/' => 'SDK uploadToken call',
];
foreach ($qiniuRules as $pattern => $label) {
    $assertMatches($qiniuPath, $qiniu, $pattern, $label);
}
$qiniuFailure = $extractMethod($qiniuPath, $qiniu, 'failure');
$assertMatches($qiniuPath, $qiniuFailure, '/[\'"]uptoken[\'"]\s*=>\s*[\'"]{2}/', 'failure response has empty uptoken');
$assertNotMatches($qiniuPath, $qiniuFailure, '/ak|sk|configs/', 'failure response secret leakage');
$assertNotMatches($qiniuPath, $qiniu, '/allowedBuckets|tokenGenerator|generateCompatibleUploadToken|urlSafeBase64|hash_hmac|filterSensitive|function\s+(?:generate|merchantConfig|qiniuConfig|defaultMerchantId|violationMerchantId|expires)\s*\(/', 'Qiniu token service should stay close to cms_v2 logic');

$uploadPath = 'modules/home/controllers/icp/UploadController.php';
$upload = $contents[$uploadPath];
$uploadRules = [
    '/namespace\s+app\\\\modules\\\\home\\\\controllers\\\\icp\s*;/' => 'public upload controller namespace',
    '/class\s+UploadController\s+extends\s+Controller\b/' => 'public upload controller inheritance',
    '/use\s+app\\\\common\\\\services\\\\upload\\\\QiniuUploadTokenService\s*;/' => 'Qiniu token service dependency',
    '/enableCsrfValidation\s*=\s*false/' => 'public token CSRF disabled',
    '/[\'"]token[\'"]\s*=>\s*\[\s*[\'"]GET[\'"]\s*,\s*[\'"]POST[\'"]\s*\]/' => 'token GET/POST verb filter',
    '/actionToken\s*\(/' => 'token action',
    '/Response::FORMAT_JSON/' => 'token JSON response',
    '/getQueryParams\s*\(\s*\)[\s\S]*getBodyParams\s*\(\s*\)/' => 'token reads GET and POST params',
    '/new\s+QiniuUploadTokenService\s*\(\s*\)/' => 'token service construction',
    '/createToken\s*\(\s*\$params\[[\'"]bucket[\'"]\]\s*\?\?\s*null\s*\)/' => 'token bucket delegation',
];
foreach ($uploadRules as $pattern => $label) {
    $assertMatches($uploadPath, $upload, $pattern, $label);
}
$assertNotMatches($uploadPath, $upload, '/BaseController|StaffBaseController|staffAuth|currentStaff|rbac/i', 'employee login or RBAC dependency in public upload controller');
$assertNotMatches($uploadPath, $upload, '/tokenResponse|CODE_SERVER_ERROR|catch\s*\(|use\s+Throwable/', 'unnecessary upload token controller wrapper');

$webPath = 'config/web.php';
$web = $contents[$webPath];
$webRouter = require $root . '/config/web-router.php';
$components = is_array($webRouter['components'] ?? null) ? $webRouter['components'] : [];
$guardConfig = is_array($components['globalLoginGuard'] ?? null) ? $components['globalLoginGuard'] : [];
$urlManager = is_array($components['urlManager'] ?? null) ? $components['urlManager'] : [];
$urlRules = is_array($urlManager['rules'] ?? null) ? $urlManager['rules'] : null;
if (!is_array($urlRules)) {
    $fail($webPath, 'config/web-router.php must return components.urlManager.rules array.');
}
$requiredUrlRules = [
    'GET,POST home/icp/upload/token' => 'home/icp/upload/token',
    'POST api/infosec/received' => 'api/infosec/received',
    'GET,POST api/infosec/result' => 'api/infosec/result',
    'POST api/icp/infosec/received' => 'api/infosec/received',
    'GET,POST api/icp/infosec/result' => 'api/infosec/result',
    'GET,POST api/icp/violation/info-sec-dns-sync' => 'api/infosec/info-sec-dns-sync',
    'icp/infosec/dns/<action>' => 'icp/infosec-dns/<action>',
    'icp/infosec-dns/<action>' => 'icp/infosec-dns/<action>',
];
foreach ($requiredUrlRules as $pattern => $route) {
    if (($urlRules[$pattern] ?? null) !== $route) {
        $fail($webPath, 'missing URL rule from config/web-router.php: ' . $pattern);
    }
}
$urlRuleKeys = array_keys($urlRules);
$uploadTokenOffset = array_search('GET,POST home/icp/upload/token', $urlRuleKeys, true);
$rbacRuleOffset = array_search('home/<module_name>/rbac/<controller>/<action>', $urlRuleKeys, true);
$receivedOffset = array_search('POST api/infosec/received', $urlRuleKeys, true);
$compatibleSyncOffset = array_search('GET,POST api/icp/violation/info-sec-dns-sync', $urlRuleKeys, true);
$defaultApiOffset = array_search('api', $urlRuleKeys, true);
if ($uploadTokenOffset === false || $rbacRuleOffset === false || !($uploadTokenOffset < $rbacRuleOffset)) {
    $fail($webPath, 'public upload token route must be emitted before generic home RBAC route by config/web-router.php.');
}
if ($receivedOffset === false || $compatibleSyncOffset === false || $defaultApiOffset === false || !($receivedOffset < $compatibleSyncOffset && $compatibleSyncOffset < $defaultApiOffset)) {
    $fail($webPath, 'specific API routes must be emitted before the generic api route by config/web-router.php.');
}
$assertMatches($webPath, $web, '/web-router\.php[\s\S]*\$webRouterComponents[\s\S]*array_replace_recursive/', 'web config web-router component injection');
$assertNotMatches($webPath, $web, '/UrlRules::rules|PublicRouteConfig::|common\/config\/UrlRules|common\/config\/PublicRouteConfig|common\\\\config\\\\UrlRules|common\\\\config\\\\PublicRouteConfig/', 'removed common route config injection');
$assertNotMatches($webPath, $web, '#api/.*/plugin#i', 'legacy /api/.../plugin plugin route');
$assertNotMatches($webPath, $web, '/plugin-url/i', 'removed plugin-url route');
$assertNotMatches($webPath, $web, '/BaseController::jsonPublicRoutes|controllers\\\\BaseController|controllers\\\\\\\\BaseController/', 'web config must not call controller methods');

$guardPath = 'common/components/GlobalLoginGuard.php';
$guard = $contents[$guardPath];
$publicRoutes = is_array($guardConfig['publicRoutes'] ?? null) ? $guardConfig['publicRoutes'] : [];
$jsonPublicRoutes = is_array($guardConfig['jsonPublicRoutes'] ?? null) ? $guardConfig['jsonPublicRoutes'] : [];
if (!in_array('home/icp/upload/token', $publicRoutes, true) || !in_array('home/icp/upload/token', $jsonPublicRoutes, true)) {
    $fail('config/web-router.php', 'upload token route must remain public JSON: home/icp/upload/token');
}
foreach (['api/infosec/received', 'api/icp/violation/info-sec-dns-sync'] as $route) {
    if (!in_array($route, $publicRoutes, true) || !in_array($route, $jsonPublicRoutes, true)) {
        $fail('config/web-router.php', 'API route must remain public JSON: ' . $route);
    }
}
foreach (['icp/infosec-dns/plugin-task', 'icp/infosec-dns/plugin-result'] as $route) {
    if (!in_array($route, $jsonPublicRoutes, true)) {
        $fail('config/web-router.php', 'plugin route must remain JSON public: ' . $route);
    }
    if (in_array($route, $publicRoutes, true)) {
        $fail('config/web-router.php', 'plugin route must not be flattened into page/API publicRoutes: ' . $route);
    }
}
foreach (['home/default/application', 'home/default/forbidden', 'icp/infosec-dns/index', 'icp/infosec-dns/export'] as $route) {
    if (in_array($route, $publicRoutes, true) || in_array($route, $jsonPublicRoutes, true)) {
        $fail('config/web-router.php', 'protected route must not be anonymous public: ' . $route);
    }
}
$assertMatches('config/web-router.php', $contents['config/web-router.php'] ?? '', '/pluginJsonRoutes[\s\S]*icp\/infosec-dns\/plugin-task[\s\S]*icp\/infosec-dns\/plugin-result[\s\S]*jsonPublicRoutes/', 'plugin JSON routes live in web-router');
$assertMatches('config/web-router.php', $contents['config/web-router.php'] ?? '', '/pagePublicRoutes[\s\S]*home\/icp\/upload\/token[\s\S]*jsonPublicRoutes[\s\S]*home\/icp\/upload\/token[\s\S]*GET,POST home\/icp\/upload\/token/s', 'upload token public JSON route lives in web-router');
$assertNotMatches($guardPath, $guard, '/app\\\\modules|app\\\\\\\\modules|controllers\\\\|controllers\\\\\\\\/', 'GlobalLoginGuard must not depend on module/controller classes');

$paramsPath = 'config/params.php';
$params = $contents[$paramsPath];
$paramsRules = [
    '/systemName/' => 'stable system name config',
    '/auth[\s\S]*wechatOpenLogin/' => 'auth runtime stable config',
];
foreach ($paramsRules as $pattern => $label) {
    $assertMatches($paramsPath, $params, $pattern, $label);
}
$assertNotMatches($paramsPath, $params, '/getenv\s*\(|\$envInt|\$envBool|\$envJsonArray/', 'runtime env parsing in stable params');
$assertNotMatches($paramsPath, $params, '/infosecApi[\s\S]*clients|ICP_PLATFORM_INFOSEC_API_CLIENT/', 'server auth clients config in stable params');
$assertNotMatches($paramsPath, $params, '/infosecDnsFixture|ICP_PLATFORM_INFOSEC_DNS_FIXTURE/', 'fixture runtime config in stable params');
$assertNotMatches($paramsPath, $params, '/publicRoutes|api\/infosec\/received|api\/icp\/violation\/info-sec-dns-sync/', 'public routes in stable params');
$assertNotMatches($paramsPath, $params, '/secret[\'"]?\s*=>\s*[\'"][A-Za-z0-9]{16,}[\'"]/', 'committed production secret');
$assertNotMatches($paramsPath, $params, '/qiniuUpload|QINIU|七牛/i', 'Qiniu runtime config in stable params');
$assertNotMatches($paramsPath, $params, '/[\'"](?:ak|sk|uptoken|bucket)[\'"]\s*=>/', 'Qiniu key or bucket config in stable params');
$assertNotMatches($paramsPath, $params, '/[\'"][A-Za-z0-9_\-]{32,}[\'"]/', 'long secret literal in stable params');
$assertNotMatches($paramsPath, $params, '/signatureWindow|nonceTtl|ICP_PLATFORM_INFOSEC_API_SIGNATURE_WINDOW|ICP_PLATFORM_INFOSEC_API_NONCE_TTL/', 'infosec API signature window and nonce TTL params config');
$assertNotMatches($paramsPath, $params, '/infosecDnsPlugin/', 'removed infosec DNS plugin params config');
$assertNotMatches($paramsPath, $params, '/icp\/infosec-dns\/plugin-task|icp\/infosec-dns\/plugin-result/', 'plugin JSON routes removed from params publicRoutes');
$assertNotMatches($paramsPath, $params, '#api/.*/plugin#i', 'legacy /api/.../plugin plugin URL config');
$assertNotMatches($paramsPath, $params, '/plugin-url/i', 'removed plugin-url config');

foreach ([
    'environments/dev/config/params-local.php',
    'environments/test/config/params-local.php',
] as $localParamsPath) {
    $localParams = $contents[$localParamsPath];
    $assertMatches($localParamsPath, $localParams, '/[\'"]qiniuUpload[\'"]\s*=>\s*\[[\s\S]*[\'"]defaultMerchantId[\'"]\s*=>\s*0[\s\S]*[\'"]violationMerchantId[\'"]\s*=>\s*99[\s\S]*[\'"]expires[\'"]\s*=>\s*3600/', 'local qiniuUpload merchant id structure');
    $assertMatches($localParamsPath, $localParams, '/[\'"]configs[\'"]\s*=>\s*\[[\s\S]*0\s*=>\s*\[[\s\S]*[\'"]ak[\'"]\s*=>\s*[\'"]{2}[\s\S]*[\'"]sk[\'"]\s*=>\s*[\'"]{2}[\s\S]*[\'"]bucket[\'"]\s*=>\s*\[[\s\S]*[\'"]default[\'"]\s*=>\s*[\'"]{2}/', 'local default merchant qiniu config');
    $assertMatches($localParamsPath, $localParams, '/99\s*=>\s*\[[\s\S]*[\'"]ak[\'"]\s*=>\s*[\'"]{2}[\s\S]*[\'"]sk[\'"]\s*=>\s*[\'"]{2}[\s\S]*[\'"]not-record[\'"]\s*=>\s*[\'"]{2}/', 'local violation merchant qiniu config');
    $assertNotMatches($localParamsPath, $localParams, '/[\'"](?:ak|sk)[\'"]\s*=>\s*[\'"][A-Za-z0-9_\-]{16,}[\'"]/', 'local committed Qiniu key literal');
}

$fixtureDatasetPath = 'common/services/infosec/fixture/InfosecDnsFixtureDatasetService.php';
$fixtureDataset = $contents[$fixtureDatasetPath];
$fixtureDatasetRules = [
    '/namespace\s+app\\\\common\\\\services\\\\infosec\\\\fixture\s*;/' => 'fixture dataset namespace',
    '/class\s+InfosecDnsFixtureDatasetService\b/' => 'fixture dataset service class',
    '/PROFILE_BASE\s*=\s*[\'"]base[\'"]/' => 'fixture base profile',
    '/MERCHANT_A_ID[\s\S]*MERCHANT_B_ID[\s\S]*MERCHANT_A_THIRD_ID_START[\s\S]*MERCHANT_B_THIRD_ID_START/' => 'fixture multi merchant id ranges',
    '/getSamples\s*\(/' => 'fixture sample provider',
    '/is_export[\s\S]*filter_status[\s\S]*status/' => 'fixture samples include controlled state fields',
    '/groupByMerchant\s*\(/' => 'fixture merchant grouping',
    '/payloadsByMerchant\s*\(/' => 'fixture payload grouping by merchant',
    '/coverageSummary\s*\(/' => 'fixture coverage summary',
    '/export_status[\s\S]*filter_status[\s\S]*business_status/' => 'fixture state coverage summary',
    '/sampleToPayload\s*\(/' => 'fixture sample payload conversion',
    '/unset\s*\(\s*\$sample\[[\'"]purpose[\'"]\]\s*,\s*\$sample\[[\'"]merchant_id[\'"]\]\s*\)/' => 'fixture payload excludes local-only fields',
];
foreach ($fixtureDatasetRules as $pattern => $label) {
    $assertMatches($fixtureDatasetPath, $fixtureDataset, $pattern, $label);
}

$fixtureHttpPath = 'common/services/infosec/fixture/InfosecDnsFixtureHttpClient.php';
$fixtureHttp = $contents[$fixtureHttpPath];
$fixtureHttpRules = [
    '/class\s+InfosecDnsFixtureHttpClient\b/' => 'fixture HTTP client class',
    '/DEFAULT_RECEIVE_PATH\s*=\s*[\'"]\/api\/infosec\/received[\'"]/' => 'fixture current receive path',
    '/LEGACY_RECEIVE_PATH\s*=\s*[\'"]\/api\/icp\/infosec\/received[\'"]/' => 'fixture legacy receive path',
    '/buildSignedRequest\s*\(/' => 'fixture signed request builder',
    '/X-App-Key[\s\S]*X-Timestamp[\s\S]*X-Nonce[\s\S]*X-Sign/' => 'fixture auth headers',
    '/hash_hmac\s*\(\s*[\'"]sha256[\'"]/' => 'fixture HMAC-SHA256 signature',
    '/baseString\s*\(/' => 'fixture canonical signature string',
    '/receivePath\s*\(/' => 'fixture receive path validator',
    '/DEFAULT_RECEIVE_PATH\s*,\s*self::LEGACY_RECEIVE_PATH/' => 'fixture receive path allowlist',
    '/postJsonWithCurl\s*\(/' => 'fixture cURL sender',
    '/postJsonWithStream\s*\(/' => 'fixture stream sender fallback',
];
foreach ($fixtureHttpRules as $pattern => $label) {
    $assertMatches($fixtureHttpPath, $fixtureHttp, $pattern, $label);
}

$fixtureReportPath = 'common/services/infosec/fixture/InfosecDnsFixtureReportService.php';
$fixtureReport = $contents[$fixtureReportPath];
$fixtureReportRules = [
    '/class\s+InfosecDnsFixtureReportService\b/' => 'fixture report service class',
    '/summarize\s*\([^)]*\$batches[^)]*\$coverageSummary\s*=\s*\[\]/' => 'fixture report summarize entry',
    '/ok_count[\s\S]*duplicate_count[\s\S]*failed_count/' => 'fixture report status counters',
    '/all_success_or_duplicate/' => 'fixture report success predicate',
    '/responseItems\s*\(/' => 'fixture report item response parser',
    '/addFailure\s*\(/' => 'fixture report failure accumulator',
];
foreach ($fixtureReportRules as $pattern => $label) {
    $assertMatches($fixtureReportPath, $fixtureReport, $pattern, $label);
}

$fixtureControllerPath = 'commands/InfosecDnsFixtureController.php';
$fixtureController = $contents[$fixtureControllerPath];
$fixtureControllerRules = [
    '/namespace\s+app\\\\commands\s*;/' => 'fixture console namespace',
    '/class\s+InfosecDnsFixtureController\s+extends\s+Controller\b/' => 'fixture console controller class',
    '/InfosecDnsFixtureDatasetService[\s\S]*InfosecDnsFixtureHttpClient[\s\S]*InfosecDnsFixtureReportService/' => 'fixture console service dependencies',
    '/public\s+string\s+\$profile/' => 'fixture profile option',
    '/public\s+int\s+\$batchLimit/' => 'fixture batch limit option',
    '/options\s*\([^)]*\$actionID[\s\S]*profile[\s\S]*batchLimit/' => 'fixture console options',
    '/optionAliases\s*\(\)[\s\S]*[\'"]p[\'"]\s*=>\s*[\'"]profile[\'"][\s\S]*[\'"]l[\'"]\s*=>\s*[\'"]batchLimit[\'"]/' => 'fixture console option aliases',
    '/actionPreview\s*\(/' => 'fixture preview action',
    '/actionSend\s*\(/' => 'fixture send action',
    '/actionDuplicate\s*\(/' => 'fixture duplicate action',
    '/actionCleanupPlan\s*\(/' => 'fixture cleanup-plan action',
    '/fixtureConfig\s*\(/' => 'fixture config loader',
    '/Yii::\$app->params\[[\'"]infosecDnsFixture[\'"]\]/' => 'fixture config from params',
    '/clientForMerchant\s*\(/' => 'fixture merchant client resolver',
    '/fixtureClients\s*\(/' => 'fixture client list parser',
    '/sendBatches\s*\(/' => 'fixture batch sender',
    '/httpClient->send\s*\(/' => 'fixture send delegates to HTTP client',
    '/cleanupPlan\s*\(/' => 'fixture cleanup plan builder',
    '/suggestion only/' => 'fixture cleanup command does not delete data directly',
];
foreach ($fixtureControllerRules as $pattern => $label) {
    $assertMatches($fixtureControllerPath, $fixtureController, $pattern, $label);
}

$menuPath = 'common/services/menu/AppMenuService.php';
$menuBody = $contents[$menuPath];
$assertMatches($menuPath, $menuBody, '/[\'"]label[\'"]\s*=>\s*[\'"]信安漏覆盖[\'"]/', 'infosec menu group');
$assertMatches($menuPath, $menuBody, '/[\'"]label[\'"]\s*=>\s*[\'"]漏覆盖发现[\'"]/', '漏覆盖发现 menu label');
$assertMatches($menuPath, $menuBody, '/\/icp\/infosec-dns\/index/', '漏覆盖数据 current route');
$assertMatches($menuPath, $menuBody, '/icp\/infosec\/dns\/\*/', 'compatible backend active route');

require_once $root . '/' . $menuPath;
$icpItems = \app\common\services\menu\AppMenuService::moduleItems('icp');
if (!is_array($icpItems)) {
    $fail($menuPath, 'AppMenuService::moduleItems("icp") must be an array');
} else {
    $infosecGroup = $findByLabel($icpItems, '信安漏覆盖');
    if ($infosecGroup === null) {
        $fail($menuPath, 'missing 信安漏覆盖 menu group');
    } else {
        $dnsItem = $findByLabel($infosecGroup['items'] ?? [], '漏覆盖发现');
        if ($dnsItem === null) {
            $fail($menuPath, 'missing 漏覆盖发现 menu item');
        } else {
            if (($dnsItem['route'][0] ?? null) !== '/icp/infosec-dns/index') {
                $fail($menuPath, '漏覆盖发现 menu route must be /icp/infosec-dns/index');
            }
            if (!empty($dnsItem['placeholder'])) {
                $fail($menuPath, '漏覆盖发现 menu item must not be placeholder');
            }
            $activeRoutes = $dnsItem['activeRoutes'] ?? [];
            if (!is_array($activeRoutes)) {
                $fail($menuPath, '漏覆盖数据 activeRoutes must be an array');
            } else {
                $assertArrayContains($menuPath, $activeRoutes, 'icp/infosec-dns/*', 'current active route');
                $assertArrayContains($menuPath, $activeRoutes, 'icp/infosec/dns/*', 'compatible active route');
            }
        }
    }
}

$rbacPath = 'migrations/m260529_000800_seed_infosec_dns_rbac_actions.php';
$rbac = $contents[$rbacPath];
$rbacRules = [
    '/class\s+m260529_000800_seed_infosec_dns_rbac_actions\s+extends\s+Migration/' => 'RBAC migration class',
    '/icp\/infosec-dns\/index/' => 'list permission URL',
    '/icp\/infosec-dns\/export/' => 'export permission URL',
    '/icp\/infosec-dns\/batch-status/' => 'batch status permission URL',
    '/icp\/infosec-dns\/audit-helper/' => 'audit-helper permission URL',
    '/actionExistsByUrl\s*\(/' => 'idempotent URL check',
    '/safeDown\s*\(/' => 'rollback method',
    '/delete\s*\(\s*[\'"]\{\{%action\}\}[\'"]/' => 'targeted action rollback',
];
foreach ($rbacRules as $pattern => $label) {
    $assertMatches($rbacPath, $rbac, $pattern, $label);
}
$assertNotMatches($rbacPath, $rbac, '/home\/icp\/upload\/token/', 'public upload token route in ICP RBAC seed');

$screenshotRbacPath = 'migrations/m260606_000200_seed_infosec_dns_screenshot_rbac_action.php';
$screenshotRbac = $contents[$screenshotRbacPath];
$screenshotRbacRules = [
    '/class\s+m260606_000200_seed_infosec_dns_screenshot_rbac_action\s+extends\s+Migration/' => 'screenshot RBAC migration class',
    '/漏覆盖截图保存/' => 'screenshot permission title',
    '/icp\/infosec-dns\/screenshot/' => 'screenshot permission URL',
    '/actionExistsByUrl\s*\(/' => 'screenshot idempotent URL check',
    '/findActionById\s*\(/' => 'screenshot id conflict guard',
    '/safeDown\s*\(/' => 'screenshot rollback method',
    '/delete\s*\(\s*[\'"]\{\{%action\}\}[\'"]/' => 'screenshot targeted action rollback',
];
foreach ($screenshotRbacRules as $pattern => $label) {
    $assertMatches($screenshotRbacPath, $screenshotRbac, $pattern, $label);
}
$assertNotMatches($screenshotRbacPath, $screenshotRbac, '/home\/icp\/upload\/token/', 'public upload token route in screenshot RBAC seed');

$viewPath = 'modules/icp/views/infosec-dns/index.php';
$view = $contents[$viewPath];
$viewRules = [
    '/registerJsFile\s*\(\s*[\'"]@web\/js\/icp\/infosec-dns\/index\.js[\'"]\s*,\s*\[[\s\S]*?IcpAsset::class/s' => 'view registered page script with IcpAsset',
    '/table-responsive/' => 'responsive table wrapper',
    '/\bcard\b/' => 'AdminLTE 3 card layout',
    '/\bform-control\b/' => 'Bootstrap 4 form controls',
    '/Html::encode\s*\(/' => 'HTML output encoding',
    '/\$this->title\s*=\s*[\'"]漏覆盖发现[\'"]/' => '漏覆盖发现 page title',
    '/漏覆盖数据/' => 'leak coverage data page text',
    '/漏覆盖发现/' => 'leak coverage discovery page text',
    '/data-infosec-dns-page/' => 'v3.1 page root hook',
    '/data-batch-status-url/' => 'batch status endpoint hook',
    '/data-province-city/' => 'province/city frontend hook',
    '/infosec-dns-filter-grid/' => 'v3.1 filter grid visual structure',
    '/infosec-dns-filter-field/' => 'v3.1 filter field visual structure',
    '/infosec-dns-filter-actions/' => 'v3.1 filter action visual structure',
    '/Html::dropDownList\s*\(\s*[\'"]isp[\'"]/' => 'ISP dropdown filter',
    '/Html::dropDownList\s*\(\s*[\'"]province_name[\'"]/' => 'province dropdown filter',
    '/Html::dropDownList\s*\(\s*[\'"]city_name[\'"]/' => 'city dropdown filter',
    '/Html::dropDownList\s*\(\s*[\'"]batch_no[\'"]/' => 'batch dropdown filter',
    '/__batch_no_empty__[\s\S]*无批次/' => 'batch dropdown empty batch option',
    '/Html::dropDownList\s*\(\s*[\'"]batch_no[\'"]\s*,[\s\S]*\$batchOptions/s' => 'batch dropdown uses normalized batch options',
    '/\$currentMerchantId\s*=\s*\(string\)\(\$merchantContext\[[\'"]merchant_id[\'"]\]\s*\?\?\s*[\'"][\'"]\)/' => 'merchant dropdown selected value uses resolved merchant context',
    '/Html::dropDownList\s*\(\s*[\'"]merchant_id[\'"]\s*,\s*\$currentMerchantId\s*,\s*\$merchantSelectOptions/' => 'merchant dropdown has only explicit merchant options',
    '/Html::dropDownList\s*\(\s*[\'"]status[\'"]/' => 'business status dropdown filter',
    '/Html::dropDownList\s*\(\s*[\'"]filter_status[\'"]/' => 'filter status dropdown filter',
    '/Html::dropDownList\s*\(\s*[\'"]is_export[\'"]/' => 'export status dropdown filter',
    '/Html::a\s*\([\s\S]*target[\'"]?\s*=>\s*[\'"]_blank[\'"][\s\S]*rel[\'"]?\s*=>\s*[\'"]noopener noreferrer[\'"]/s' => 'safe external domain links',
    '/(?:[\'"]data-role[\'"]\s*=>\s*[\'"]batch-open[\'"]|data-role\s*=\s*[\'"]batch-open[\'"])/' => 'batch open button hook',
    '/data-role\s*=\s*[\'"]export-submit[\'"]/' => 'export submit button hook',
    '/data-first-url/' => 'first URL row data hook',
    '/[\'"]data-role[\'"]\s*=>\s*[\'"]select-all[\'"]/' => 'select all checkbox hook',
    '/[\'"]data-role[\'"]\s*=>\s*[\'"]province-filter[\'"]/' => 'province filter linkage hook',
    '/[\'"]data-role[\'"]\s*=>\s*[\'"]city-filter[\'"]/' => 'city filter linkage hook',
    '/[\'"]data-role[\'"]\s*=>\s*[\'"]row-check[\'"]/' => 'row selection hook',
    '/[\'"]data-role[\'"]\s*=>\s*[\'"]batch-status[\'"]/' => 'batch status select hook',
    '/(?:[\'"]data-role[\'"]\s*=>\s*[\'"]batch-submit[\'"]|data-role\s*=\s*[\'"]batch-submit[\'"])/' => 'batch status submit hook',
    '/[\'"]data-role[\'"]\s*=>\s*[\'"]plugin-verify[\'"]/' => 'plugin verify button hook',
    '/data-plugin-verify-url/' => 'plugin verify URL hook',
    '/\$pluginVerifyUrls/' => 'plugin verify URL view input',
    '/infosec-dns-batch-actions[\s\S]*infosec-dns-batch-control/s' => 'v3.1 batch action visual structure',
    '/<colgroup>[\s\S]*infosec-dns-col-check[\s\S]*infosec-dns-col-status[\s\S]*infosec-dns-col-action[\s\S]*<\/colgroup>/s' => 'v3.1 fixed table column structure',
    '/infosec-dns-(?:cell-main|cell-sub|meta-cell|source-cell|network-cell|domain-cell|domain-list|domain-item|port-cell|action-cell)/' => 'v3.1 table text hierarchy class names',
    '/infosec-dns-status-(?:stack|group|compact|pill|prefix|value|--failed)/' => 'v3.1 compact status class names',
    '/infosec-dns-status-pill--[\s\S]*filter-status/s' => 'v3.1 typed status pill class names',
    '/infosec-dns-page-summary[\s\S]*infosec-dns-pager[\s\S]*LinkPager::widget[\s\S]*pagination-sm/s' => 'v3.1 compact pagination structure',
];
foreach ($viewRules as $pattern => $label) {
    $assertMatches($viewPath, $view, $pattern, $label);
}
$assertContainsInOrder($viewPath, $view, [
    'infosec-dns-filter-grid',
    "'date_begin'",
    "'date_end'",
    "'keyword'",
    "'isp'",
    "'province_name'",
    "'city_name'",
    "'merchant_id'",
    "'batch_no'",
    "'status'",
    "'filter_status'",
    "'is_export'",
    "'page_size'",
], 'v3.1 filter parameters');
$assertContainsInOrder($viewPath, $view, [
    'infosec-dns-batch-actions',
    'data-role="batch-open"',
    "'data-role' => 'batch-status'",
    'data-role="batch-submit"',
], 'v3.1 batch action hooks');
$assertContainsInOrder($viewPath, $view, [
    '序号',
    '运营商/数据来源/批次',
    'IP/端口/地域',
    '网址',
    '导出状态/业务状态/处理状态',
    '发现时间',
], 'infosec DNS aggregate table columns');
$assertContainsInOrder($viewPath, $view, [
    "renderStatusPill('is_export', '导', '导出状态'",
    "renderStatusPill('status', '业', '业务状态'",
    "renderStatusPill('filter_status', '处', '处理状态'",
], 'v3.1 compact status display order');
$assertContainsInOrder($viewPath, $view, [
    'infosec-dns-status-prefix',
    'infosec-dns-status-value',
    'aria-label',
], 'v3.1 status pill accessible structure');
$assertNotMatches($viewPath, $view, '/plugin-url/i', 'removed plugin-url frontend hook');

$iframeViewPath = 'modules/icp/views/infosec-dns/verify-iframe.php';
$iframeView = $contents[$iframeViewPath];
$iframeViewRules = [
    '/Json::htmlEncode\s*\(\s*\$verifyPayload\s*\)/' => 'iframe payload HTML-safe JSON encoding',
    '/plugin_task_api/' => 'iframe plugin-task API payload hook',
    '/plugin_result_api/' => 'iframe plugin-result API payload hook',
    '/__INFOSEC_DNS_VERIFY__/' => 'iframe plugin payload global hook',
    '/data-role="infosec-dns-verify"/' => 'iframe verify root hook',
];
foreach ($iframeViewRules as $pattern => $label) {
    $assertMatches($iframeViewPath, $iframeView, $pattern, $label);
}
$assertNotMatches($iframeViewPath, $iframeView, '/plugin-url/i', 'removed plugin-url iframe hook');
$assertNotMatches($iframeViewPath, $iframeView, '/innerHTML|outerHTML|insertAdjacentHTML/i', 'unsafe iframe HTML rendering');

$frontendForbidden = [
    $viewPath => $view,
    $iframeViewPath => $iframeView,
    'web/js/icp/infosec-dns/index.js' => $contents['web/js/icp/infosec-dns/index.js'],
    'web/css/icp/admin.css' => $contents['web/css/icp/admin.css'],
];
foreach ($frontendForbidden as $path => $body) {
    $assertNotMatches($path, $body, '/\bbox(?:\s|[\'"]|$)/', 'old AdminLTE 2 box layout');
    $assertNotMatches($path, $body, '/col-xs-/', 'old Bootstrap 3 col-xs grid');
    $assertNotMatches($path, $body, '/StaticAssetsHelper|GlobalUrlService|common_ops/i', 'legacy frontend helper dependency');
}
$assertNotMatches($viewPath, $view, '/<script\b/i', 'inline script tag');
$assertNotMatches($viewPath, $view, '/style\s*=/i', 'inline style attribute');
$assertMatches('common/services/backend/BackendRequestContextService.php', $contents['common/services/backend/BackendRequestContextService.php'], '/全部来源/', 'all source merchant option label');
$assertNotMatches($viewPath, $view, '/全部商户/', 'misleading all merchants option');
$assertNotMatches('web/js/icp/infosec-dns/index.js', $contents['web/js/icp/infosec-dns/index.js'], '/innerHTML|outerHTML|insertAdjacentHTML/i', 'unsafe HTML rendering');
$assertMatches('web/js/icp/infosec-dns/index.js', $contents['web/js/icp/infosec-dns/index.js'], '/fetch\s*\([\s\S]*method\s*:\s*[\'"]POST[\'"]/s', 'POST batch status request');
$assertMatches('web/js/icp/infosec-dns/index.js', $contents['web/js/icp/infosec-dns/index.js'], '/confirm\s*\(/', 'batch/export confirmation');
$assertMatches('web/js/icp/infosec-dns/index.js', $contents['web/js/icp/infosec-dns/index.js'], '/batchOpen[\s\S]*addEventListener\s*\(\s*[\'"]click[\'"]\s*,\s*submitBatchOpen/s', 'batch open click handler');
$assertMatches('web/js/icp/infosec-dns/index.js', $contents['web/js/icp/infosec-dns/index.js'], '/window\.open\s*\([^,]+,\s*[\'"]_blank[\'"]\s*,\s*[\'"]noopener[\'"]\s*\)/', 'noopener batch window open');
$assertMatches('web/js/icp/infosec-dns/index.js', $contents['web/js/icp/infosec-dns/index.js'], '/已尝试打开[\s\S]*attemptedCount/', 'attempted batch open message');
$assertNotMatches('web/js/icp/infosec-dns/index.js', $contents['web/js/icp/infosec-dns/index.js'], '/window\.open[\s\S]{0,300}(?:===|==)\s*null|null\s*(?:===|==)[\s\S]{0,300}window\.open/', 'window.open null popup blocker check');
$assertMatches('web/js/icp/infosec-dns/index.js', $contents['web/js/icp/infosec-dns/index.js'], '/data-first-url/', 'first URL lookup');
$assertContainsInOrder('web/js/icp/infosec-dns/index.js', $contents['web/js/icp/infosec-dns/index.js'], [
    '[data-role="select-all"]',
    '[data-role="row-check"]',
    '[data-role="batch-status"]',
    '[data-role="batch-submit"]',
    '[data-role="batch-open"]',
    '[data-role="export-submit"]',
    '[data-role="province-filter"]',
    '[data-role="city-filter"]',
    '[data-role="notice"]',
    '[data-role="plugin-verify"]',
], 'v3.1 frontend data-role selectors');
$assertMatches('web/js/icp/infosec-dns/index.js', $contents['web/js/icp/infosec-dns/index.js'], '/pluginButtons[\s\S]*querySelectorAll\s*\(\s*[\'"]\[data-role=\"plugin-verify\"\][\'"]\s*\)/', 'plugin verify button selector');
$assertMatches('web/js/icp/infosec-dns/index.js', $contents['web/js/icp/infosec-dns/index.js'], '/openPluginVerify\s*\(/', 'plugin verify opener');
$assertMatches('web/js/icp/infosec-dns/index.js', $contents['web/js/icp/infosec-dns/index.js'], '/data-plugin-verify-url/', 'plugin verify URL read');
$assertMatches('web/js/icp/infosec-dns/index.js', $contents['web/js/icp/infosec-dns/index.js'], '/pluginButtons[\s\S]*addEventListener\s*\(\s*[\'"]click[\'"][\s\S]*openPluginVerify/s', 'plugin verify click handler');
$assertNotMatches('web/js/icp/infosec-dns/index.js', $contents['web/js/icp/infosec-dns/index.js'], '/plugin-url/i', 'removed plugin-url JS hook');
$assertMatches('web/js/icp/infosec-dns/index.js', $contents['web/js/icp/infosec-dns/index.js'], '/provinceCity[\s\S]*JSON\.parse[\s\S]*rebuildCityOptions/s', 'province/city linkage');
$assertMatches('web/js/icp/infosec-dns/index.js', $contents['web/js/icp/infosec-dns/index.js'], '/provinceFilter[\s\S]*addEventListener\s*\(\s*[\'"]change[\'"]\s*,\s*rebuildCityOptions/s', 'province change hook');

$cssPath = 'web/css/icp/admin.css';
$css = $contents[$cssPath];
$assertMatches($cssPath, $css, '/overflow-wrap\s*:\s*anywhere/', 'long text wrapping');
$assertMatches($cssPath, $css, '/infosec-dns-table-wrap|infosec-dns-domain-cell|infosec-dns-port-cell/', 'infosec DNS table CSS');
$v31CssRules = [
    '/\.infosec-dns-filter-grid\s*\{[\s\S]*display\s*:\s*grid\s*;[\s\S]*grid-template-columns\s*:\s*repeat\(4,\s*minmax\(0,\s*1fr\)\)\s*;[\s\S]*\}/' => 'v3.1 four-column filter grid',
    '/\.infosec-dns-filter-field\s+label\s*\{[\s\S]*font-weight\s*:\s*(?:400|500|normal)\s*;[\s\S]*\}/' => 'v3.1 lightweight filter label font weight',
    '/\.infosec-dns-filter-field\s+\.form-control\s*\{[\s\S]*font-size\s*:\s*0\.875rem\s*;[\s\S]*height\s*:\s*2\.375rem\s*;[\s\S]*\}/' => 'v3.1 compact filter controls',
    '/\.infosec-dns-filter-actions\s+\.btn\s*\{[\s\S]*min-height\s*:\s*2\.375rem\s*;[\s\S]*min-width\s*:\s*5\.25rem\s*;[\s\S]*\}/' => 'v3.1 compact filter action buttons',
    '/\.infosec-dns-batch-actions\s*\{[\s\S]*display\s*:\s*flex\s*;[\s\S]*flex-wrap\s*:\s*nowrap\s*;[\s\S]*min-width\s*:\s*20rem\s*;[\s\S]*\}/' => 'v3.1 batch action toolbar',
    '/\.infosec-dns-batch-control\s*\{[\s\S]*width\s*:\s*22rem\s*;[\s\S]*\}/' => 'v3.1 batch action control width',
    '/\.infosec-dns-table\s*\{[\s\S]*min-width\s*:\s*88rem\s*;[\s\S]*table-layout\s*:\s*fixed\s*;[\s\S]*\}/' => 'v3.1 fixed layout data table',
    '/\.infosec-dns-text-cell,[\s\S]*\.infosec-dns-domain-cell,[\s\S]*\.infosec-dns-port-cell,[\s\S]*\.infosec-dns-status-stack\s*\{[\s\S]*overflow-wrap\s*:\s*anywhere\s*;[\s\S]*white-space\s*:\s*normal\s*;[\s\S]*\}/' => 'v3.1 table long text wrapping class set',
    '/\.infosec-dns-domain-list\s*\{[\s\S]*display\s*:\s*grid\s*;[\s\S]*overflow-y\s*:\s*auto\s*;[\s\S]*\}/' => 'v3.1 domain list scannable structure',
    '/\.infosec-dns-status-group\s*\{[\s\S]*display\s*:\s*flex\s*;[\s\S]*flex-wrap\s*:\s*wrap\s*;[\s\S]*\}/' => 'v3.1 compact status group',
    '/\.infosec-dns-status-pill\s*\{[\s\S]*display\s*:\s*inline-flex\s*;[\s\S]*min-height\s*:\s*1\.35rem\s*;[\s\S]*padding\s*:\s*0\.22rem 0\.42rem\s*;[\s\S]*\}/' => 'v3.1 compact status pill shell',
    '/\.infosec-dns-status-prefix\s*\{[\s\S]*flex\s*:\s*0 0 auto\s*;[\s\S]*font-size\s*:\s*0\.75rem\s*;[\s\S]*\}/' => 'v3.1 compact status prefix',
    '/\.infosec-dns-status-value\s*\{[\s\S]*min-width\s*:\s*0\s*;[\s\S]*overflow-wrap\s*:\s*anywhere\s*;[\s\S]*\}/' => 'v3.1 compact status value wrapping',
    '/\.infosec-dns-status--failed\s*\{[\s\S]*border\s*:\s*1px solid #9f1a2b\s*;[\s\S]*font-weight\s*:\s*700\s*;[\s\S]*\}/' => 'v3.1 failed status emphasis',
    '/\.infosec-dns-page-summary,[\s\S]*\.infosec-dns-pager\s*\{[\s\S]*margin-bottom\s*:\s*0\.25rem\s*;[\s\S]*margin-top\s*:\s*0\.25rem\s*;[\s\S]*\}/' => 'v3.1 compact page summary',
    '/\.infosec-dns-pager\s+\.pagination\s*\{[\s\S]*flex-wrap\s*:\s*wrap\s*;[\s\S]*row-gap\s*:\s*0\.25rem\s*;[\s\S]*\}/' => 'v3.1 compact pagination wrapping',
    '/@media\s*\(max-width:\s*1199\.98px\)\s*\{[\s\S]*\.infosec-dns-filter-grid\s*\{[\s\S]*repeat\(3,\s*minmax\(0,\s*1fr\)\)/' => 'v3.1 large tablet filter grid breakpoint',
    '/@media\s*\(max-width:\s*767\.98px\)\s*\{[\s\S]*\.infosec-dns-filter-grid\s*\{[\s\S]*repeat\(2,\s*minmax\(0,\s*1fr\)\)[\s\S]*\.infosec-dns-batch-actions\s*\{[\s\S]*flex-basis\s*:\s*100%/s' => 'v3.1 tablet filter and batch responsive rules',
    '/@media\s*\(max-width:\s*575\.98px\)\s*\{[\s\S]*\.infosec-dns-filter-grid\s*\{[\s\S]*minmax\(0,\s*1fr\)[\s\S]*\.infosec-dns-batch-control\s*\{[\s\S]*min-width\s*:\s*0/s' => 'v3.1 phone filter and batch responsive rules',
];
foreach ($v31CssRules as $pattern => $label) {
    $assertMatches($cssPath, $css, $pattern, $label);
}

if ($failures !== []) {
    fwrite(STDERR, "Infosec DNS static checks failed:\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, ' - ' . $failure . "\n");
    }
    exit(1);
}

echo "Infosec DNS static checks passed.\n";
