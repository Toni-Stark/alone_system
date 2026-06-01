<?php

use yii\db\Migration;

/**
 * Seeds RBAC actions for ICP infosec DNS coverage gap pages.
 */
class m260529_000800_seed_infosec_dns_rbac_actions extends Migration
{
    private const STATUS_ACTIVE = 1;
    private const DEFAULT_MERCHANT_ID = 0;
    private const DEFAULT_APP_ID = 1;

    private const ACTIONS = [
        [
            'id' => 1101,
            'level1_name' => 'ICP',
            'level2_name' => '信安漏覆盖',
            'title' => '漏覆盖数据列表',
            'url' => 'icp/infosec-dns/index',
            'level1_weight' => 20,
            'level2_weight' => 10,
            'weight' => 10,
        ],
        [
            'id' => 1102,
            'level1_name' => 'ICP',
            'level2_name' => '信安漏覆盖',
            'title' => '漏覆盖数据导出',
            'url' => 'icp/infosec-dns/export',
            'level1_weight' => 20,
            'level2_weight' => 10,
            'weight' => 20,
        ],
        [
            'id' => 1103,
            'level1_name' => 'ICP',
            'level2_name' => '信安漏覆盖',
            'title' => '漏覆盖数据状态操作',
            'url' => 'icp/infosec-dns/batch-status',
            'level1_weight' => 20,
            'level2_weight' => 10,
            'weight' => 30,
        ],
        [
            'id' => 1104,
            'level1_name' => 'ICP',
            'level2_name' => '信安漏覆盖',
            'title' => '漏覆盖数据辅助研判',
            'url' => 'icp/infosec-dns/audit-helper',
            'level1_weight' => 20,
            'level2_weight' => 10,
            'weight' => 40,
        ],
    ];

    public function safeUp()
    {
        $now = date('Y-m-d H:i:s');

        foreach (self::ACTIONS as $action) {
            if ($this->actionExistsByUrl($action['url'])) {
                continue;
            }

            $existingById = $this->findActionById((int)$action['id']);
            if ($existingById !== false) {
                if ($this->rowMatchesAction($existingById, $action)) {
                    continue;
                }

                throw new RuntimeException('RBAC action id ' . $action['id'] . ' already exists with different data.');
            }

            $this->insert('{{%action}}', [
                'id' => $action['id'],
                'level1_name' => $action['level1_name'],
                'level2_name' => $action['level2_name'],
                'title' => $action['title'],
                'url' => $action['url'],
                'level1_weight' => $action['level1_weight'],
                'level2_weight' => $action['level2_weight'],
                'weight' => $action['weight'],
                'status' => self::STATUS_ACTIVE,
                'merchant_id' => self::DEFAULT_MERCHANT_ID,
                'app_id' => self::DEFAULT_APP_ID,
                'created_time' => $now,
                'updated_time' => $now,
            ]);
        }
    }

    public function safeDown()
    {
        foreach (self::ACTIONS as $action) {
            $this->delete('{{%action}}', [
                'id' => $action['id'],
                'level1_name' => $action['level1_name'],
                'level2_name' => $action['level2_name'],
                'title' => $action['title'],
                'url' => $action['url'],
                'level1_weight' => $action['level1_weight'],
                'level2_weight' => $action['level2_weight'],
                'weight' => $action['weight'],
                'status' => self::STATUS_ACTIVE,
                'merchant_id' => self::DEFAULT_MERCHANT_ID,
                'app_id' => self::DEFAULT_APP_ID,
            ]);
        }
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
