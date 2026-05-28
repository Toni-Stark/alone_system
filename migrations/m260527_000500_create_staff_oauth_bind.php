<?php

use yii\db\Migration;

/**
 * Creates staff OAuth binding records for WeChat Open Platform login.
 */
class m260527_000500_create_staff_oauth_bind extends Migration
{
    private string $tableOptions = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

    public function safeUp()
    {
        $this->createTable('{{%staff_oauth_bind}}', [
            'id' => $this->primaryKey()->unsigned()->comment('主键ID'),
            'merchant_id' => $this->bigInteger()->unsigned()->notNull()->defaultValue(0)->comment('员工所属商户，当前版本默认0'),
            'staff_id' => $this->integer()->unsigned()->notNull()->defaultValue(0)->comment('员工ID，对应staff.uid'),
            'openid' => $this->string(128)->notNull()->defaultValue('')->comment('微信开放平台openid'),
            'unionid' => $this->string(128)->notNull()->defaultValue('')->comment('微信开放平台unionid'),
            'type' => $this->string(32)->notNull()->defaultValue('')->comment('绑定类型，wechat_open表示微信开放平台扫码登录'),
            'status' => $this->tinyInteger()->notNull()->defaultValue(1)->comment('1有效 0无效'),
            'created_time' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
            'updated_time' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP')->append('ON UPDATE CURRENT_TIMESTAMP'),
        ], $this->tableOptions . " COMMENT='员工第三方登录绑定表'");

        $this->createIndex(
            'idx_staff_oauth_bind_staff',
            '{{%staff_oauth_bind}}',
            ['merchant_id', 'staff_id', 'type', 'status']
        );
        $this->createIndex(
            'idx_staff_oauth_bind_identity',
            '{{%staff_oauth_bind}}',
            ['type', 'openid', 'unionid', 'status']
        );
        $this->createIndex('idx_staff_oauth_bind_updated', '{{%staff_oauth_bind}}', 'updated_time');
    }

    public function safeDown()
    {
        $this->dropTable('{{%staff_oauth_bind}}');
    }
}
