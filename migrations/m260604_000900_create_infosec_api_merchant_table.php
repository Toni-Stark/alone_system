<?php

use yii\db\Migration;

/**
 * Creates independent merchant credentials for infosec API authentication.
 */
class m260604_000900_create_infosec_api_merchant_table extends Migration
{
    private string $tableOptions = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    private string $tableName = '{{%infosec_api_merchant}}';

    public function safeUp()
    {
        if ($this->tableExists($this->tableName)) {
            if ($this->isInfosecApiMerchantTableOwnedByMigration()) {
                return;
            }

            throw new RuntimeException('Table {{%infosec_api_merchant}} already exists but does not match this migration.');
        }

        $this->createTable($this->tableName, [
            'id' => $this->primaryKey()->unsigned()->comment('自增ID'),
            'merchant_id' => $this->integer()->unsigned()->notNull()->defaultValue(0)->comment('商户ID'),
            'merchant_name' => $this->string(128)->notNull()->defaultValue('')->comment('商户名称'),
            'app_key' => $this->string(128)->notNull()->defaultValue('')->comment('API App Key'),
            'secret' => $this->string(255)->notNull()->defaultValue('')->comment('API Secret'),
            'status' => $this->tinyInteger()->notNull()->defaultValue(1)->comment('状态：1=启用，0=禁用'),
            'allow_fixture_state_fields' => $this->tinyInteger()->notNull()->defaultValue(0)->comment('允许夹具写入状态字段：1=是，0=否'),
            'note' => $this->string(2000)->notNull()->defaultValue('')->comment('备注'),
            'created_time' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP')->comment('创建时间'),
            'updated_time' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP')->append('ON UPDATE CURRENT_TIMESTAMP')->comment('更新时间'),
        ], $this->tableOptions . " COMMENT='信安API商户凭证'");

        $this->createIndex('uk_infosec_api_merchant_app_key', $this->tableName, 'app_key', true);
        $this->createIndex('idx_infosec_api_merchant_merchant_id', $this->tableName, ['merchant_id', 'id']);
        $this->createIndex('idx_infosec_api_merchant_status', $this->tableName, ['status', 'id']);
    }

    public function safeDown()
    {
        if ($this->isInfosecApiMerchantTableOwnedByMigration()) {
            $this->dropTable($this->tableName);
        }
    }

    private function isInfosecApiMerchantTableOwnedByMigration(): bool
    {
        return $this->tableHasColumns($this->tableName, [
            'id',
            'merchant_id',
            'merchant_name',
            'app_key',
            'secret',
            'status',
            'allow_fixture_state_fields',
            'note',
            'created_time',
            'updated_time',
        ]) && $this->tableHasIndexes($this->tableName, [
            'uk_infosec_api_merchant_app_key',
            'idx_infosec_api_merchant_merchant_id',
            'idx_infosec_api_merchant_status',
        ]);
    }

    private function tableExists(string $table): bool
    {
        return $this->db->schema->getTableSchema($table, true) !== null;
    }

    private function tableHasColumns(string $table, array $columns): bool
    {
        $schema = $this->db->schema->getTableSchema($table, true);

        if ($schema === null) {
            return false;
        }

        foreach ($columns as $column) {
            if (!isset($schema->columns[$column])) {
                return false;
            }
        }

        return true;
    }

    private function tableHasIndexes(string $table, array $indexes): bool
    {
        foreach ($indexes as $index) {
            if (!$this->indexExists($index, $table)) {
                return false;
            }
        }

        return true;
    }

    private function indexExists(string $name, string $table): bool
    {
        if (!$this->tableExists($table)) {
            return false;
        }

        $rawTable = $this->db->schema->getRawTableName($table);
        $row = $this->db->createCommand(
            'SHOW INDEX FROM ' . $this->db->quoteTableName($rawTable) . ' WHERE Key_name = :name',
            [':name' => $name]
        )->queryOne();

        return $row !== false;
    }
}
