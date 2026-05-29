<?php

use yii\db\Migration;

/**
 * Creates application access and error log tables.
 */
class m260529_000600_create_app_log_tables extends Migration
{
    private string $tableOptions = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

    public function safeUp()
    {
        if (!$this->tableExists('{{%app_access_log}}')) {
            $this->createAccessLogTable();
        }

        if (!$this->tableExists('{{%app_err_logs}}')) {
            $this->createErrLogTable();
        }
    }

    public function safeDown()
    {
        if ($this->isAccessLogTableOwnedByMigration()) {
            $this->dropTable('{{%app_access_log}}');
        }

        if ($this->isErrLogTableOwnedByMigration()) {
            $this->dropTable('{{%app_err_logs}}');
        }
    }

    private function createAccessLogTable(): void
    {
        $this->createTable('{{%app_access_log}}', [
            'id' => $this->primaryKey()->unsigned()->comment('访问日志ID'),
            'merchant_id' => $this->integer()->unsigned()->notNull()->defaultValue(0)->comment('商户ID'),
            'app_id' => $this->integer()->unsigned()->notNull()->defaultValue(0)->comment('应用ID'),
            'staff_id' => $this->integer()->unsigned()->notNull()->defaultValue(0)->comment('员工ID'),
            'staff_name' => $this->string(100)->notNull()->defaultValue('')->comment('员工展示名'),
            'referer_url' => $this->string(1000)->notNull()->defaultValue('')->comment('来源URL'),
            'target_url' => $this->string(1000)->notNull()->defaultValue('')->comment('目标URL'),
            'query_params' => $this->string(10000)->notNull()->defaultValue('')->comment('脱敏后的GET和POST参数'),
            'ua' => $this->string(500)->notNull()->defaultValue('')->comment('User-Agent'),
            'ip' => $this->string(64)->notNull()->defaultValue('')->comment('客户端IP'),
            'ip_desc' => $this->string(100)->notNull()->defaultValue('')->comment('IP归属地描述，当前可为空'),
            'note' => $this->string(1000)->notNull()->defaultValue('')->comment('JSON格式备注字段'),
            'created_time' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP')->comment('创建时间'),
        ], $this->tableOptions . " COMMENT='后台员工访问日志'");

        $this->createIndex('idx_access_staff_time', '{{%app_access_log}}', ['staff_id', 'created_time']);
        $this->createIndex('idx_access_app_time', '{{%app_access_log}}', ['app_id', 'created_time']);
        $this->createIndex('idx_access_merchant_time', '{{%app_access_log}}', ['merchant_id', 'created_time']);
        $this->createIndex('idx_access_created_time', '{{%app_access_log}}', 'created_time');
    }

    private function createErrLogTable(): void
    {
        $this->createTable('{{%app_err_logs}}', [
            'id' => $this->primaryKey()->unsigned()->comment('错误日志ID'),
            'app_name' => $this->string(50)->notNull()->defaultValue('')->comment('应用或模块名称'),
            'merchant_id' => $this->integer()->unsigned()->notNull()->defaultValue(0)->comment('商户ID'),
            'request_uri' => $this->string(1000)->notNull()->defaultValue('')->comment('请求URI'),
            'referer' => $this->string(1000)->notNull()->defaultValue('')->comment('来源URL'),
            'content' => $this->string(5000)->notNull()->defaultValue('')->comment('脱敏后的错误摘要'),
            'ip' => $this->string(64)->notNull()->defaultValue('')->comment('客户端IP'),
            'ua' => $this->string(1000)->notNull()->defaultValue('')->comment('User-Agent'),
            'cookies' => $this->string(1000)->notNull()->defaultValue('')->comment('脱敏后的Cookie摘要'),
            'created_time' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP')->comment('创建时间'),
        ], $this->tableOptions . " COMMENT='后台错误日志'");

        $this->createIndex('idx_err_app_time', '{{%app_err_logs}}', ['app_name', 'created_time']);
        $this->createIndex('idx_err_merchant_time', '{{%app_err_logs}}', ['merchant_id', 'created_time']);
        $this->createIndex('idx_err_created_time', '{{%app_err_logs}}', 'created_time');
    }

    private function isAccessLogTableOwnedByMigration(): bool
    {
        return $this->tableHasColumns('{{%app_access_log}}', [
            'id',
            'merchant_id',
            'app_id',
            'staff_id',
            'staff_name',
            'referer_url',
            'target_url',
            'query_params',
            'ua',
            'ip',
            'ip_desc',
            'note',
            'created_time',
        ]) && $this->tableHasIndexes('{{%app_access_log}}', [
            'idx_access_staff_time',
            'idx_access_app_time',
            'idx_access_merchant_time',
            'idx_access_created_time',
        ]);
    }

    private function isErrLogTableOwnedByMigration(): bool
    {
        return $this->tableHasColumns('{{%app_err_logs}}', [
            'id',
            'app_name',
            'merchant_id',
            'request_uri',
            'referer',
            'content',
            'ip',
            'ua',
            'cookies',
            'created_time',
        ]) && $this->tableHasIndexes('{{%app_err_logs}}', [
            'idx_err_app_time',
            'idx_err_merchant_time',
            'idx_err_created_time',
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
