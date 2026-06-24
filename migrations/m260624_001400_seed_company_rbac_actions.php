<?php

use yii\db\Migration;

/**
 * Seeds P0 RBAC actions for company module: inquiry, settings, product-category, product, upload, staff.
 */
class m260624_001400_seed_company_rbac_actions extends Migration
{
    private const STATUS_ACTIVE = 1;
    private const DEFAULT_MERCHANT_ID = 0;
    private const DEFAULT_APP_ID = 1;

    private const ACTIONS = [
        // 留言工单
        [
            'id' => 1200,
            'level1_name' => '留言工单',
            'level2_name' => '留言工单',
            'title' => '留言列表',
            'url' => 'company/inquiry/index',
            'level1_weight' => 10,
            'level2_weight' => 10,
            'weight' => 10,
        ],
        [
            'id' => 1201,
            'level1_name' => '留言工单',
            'level2_name' => '留言工单',
            'title' => '留言详情',
            'url' => 'company/inquiry/view',
            'level1_weight' => 10,
            'level2_weight' => 10,
            'weight' => 20,
        ],
        [
            'id' => 1202,
            'level1_name' => '留言工单',
            'level2_name' => '留言工单',
            'title' => '更新留言状态',
            'url' => 'company/inquiry/update-status',
            'level1_weight' => 10,
            'level2_weight' => 10,
            'weight' => 30,
        ],
        [
            'id' => 1203,
            'level1_name' => '留言工单',
            'level2_name' => '留言工单',
            'title' => '删除留言',
            'url' => 'company/inquiry/delete',
            'level1_weight' => 10,
            'level2_weight' => 10,
            'weight' => 40,
        ],
        // 系统设置
        [
            'id' => 1210,
            'level1_name' => '系统设置',
            'level2_name' => '系统设置',
            'title' => '联系方式设置',
            'url' => 'company/settings/contact',
            'level1_weight' => 20,
            'level2_weight' => 10,
            'weight' => 10,
        ],
        [
            'id' => 1211,
            'level1_name' => '系统设置',
            'level2_name' => '系统设置',
            'title' => '底部内容设置',
            'url' => 'company/settings/footer',
            'level1_weight' => 20,
            'level2_weight' => 10,
            'weight' => 20,
        ],
        [
            'id' => 1212,
            'level1_name' => '系统设置',
            'level2_name' => '系统设置',
            'title' => '通知设置',
            'url' => 'company/settings/notification',
            'level1_weight' => 20,
            'level2_weight' => 10,
            'weight' => 30,
        ],
        // 产品分类
        [
            'id' => 1220,
            'level1_name' => '产品分类',
            'level2_name' => '产品分类',
            'title' => '产品分类列表',
            'url' => 'company/product-category/index',
            'level1_weight' => 30,
            'level2_weight' => 10,
            'weight' => 10,
        ],
        [
            'id' => 1221,
            'level1_name' => '产品分类',
            'level2_name' => '产品分类',
            'title' => '新增产品分类',
            'url' => 'company/product-category/create',
            'level1_weight' => 30,
            'level2_weight' => 10,
            'weight' => 20,
        ],
        [
            'id' => 1222,
            'level1_name' => '产品分类',
            'level2_name' => '产品分类',
            'title' => '编辑产品分类',
            'url' => 'company/product-category/update',
            'level1_weight' => 30,
            'level2_weight' => 10,
            'weight' => 30,
        ],
        [
            'id' => 1223,
            'level1_name' => '产品分类',
            'level2_name' => '产品分类',
            'title' => '删除产品分类',
            'url' => 'company/product-category/delete',
            'level1_weight' => 30,
            'level2_weight' => 10,
            'weight' => 40,
        ],
        // 产品管理
        [
            'id' => 1230,
            'level1_name' => '产品管理',
            'level2_name' => '产品管理',
            'title' => '产品列表',
            'url' => 'company/product/index',
            'level1_weight' => 40,
            'level2_weight' => 10,
            'weight' => 10,
        ],
        [
            'id' => 1231,
            'level1_name' => '产品管理',
            'level2_name' => '产品管理',
            'title' => '新增产品',
            'url' => 'company/product/create',
            'level1_weight' => 40,
            'level2_weight' => 10,
            'weight' => 20,
        ],
        [
            'id' => 1232,
            'level1_name' => '产品管理',
            'level2_name' => '产品管理',
            'title' => '编辑产品',
            'url' => 'company/product/update',
            'level1_weight' => 40,
            'level2_weight' => 10,
            'weight' => 30,
        ],
        [
            'id' => 1233,
            'level1_name' => '产品管理',
            'level2_name' => '产品管理',
            'title' => '删除产品',
            'url' => 'company/product/delete',
            'level1_weight' => 40,
            'level2_weight' => 10,
            'weight' => 40,
        ],
        [
            'id' => 1234,
            'level1_name' => '产品管理',
            'level2_name' => '产品管理',
            'title' => '批量操作产品',
            'url' => 'company/product/batch',
            'level1_weight' => 40,
            'level2_weight' => 10,
            'weight' => 50,
        ],
        [
            'id' => 1235,
            'level1_name' => '产品管理',
            'level2_name' => '产品管理',
            'title' => '上传图片',
            'url' => 'company/upload/image',
            'level1_weight' => 40,
            'level2_weight' => 10,
            'weight' => 60,
        ],
        // 员工管理
        [
            'id' => 1240,
            'level1_name' => '员工管理',
            'level2_name' => '员工管理',
            'title' => '重置员工密码',
            'url' => 'home/rbac/staff/reset-password',
            'level1_weight' => 50,
            'level2_weight' => 10,
            'weight' => 10,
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
