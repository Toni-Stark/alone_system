<?php

use app\common\models\rbac\Staff;
use app\common\services\auth\StaffIdentity;
use app\common\services\backend\BackendRequestContextService;

defined('YII_DEBUG') or define('YII_DEBUG', false);
defined('YII_ENV') or define('YII_ENV', 'test');

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';
require $root . '/vendor/yiisoft/yii2/Yii.php';

Yii::setAlias('@app', $root);
Yii::$app = null;

$fail = static function (string $message): void {
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
};

$assertSame = static function ($expected, $actual, string $message) use ($fail): void {
    if ($expected !== $actual) {
        $fail($message . ' Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
};

$assertTrue = static function ($actual, string $message) use ($fail): void {
    if ($actual !== true) {
        $fail($message . ' Expected true, got ' . var_export($actual, true));
    }
};

$normalIdentity = new StaffIdentity([
    'uid' => 101,
    'merchant_id' => 9,
    'staff_type' => Staff::TYPE_NORMAL,
    'login_name' => 'normal_staff',
    'nickname' => 'Normal Staff',
]);

$adminIdentity = new StaffIdentity([
    'uid' => 1,
    'merchant_id' => 0,
    'staff_type' => Staff::TYPE_ADMIN,
    'login_name' => 'admin',
    'nickname' => '',
]);

$request = new class {
    public string $contentType = 'application/json; charset=utf-8';
    public string $rawBody = '{"merchant_id":"8","json_only":"yes","page_size":"120"}';

    public function getQueryParams(): array
    {
        return [
            'merchant_id' => '7',
            'source' => 'get',
            'page_size' => '50',
        ];
    }

    public function getBodyParams(): array
    {
        return [
            'source' => 'post',
            'post_only' => 'ok',
        ];
    }
};

$service = new BackendRequestContextService($request, $normalIdentity, static function (): array {
    return [
        '8' => 'Other Merchant',
        '9' => 'Own Merchant',
    ];
});

$params = $service->requestParams();
$assertSame('8', $params['merchant_id'] ?? null, 'JSON body should override GET merchant_id.');
$assertSame('post', $params['source'] ?? null, 'POST should override GET when JSON omits the key.');
$assertSame('ok', $params['post_only'] ?? null, 'POST-only params should be preserved.');
$assertSame('yes', $params['json_only'] ?? null, 'JSON-only params should be merged.');
$assertSame(100, $service->pageSize($params['page_size'] ?? null), 'pageSize should keep max 100.');
$assertSame(20, $service->pageSize('0'), 'pageSize should default to 20 for invalid values.');
$assertSame([20 => 20, 50 => 50, 100 => 100], $service->pageSizeOptions(), 'pageSizeOptions should expose supported sizes.');
$assertSame(15, $service->positiveInteger(' 15 '), 'positiveInteger should accept trimmed digits.');
$assertSame(0, $service->positiveInteger('-1'), 'positiveInteger should reject signed integers.');
$assertSame('abc', $service->trimScalar(" abc \n"), 'trimScalar should trim scalar strings.');
$assertSame('', $service->trimScalar(['abc']), 'trimScalar should reject arrays.');

$normalContext = $service->merchantContext($params);
$assertSame(9, $normalContext['merchant_id'] ?? null, 'Normal staff must not select another merchant from request params.');
$assertSame(9, $normalContext['identity_merchant_id'] ?? null, 'identity_merchant_id should come from staff identity.');
$assertSame(false, $normalContext['can_select_merchant'] ?? null, 'Normal staff cannot select merchants.');
$assertSame('Own Merchant', $normalContext['merchant_options']['9'] ?? null, 'Normal merchant option should be preserved.');

$adminService = new BackendRequestContextService(null, $adminIdentity, static function (): array {
    return [
        '0' => '全部来源',
        '8' => 'Other Merchant',
    ];
});
$adminContext = $adminService->merchantContext(['merchant_id' => '8']);
$assertSame(8, $adminContext['merchant_id'] ?? null, 'Admin should select existing requested merchant.');
$assertSame(true, $adminContext['can_select_merchant'] ?? null, 'Admin should be able to select merchant.');
$assertSame('Other Merchant', $adminContext['merchant_options']['8'] ?? null, 'Admin merchant options should include enabled merchants.');

$fallbackService = new BackendRequestContextService(null, $adminIdentity, static function (): void {
    throw new RuntimeException('merchant option source unavailable');
});
$fallbackContext = $fallbackService->merchantContext(['merchant_id' => '8']);
$assertSame(0, $fallbackContext['merchant_id'] ?? null, 'Admin fallback should not select a merchant missing from options.');
$assertSame(['0' => '全部来源'], $fallbackContext['merchant_options'] ?? null, 'Admin fallback should keep safe all-source option.');

$operator = $service->operatorContext();
$assertSame(101, $operator['uid'] ?? null, 'operatorContext should include uid.');
$assertSame(9, $operator['merchant_id'] ?? null, 'operatorContext should include merchant_id.');
$assertSame('normal_staff', $operator['login_name'] ?? null, 'operatorContext should include login_name.');
$assertTrue($operator['display_name'] !== '', 'operatorContext should include display_name.');

echo 'BackendRequestContext smoke passed.' . PHP_EOL;
