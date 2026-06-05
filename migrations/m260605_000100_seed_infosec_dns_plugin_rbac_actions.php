<?php

use yii\db\Migration;

/**
 * Seeds RBAC actions for the ICP infosec DNS plugin backend entry.
 */
class m260605_000100_seed_infosec_dns_plugin_rbac_actions extends Migration
{
    private const STATUS_ACTIVE = 1;
    private const DEFAULT_MERCHANT_ID = 0;
    private const DEFAULT_APP_ID = 1;

    private const ACTION = [
        'id' => 1105,
        'level1_name' => 'ICP',
        'level2_name' => '信安漏覆盖',
        'title' => '漏覆盖插件研判入口',
        'url' => 'icp/infosec-dns/verify-iframe',
        'level1_weight' => 20,
        'level2_weight' => 10,
        'weight' => 50,
    ];

    public function safeUp()
    {
        if ($this->actionExistsByUrl(self::ACTION['url'])) {
            return;
        }

        $existingById = $this->findActionById((int)self::ACTION['id']);
        if ($existingById !== false) {
            if ($this->rowMatchesAction($existingById, self::ACTION)) {
                return;
            }

            throw new RuntimeException('RBAC action id ' . self::ACTION['id'] . ' already exists with different data.');
        }

        $now = date('Y-m-d H:i:s');
        $this->insert('{{%action}}', [
            'id' => self::ACTION['id'],
            'level1_name' => self::ACTION['level1_name'],
            'level2_name' => self::ACTION['level2_name'],
            'title' => self::ACTION['title'],
            'url' => self::ACTION['url'],
            'level1_weight' => self::ACTION['level1_weight'],
            'level2_weight' => self::ACTION['level2_weight'],
            'weight' => self::ACTION['weight'],
            'status' => self::STATUS_ACTIVE,
            'merchant_id' => self::DEFAULT_MERCHANT_ID,
            'app_id' => self::DEFAULT_APP_ID,
            'created_time' => $now,
            'updated_time' => $now,
        ]);
    }

    public function safeDown()
    {
        $this->delete('{{%action}}', [
            'id' => self::ACTION['id'],
            'level1_name' => self::ACTION['level1_name'],
            'level2_name' => self::ACTION['level2_name'],
            'title' => self::ACTION['title'],
            'url' => self::ACTION['url'],
            'level1_weight' => self::ACTION['level1_weight'],
            'level2_weight' => self::ACTION['level2_weight'],
            'weight' => self::ACTION['weight'],
            'status' => self::STATUS_ACTIVE,
            'merchant_id' => self::DEFAULT_MERCHANT_ID,
            'app_id' => self::DEFAULT_APP_ID,
        ]);
    }

    private function actionExistsByUrl(string $url): bool
    {
        return $this->db->createCommand(
            'SELECT COUNT(*) FROM {{%action}} WHERE [[merchant_id]] = :merchant_id AND [[app_id]] = :app_id AND [[url]] = :url',
            [
                ':merchant_id' => self::DEFAULT_MERCHANT_ID,
                ':app_id' => self::DEFAULT_APP_ID,
                ':url' => $url,
            ]
        )->queryScalar() > 0;
    }

    private function findActionById(int $id)
    {
        return $this->db->createCommand(
            'SELECT * FROM {{%action}} WHERE [[id]] = :id',
            [':id' => $id]
        )->queryOne();
    }

    private function rowMatchesAction(array $row, array $action): bool
    {
        foreach (['level1_name', 'level2_name', 'title', 'url'] as $field) {
            if ((string)$row[$field] !== (string)$action[$field]) {
                return false;
            }
        }

        foreach (['level1_weight', 'level2_weight', 'weight'] as $field) {
            if ((int)$row[$field] !== (int)$action[$field]) {
                return false;
            }
        }

        return (int)$row['status'] === self::STATUS_ACTIVE
            && (int)$row['merchant_id'] === self::DEFAULT_MERCHANT_ID
            && (int)$row['app_id'] === self::DEFAULT_APP_ID;
    }
}
