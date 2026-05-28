<?php

namespace app\common\services\auth;

use app\common\models\auth\StaffOauthBind;
use app\common\models\rbac\Staff;
use app\common\services\rbac\RbacDefaults;
use Throwable;
use Yii;
use yii\base\BaseObject;

class StaffOauthBindService extends BaseObject
{
    public function getCurrentStaffBindStatus(): array
    {
        $staff = Yii::$app->staffAuth->getCurrentStaff();
        if (!$staff instanceof Staff) {
            return $this->failure('UNAUTHENTICATED', '请先登录。');
        }

        return $this->getWechatOpenBindStatus($staff);
    }

    public function getWechatOpenBindStatus(Staff $staff): array
    {
        $bind = StaffOauthBind::findActiveWechatOpenByStaff((int)$staff->uid, (int)$staff->merchant_id)
            ->orderBy(['id' => SORT_DESC])
            ->one();

        return [
            'success' => true,
            'code' => 'OK',
            'message' => 'OK',
            'data' => $bind instanceof StaffOauthBind ? $this->formatBindStatus($bind) : [
                'bound' => false,
                'staff_id' => (int)$staff->uid,
                'merchant_id' => (int)$staff->merchant_id,
                'masked_openid' => '',
                'masked_unionid' => '',
            ],
        ];
    }

    public function getWechatOpenBindMap(array $staffIds, ?int $merchantId = null): array
    {
        $ids = $this->normalizeIds($staffIds);
        if ($ids === []) {
            return [];
        }

        $query = StaffOauthBind::findActiveWechatOpen()
            ->select(['staff_id'])
            ->andWhere(['staff_id' => $ids])
            ->distinct();

        if ($merchantId !== null) {
            $query->andWhere(['merchant_id' => $merchantId]);
        }

        $boundIds = $this->normalizeIds($query->column());
        $map = [];
        foreach ($ids as $id) {
            $map[$id] = in_array($id, $boundIds, true);
        }

        return $map;
    }

    public function hasActiveWechatOpenBind(Staff $staff): bool
    {
        return StaffOauthBind::findActiveWechatOpenByStaff((int)$staff->uid, (int)$staff->merchant_id)->exists();
    }

    public function findWechatOpenStaff(string $openid, string $unionid): array
    {
        if (!$this->isValidIdentity($openid, $unionid)) {
            return $this->failure('WECHAT_OPEN_IDENTITY_INVALID', '微信身份不可用，请联系管理员。');
        }

        $binds = StaffOauthBind::findActiveWechatOpenByIdentity($openid, $unionid)
            ->orderBy(['id' => SORT_ASC])
            ->all();

        if ($binds === []) {
            return $this->failure('WECHAT_OPEN_BIND_NOT_FOUND', '微信扫码登录未绑定员工账号。');
        }
        if (count($binds) > 1) {
            Yii::warning([
                'event' => 'wechat_open_bind_duplicated',
                'count' => count($binds),
                'identity' => $this->maskedIdentity($openid, $unionid),
            ], __METHOD__);

            return $this->failure('WECHAT_OPEN_BIND_DUPLICATED', '微信绑定关系异常，请联系管理员。');
        }

        $bind = $binds[0];
        $staff = Staff::findActive((int)$bind->merchant_id)
            ->andWhere(['uid' => (int)$bind->staff_id])
            ->one();
        if (!$staff instanceof Staff) {
            return $this->failure('STAFF_DISABLED', '账号已禁用。');
        }

        return [
            'success' => true,
            'code' => 'OK',
            'message' => 'OK',
            'data' => [
                'staff' => $staff,
                'bind_id' => (int)$bind->id,
            ],
        ];
    }

