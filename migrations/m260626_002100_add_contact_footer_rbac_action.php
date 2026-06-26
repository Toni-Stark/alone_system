<?php

use yii\db\Migration;

class m260626_002100_add_contact_footer_rbac_action extends Migration
{
    private const DEFAULT_MERCHANT_ID = 0;
    private const DEFAULT_APP_ID = 1;

    public function safeUp()
    {
        $now = date('Y-m-d H:i:s');
        $this->insert('{{%app_rbac_actions}}', [
            'id'              => 1213,
            'merchant_id'     => self::DEFAULT_MERCHANT_ID,
            'app_id'          => self::DEFAULT_APP_ID,
            'level1_name'     => '系统设置',
            'level2_name'     => '系统设置',
            'title'           => '联系 & 页脚设置',
            'url'             => 'company/settings/contact-footer',
            'level1_weight'   => 20,
            'level2_weight'   => 10,
            'weight'          => 5,
            'status'          => 1,
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);
    }

    public function safeDown()
    {
        $this->delete('{{%app_rbac_actions}}', ['id' => 1213]);
    }
}
