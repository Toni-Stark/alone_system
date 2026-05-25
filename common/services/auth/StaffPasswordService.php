<?php

namespace app\common\services\auth;

use app\common\models\rbac\Staff;
use Yii;

class StaffPasswordService
{
    public static function validateStaffPassword(Staff $staff, string $password): bool
    {
        return self::validateHash(
            $password,
            (string)$staff->login_pwd,
            (string)$staff->login_salt
        );
    }

    public static function validateHash(string $password, string $passwordHash, string $loginSalt = ''): bool
    {
        if ($password === '' || $passwordHash === '') {
            return false;
        }

        if (self::validateYiiHash($password, $passwordHash)) {
            return true;
        }

        return self::validateLegacyHash($password, $passwordHash, $loginSalt);
    }

    public static function validateYiiHash(string $password, string $passwordHash): bool
    {
        try {
            return Yii::$app->security->validatePassword($password, $passwordHash);
        } catch (\Throwable $exception) {
            return false;
        }
    }

    public static function validateLegacyHash(string $password, string $passwordHash, string $loginSalt): bool
    {
        $legacyHash = md5($password . md5($loginSalt));

        return hash_equals($passwordHash, $legacyHash);
    }
}
