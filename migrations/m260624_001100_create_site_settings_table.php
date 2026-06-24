<?php

use yii\db\Migration;

/**
 * Creates the site_settings table for F3 system settings management.
 */
class m260624_001100_create_site_settings_table extends Migration
{
    private string $tableOptions = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    private string $tableName = '{{%site_settings}}';

    public function safeUp()
    {
        $this->createTable($this->tableName, [
            'id'         => $this->primaryKey()->comment('自增ID'),
            'group'      => $this->string(64)->notNull()->defaultValue('')->comment('配置分组'),
            'key'        => $this->string(128)->notNull()->comment('配置键（全局唯一）'),
            'value'      => $this->text()->notNull()->comment('配置值'),
            'created_at' => $this->integer()->notNull()->defaultValue(0)->comment('创建时间 Unix 时间戳'),
            'updated_at' => $this->integer()->notNull()->defaultValue(0)->comment('更新时间 Unix 时间戳'),
        ], $this->tableOptions . " COMMENT='系统配置表'");

        $this->createIndex('uk_key', $this->tableName, 'key', true);
        $this->createIndex('idx_group', $this->tableName, 'group');
    }

    public function safeDown()
    {
        $this->dropTable($this->tableName);
    }
}
