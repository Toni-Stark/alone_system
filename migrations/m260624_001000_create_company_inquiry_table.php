<?php

use yii\db\Migration;

/**
 * Creates the inquiry table for the company module's lead/inquiry management (F2).
 */
class m260624_001000_create_company_inquiry_table extends Migration
{
    private string $tableOptions = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    private string $tableName = '{{%inquiry}}';

    public function safeUp()
    {
        $this->createTable($this->tableName, [
            'id'         => $this->primaryKey()->comment('自增ID'),
            'name'       => $this->string(100)->notNull()->comment('联系人姓名'),
            'email'      => $this->string(200)->notNull()->comment('邮箱'),
            'whatsapp'   => $this->string(50)->null()->defaultValue(null)->comment('WhatsApp 号码'),
            'country'    => $this->string(100)->null()->defaultValue(null)->comment('国家/地区'),
            'message'    => $this->text()->notNull()->comment('询盘内容'),
            'product_id' => $this->integer()->null()->defaultValue(null)->comment('关联产品ID（逻辑关联，无外键）'),
            'status'     => $this->tinyInteger()->notNull()->defaultValue(0)->comment('0=待处理 1=跟进中 2=已成交 3=已关闭'),
            'notes'      => $this->text()->null()->defaultValue(null)->comment('跟进备注'),
            'created_at' => $this->integer()->notNull()->comment('创建时间 Unix 时间戳'),
            'updated_at' => $this->integer()->notNull()->comment('更新时间 Unix 时间戳'),
        ], $this->tableOptions . " COMMENT='留言工单'");

        $this->createIndex('idx_status', $this->tableName, 'status');
        $this->createIndex('idx_created_at', $this->tableName, 'created_at');
    }

    public function safeDown()
    {
        $this->dropTable('{{%inquiry}}');
    }
}
