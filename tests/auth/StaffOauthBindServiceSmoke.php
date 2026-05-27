<?php

use app\common\models\auth\StaffOauthBind;
use app\common\models\rbac\Staff;
use app\common\services\auth\StaffOauthBindService;
use app\common\services\rbac\RbacDefaults;

defined('YII_DEBUG') or define('YII_DEBUG', false);
defined('YII_ENV') or define('YII_ENV', 'test');

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';
require $root . '/vendor/yiisoft/yii2/Yii.php';

$dbConfigFile = is_file($root . '/config/db-local.php') ? $root . '/config/db-local.php' : $root . '/config/db.php';
$dbConfig = require $dbConfigFile;

new yii\console\Application([
    'id' => 'staff-oauth-bind-service-smoke',
    'basePath' => $root,
    'components' => [
        'db' => $dbConfig['components']['db'],
    ],
]);

$fail = static function (string $message): void {
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
};

$assertTrue = static function ($actual, string $message) use ($fail): void {
    if ($actual !== true) {
        $fail($message . ' Expected true, got ' . var_export($actual, true));
    }
};

$assertFalse = static function ($actual, string $message) use ($fail): void {
    if ($actual !== false) {
        $fail($message . ' Expected false, got ' . var_export($actual, true));
    }
};

$assertSame = static function ($expected, $actual, string $message) use ($fail): void {
    if ($expected !== $actual) {
        $fail($message . ' Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
};

$db = Yii::$app->db;
$smokeMerchantId = 916;
$smokeStaffIds = [916001, 916002, 916003];
$bindTableCreated = false;

$cleanupData = static function () use ($db, $smokeMerchantId, $smokeStaffIds): void {
    if ($db->schema->getTableSchema('staff_oauth_bind', true) !== null) {
        $db->createCommand()->delete('staff_oauth_bind', [
            'or',
            ['merchant_id' => $smokeMerchantId, 'staff_id' => $smokeStaffIds],
            ['like', 'openid', 'openid_smoke_%', false],
            ['like', 'unionid', 'unionid_smoke_%', false],
        ])->execute();
    }

    if ($db->schema->getTableSchema('staff', true) !== null) {
        $db->createCommand()->delete('staff', [
            'or',
            ['uid' => $smokeStaffIds],
            ['like', 'login_name', 'oauth_smoke_%', false],
        ])->execute();
    }
};

$cleanup = static function () use ($db, &$bindTableCreated, $cleanupData): void {
    $cleanupData();
    if ($bindTableCreated && $db->schema->getTableSchema('staff_oauth_bind', true) !== null) {
        $db->createCommand()->dropTable('staff_oauth_bind')->execute();
        $db->schema->refresh();
    }
};
register_shutdown_function($cleanup);

if ($db->schema->getTableSchema('staff', true) === null) {
    $fail('Missing staff table for StaffOauthBindService smoke test.');
}

if ($db->schema->getTableSchema('staff_oauth_bind', true) === null) {
    $db->createCommand()->createTable('staff_oauth_bind', [
        'id' => 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
        'merchant_id' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
        'staff_id' => 'INT UNSIGNED NOT NULL DEFAULT 0',
        'openid' => 'VARCHAR(128) NOT NULL DEFAULT ""',
        'unionid' => 'VARCHAR(128) NOT NULL DEFAULT ""',
        'type' => 'VARCHAR(32) NOT NULL DEFAULT ""',
        'status' => 'TINYINT NOT NULL DEFAULT 1',
        'created_time' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
        'updated_time' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
    ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci')->execute();
    $db->createCommand()->createIndex('idx_staff_oauth_bind_staff', 'staff_oauth_bind', ['merchant_id', 'staff_id', 'type', 'status'])->execute();
    $db->createCommand()->createIndex('idx_staff_oauth_bind_identity', 'staff_oauth_bind', ['type', 'openid', 'unionid', 'status'])->execute();
    $bindTableCreated = true;
    $db->schema->refreshTableSchema('staff_oauth_bind');
}

$cleanupData();

$insertStaff = static function (int $uid, int $merchantId, string $loginName, int $status = RbacDefaults::STATUS_ACTIVE) use ($db): void {
    $row = [
        'uid' => $uid,
        'merchant_id' => $merchantId,
        'app_id' => '1',
        'app_ids' => '1',
        'type' => Staff::TYPE_NORMAL,
        'nickname' => 'Smoke Staff ' . $uid,
        'mobile' => '139' . str_pad((string)$uid, 8, '0', STR_PAD_LEFT),
        'email' => '',
        'sex' => Staff::SEX_UNKNOWN,
        'avatar' => '',
        'login_name' => $loginName,
        'login_pwd' => Yii::$app->security->generatePasswordHash('SmokePass-' . $uid),
        'login_salt' => '',
        'dept_id' => 0,
        'status' => $status,
        'superior_id' => 0,
        'superior_id_str' => '',
    ];
    $columns = array_flip($db->schema->getTableSchema('staff')->columnNames);

    $db->createCommand()->insert('staff', array_intersect_key($row, $columns))->execute();
};

$insertBind = static function (int $staffId, int $merchantId, string $openid, string $unionid, int $status = StaffOauthBind::STATUS_ACTIVE) use ($db): int {
    $db->createCommand()->insert('staff_oauth_bind', [
        'merchant_id' => $merchantId,
        'staff_id' => $staffId,
        'openid' => $openid,
        'unionid' => $unionid,
        'type' => StaffOauthBind::TYPE_WECHAT_OPEN,
        'status' => $status,
    ])->execute();

    return (int)$db->getLastInsertID();
};

$staff = static function (int $uid): Staff {
    $model = Staff::find()->andWhere(['uid' => $uid])->one();
    if (!$model instanceof Staff) {
        fwrite(STDERR, 'Missing smoke staff ' . $uid . PHP_EOL);
        exit(1);
    }

    return $model;
};

$service = new StaffOauthBindService();
$insertStaff(916001, $smokeMerchantId, 'oauth_smoke_primary');
$insertStaff(916002, $smokeMerchantId, 'oauth_smoke_other');
$insertStaff(916003, $smokeMerchantId, 'oauth_smoke_disabled', RbacDefaults::STATUS_INACTIVE);

$primaryStaff = $staff(916001);
$otherStaff = $staff(916002);

$status = $service->getWechatOpenBindStatus($primaryStaff);
$assertTrue($status['success'], 'Unbound status lookup should succeed.');
$assertFalse($status['data']['bound'], 'Unbound staff should report bound=false.');
$assertFalse($service->hasActiveWechatOpenBind($primaryStaff), 'Unbound staff should not have an active bind.');
$assertSame([916001 => false], $service->getWechatOpenBindMap([916001], $smokeMerchantId), 'Unbound staff map should be false.');

$missing = $service->findWechatOpenStaff('openid_smoke_missing', 'unionid_smoke_missing');
$assertFalse($missing['success'], 'Unknown WeChat identity should not resolve to staff.');
$assertSame('WECHAT_OPEN_BIND_NOT_FOUND', $missing['code'], 'Unknown WeChat identity should return bind-not-found code.');

$invalidIdentity = $service->bindWechatOpen($primaryStaff, '', 'unionid_smoke_invalid');
$assertFalse($invalidIdentity['success'], 'Blank openid should be rejected.');
$assertSame('WECHAT_OPEN_IDENTITY_INVALID', $invalidIdentity['code'], 'Blank openid should return identity-invalid code.');

$bind = $service->bindWechatOpen($primaryStaff, 'openid_smoke_primary', 'unionid_smoke_primary');
$assertTrue($bind['success'], 'Unique bind should succeed.');
$assertSame('OK', $bind['code'], 'Unique bind should return OK.');
$assertTrue($service->hasActiveWechatOpenBind($primaryStaff), 'Bound staff should have an active bind.');
$assertSame([916001 => true, 916002 => false], $service->getWechatOpenBindMap([916001, 916002], $smokeMerchantId), 'Bind map should include true and false entries.');

$boundStatus = $service->getWechatOpenBindStatus($primaryStaff);
$assertTrue($boundStatus['data']['bound'], 'Bound status should report bound=true.');
$assertSame(916001, $boundStatus['data']['staff_id'], 'Bound status should expose the staff id.');

$found = $service->findWechatOpenStaff('openid_smoke_primary', 'unionid_smoke_primary');
$assertTrue($found['success'], 'Bound WeChat identity should resolve to active staff.');
$assertSame('OK', $found['code'], 'Bound WeChat identity should return OK.');
$assertSame(916001, (int)$found['data']['staff']->uid, 'Bound WeChat identity should return the expected staff.');

$idempotent = $service->bindWechatOpen($primaryStaff, 'openid_smoke_primary', 'unionid_smoke_primary');
$assertTrue($idempotent['success'], 'Binding the same identity again should be idempotent.');
$assertSame('WECHAT_OPEN_ALREADY_BOUND_SELF', $idempotent['code'], 'Idempotent bind should return already-bound-self code.');
$assertSame($bind['data']['bind_id'], $idempotent['data']['bind_id'], 'Idempotent bind should keep the same bind id.');

$changedIdentity = $service->bindWechatOpen($primaryStaff, 'openid_smoke_changed', 'unionid_smoke_changed');
$assertFalse($changedIdentity['success'], 'Binding another identity to the same staff should be rejected.');
$assertSame('WECHAT_OPEN_BOUND_OTHER_IDENTITY', $changedIdentity['code'], 'Same staff with another identity should return other-identity code.');

$otherUsesBoundIdentity = $service->bindWechatOpen($otherStaff, 'openid_smoke_primary', 'unionid_smoke_primary');
$assertFalse($otherUsesBoundIdentity['success'], 'Binding an existing identity to another staff should be rejected.');
$assertSame('WECHAT_OPEN_BOUND_BY_OTHER_STAFF', $otherUsesBoundIdentity['code'], 'Other staff conflict should return bound-by-other-staff code.');

$insertBind(916003, $smokeMerchantId, 'openid_smoke_disabled', 'unionid_smoke_disabled');
$disabled = $service->findWechatOpenStaff('openid_smoke_disabled', 'unionid_smoke_disabled');
$assertFalse($disabled['success'], 'Disabled staff should not be allowed through WeChat login.');
$assertSame('STAFF_DISABLED', $disabled['code'], 'Disabled staff bind should return STAFF_DISABLED.');

$insertBind(916001, $smokeMerchantId, 'openid_smoke_duplicate', 'unionid_smoke_duplicate');
$insertBind(916002, $smokeMerchantId, 'openid_smoke_duplicate', 'unionid_smoke_duplicate');
$duplicated = $service->findWechatOpenStaff('openid_smoke_duplicate', 'unionid_smoke_duplicate');
$assertFalse($duplicated['success'], 'Duplicated active identity binds should be rejected.');
$assertSame('WECHAT_OPEN_BIND_DUPLICATED', $duplicated['code'], 'Duplicated identity binds should return duplicated code.');

$unbind = $service->unbindWechatOpen($primaryStaff);
$assertTrue($unbind['success'], 'Unbind should succeed.');
$assertSame('OK', $unbind['code'], 'Unbind should return OK.');
$assertFalse($service->hasActiveWechatOpenBind($primaryStaff), 'Unbound staff should no longer have an active bind.');
$afterUnbind = $service->findWechatOpenStaff('openid_smoke_primary', 'unionid_smoke_primary');
$assertFalse($afterUnbind['success'], 'Unbound WeChat identity should no longer resolve to staff.');
$assertSame('WECHAT_OPEN_BIND_NOT_FOUND', $afterUnbind['code'], 'Unbound WeChat identity should return bind-not-found code.');

echo "StaffOauthBindService smoke passed.\n";