    public function bindWechatOpen(Staff $staff, string $openid, string $unionid): array
    {
        if (!$this->isValidIdentity($openid, $unionid)) {
            return $this->failure('WECHAT_OPEN_IDENTITY_INVALID', '微信身份不可用，请联系管理员。');
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $staffId = (int)$staff->uid;
            $merchantId = (int)$staff->merchant_id;
            $currentBinds = StaffOauthBind::findActiveWechatOpenByStaff($staffId, $merchantId)
                ->orderBy(['id' => SORT_ASC])
                ->all();

            foreach ($currentBinds as $bind) {
                if ($this->sameIdentity($bind, $openid, $unionid)) {
                    $transaction->commit();

                    return $this->success('WECHAT_OPEN_ALREADY_BOUND_SELF', '微信扫码登录已绑定。', [
                        'bound' => true,
                        'bind_id' => (int)$bind->id,
                    ]);
                }

                $transaction->rollBack();

                return $this->failure('WECHAT_OPEN_BOUND_OTHER_IDENTITY', '当前账号已绑定其他微信，请先解绑。');
            }

            $identityBinds = StaffOauthBind::findActiveWechatOpenByIdentity($openid, $unionid)
                ->orderBy(['id' => SORT_ASC])
                ->all();
            foreach ($identityBinds as $bind) {
                if ((int)$bind->staff_id !== $staffId || (int)$bind->merchant_id !== $merchantId) {
                    $transaction->rollBack();

                    return $this->failure('WECHAT_OPEN_BOUND_BY_OTHER_STAFF', '该微信已绑定其他账号。');
                }
            }

            if (count($identityBinds) > 1) {
                $transaction->rollBack();

                return $this->failure('WECHAT_OPEN_BIND_DUPLICATED', '微信绑定关系异常，请联系管理员。');
            }

            $bind = StaffOauthBind::find()
                ->andWhere([
                    'merchant_id' => $merchantId,
                    'staff_id' => $staffId,
                    'openid' => $openid,
                    'unionid' => $unionid,
                    'type' => StaffOauthBind::TYPE_WECHAT_OPEN,
                ])
                ->orderBy(['id' => SORT_DESC])
                ->one();

            if (!$bind instanceof StaffOauthBind) {
                $bind = new StaffOauthBind([
                    'merchant_id' => $merchantId,
                    'staff_id' => $staffId,
                    'openid' => $openid,
                    'unionid' => $unionid,
                    'type' => StaffOauthBind::TYPE_WECHAT_OPEN,
                ]);
            }
            $bind->status = StaffOauthBind::STATUS_ACTIVE;

            if (!$bind->save()) {
                $transaction->rollBack();

                return $this->failure('WECHAT_OPEN_BIND_SAVE_FAILED', '微信绑定失败，请稍后重试。');
            }

            $transaction->commit();

            return $this->success('OK', '微信扫码登录绑定成功。', [
                'bound' => true,
                'bind_id' => (int)$bind->id,
            ]);
        } catch (Throwable $e) {
            $transaction->rollBack();
            Yii::error([
                'event' => 'wechat_open_bind_exception',
                'type' => get_class($e),
            ], __METHOD__);

            return $this->failure('WECHAT_OPEN_BIND_SAVE_FAILED', '微信绑定失败，请稍后重试。');
        }
    }

    public function unbindWechatOpen(Staff $staff): array
    {
        $transaction = Yii::$app->db->beginTransaction();
        try {
            $binds = StaffOauthBind::findActiveWechatOpenByStaff((int)$staff->uid, (int)$staff->merchant_id)->all();
            foreach ($binds as $bind) {
                $bind->status = StaffOauthBind::STATUS_INACTIVE;
                if (!$bind->save()) {
                    $transaction->rollBack();

                    return $this->failure('WECHAT_OPEN_UNBIND_SAVE_FAILED', '微信解绑失败，请稍后重试。');
                }
            }

            $transaction->commit();

            return $this->success('OK', '微信扫码登录已解绑。', [
                'bound' => false,
            ]);
        } catch (Throwable $e) {
            $transaction->rollBack();
            Yii::error([
                'event' => 'wechat_open_unbind_exception',
                'type' => get_class($e),
            ], __METHOD__);

            return $this->failure('WECHAT_OPEN_UNBIND_SAVE_FAILED', '微信解绑失败，请稍后重试。');
        }
    }

    private function formatBindStatus(StaffOauthBind $bind): array
    {
        return [
            'bound' => true,
            'bind_id' => (int)$bind->id,
            'staff_id' => (int)$bind->staff_id,
            'merchant_id' => (int)$bind->merchant_id,
            'masked_openid' => $bind->getMaskedOpenid(),
            'masked_unionid' => $bind->getMaskedUnionid(),
            'updated_time' => (string)$bind->updated_time,
        ];
    }

    private function sameIdentity(StaffOauthBind $bind, string $openid, string $unionid): bool
    {
        return hash_equals((string)$bind->openid, $openid) && hash_equals((string)$bind->unionid, $unionid);
    }

    private function isValidIdentity(string $openid, string $unionid): bool
    {
        return trim($openid) !== '' && trim($unionid) !== '';
    }

    private function maskedIdentity(string $openid, string $unionid): array
    {
        return [
            'openid' => $this->mask($openid),
            'unionid' => $this->mask($unionid),
        ];
    }

    private function mask(string $value): string
    {
        $length = strlen($value);
        if ($length <= 8) {
            return $value === '' ? '' : str_repeat('*', $length);
        }

        return substr($value, 0, 4) . str_repeat('*', max(4, $length - 8)) . substr($value, -4);
    }

    private function normalizeIds(array $items): array
    {
        $ids = [];
        foreach ($items as $item) {
            $id = (int)$item;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }

        ksort($ids);

        return array_values($ids);
    }

    private function success(string $code, string $message, array $data = []): array
    {
        return [
            'success' => true,
            'code' => $code,
            'message' => $message,
            'data' => $data,
        ];
    }

    private function failure(string $code, string $message): array
    {
        return [
            'success' => false,
            'code' => $code,
            'message' => $message,
            'data' => [],
        ];
    }
}
