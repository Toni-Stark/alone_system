<?php

use yii\db\Migration;

class m260625_001800_seed_product_children_action extends Migration
{
    private const DEFAULT_MERCHANT_ID = 1;
    private const DEFAULT_APP_ID = 1;
    private const STATUS_ACTIVE = 1;

    public function up(): void
    {
        $now = date('Y-m-d H:i:s');

        if (!$this->actionExistsByUrl('company/product/children')) {
            $this->insert('{{%action}}', [
                'id'             => 1236,
                'merchant_id'    => self::DEFAULT_MERCHANT_ID,
                'app_id'         => self::DEFAULT_APP_ID,
                'level1_name'    => '产品管理',
                'level2_name'    => '产品管理',
                'title'          => '获取子分类',
                'url'            => 'company/product/children',
                'level1_weight'  => 40,
                'level2_weight'  => 10,
                'weight'         => 70,
                'status'         => self::STATUS_ACTIVE,
                'created_time'   => $now,
                'updated_time'   => $now,
            ]);
        }
    }

    public function down(): void
    {
        $this->delete('{{%action}}', ['url' => 'company/product/children']);
    }

    private function actionExistsByUrl(string $url): bool
    {
        return (int)$this->db->createCommand(
            'SELECT COUNT(*) FROM {{%action}} WHERE [[merchant_id]] = :mid AND [[app_id]] = :aid AND [[url]] = :url',
            [':mid' => self::DEFAULT_MERCHANT_ID, ':aid' => self::DEFAULT_APP_ID, ':url' => $url]
        )->queryScalar() > 0;
    }
}
