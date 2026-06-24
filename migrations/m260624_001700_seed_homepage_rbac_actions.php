<?php

use yii\db\Migration;

/**
 * Seeds P1 RBAC actions for homepage management and client cases.
 */
class m260624_001700_seed_homepage_rbac_actions extends Migration
{
    private const STATUS_ACTIVE = 1;
    private const DEFAULT_MERCHANT_ID = 0;
    private const DEFAULT_APP_ID = 1;

    private const ACTIONS = [
        [
            'id' => 1250,
            'level1_name' => '首页管理',
            'level2_name' => '首页内容',
            'title' => '轮播横幅编辑',
            'url' => 'company/homepage/banner',
            'level1_weight' => 60,
            'level2_weight' => 10,
            'weight' => 10,
        ],
        [
            'id' => 1251,
            'level1_name' => '首页管理',
            'level2_name' => '首页内容',
            'title' => '统计数字编辑',
            'url' => 'company/homepage/stats',
            'level1_weight' => 60,
            'level2_weight' => 10,
            'weight' => 20,
        ],
        [
            'id' => 1252,
            'level1_name' => '首页管理',
            'level2_name' => '首页内容',
            'title' => '流程步骤编辑',
            'url' => 'company/homepage/process',
            'level1_weight' => 60,
            'level2_weight' => 10,
            'weight' => 30,
        ],
        [
            'id' => 1253,
            'level1_name' => '首页管理',
            'level2_name' => '首页内容',
            'title' => '优势卡片编辑',
            'url' => 'company/homepage/advantage',
            'level1_weight' => 60,
            'level2_weight' => 10,
            'weight' => 40,
        ],
        [
            'id' => 1254,
            'level1_name' => '首页管理',
            'level2_name' => '工厂信息',
            'title' => '工厂信息编辑',
            'url' => 'company/homepage/factory',
            'level1_weight' => 60,
            'level2_weight' => 20,
            'weight' => 10,
        ],
        [
            'id' => 1260,
            'level1_name' => '客户案例',
            'level2_name' => '客户案例',
            'title' => '案例列表',
            'url' => 'company/case/index',
            'level1_weight' => 70,
            'level2_weight' => 10,
            'weight' => 10,
        ],
        [
            'id' => 1261,
            'level1_name' => '客户案例',
            'level2_name' => '客户案例',
            'title' => '新增案例',
            'url' => 'company/case/create',
            'level1_weight' => 70,
            'level2_weight' => 10,
            'weight' => 20,
        ],
        [
            'id' => 1262,
            'level1_name' => '客户案例',
            'level2_name' => '客户案例',
            'title' => '编辑案例',
            'url' => 'company/case/update',
            'level1_weight' => 70,
            'level2_weight' => 10,
            'weight' => 30,
        ],
        [
            'id' => 1263,
            'level1_name' => '客户案例',
            'level2_name' => '客户案例',
            'title' => '删除案例',
            'url' => 'company/case/delete',
            'level1_weight' => 70,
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
            $this->delete('{{%action}}', ['url' => $action['url']]);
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
