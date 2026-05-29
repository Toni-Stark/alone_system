<?php

use yii\db\Migration;

/**
 * Creates the infosec DNS/IP coverage gap table.
 */
class m260529_000700_create_infosec_dns_table extends Migration
{
    private string $tableOptions = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    private string $tableName = '{{%infosec_dns}}';

    public function safeUp()
    {
        if ($this->tableExists($this->tableName)) {
            if ($this->isInfosecDnsTableOwnedByMigration()) {
                return;
            }

            throw new RuntimeException('Table {{%infosec_dns}} already exists but does not match this migration.');
        }

        $this->createTable($this->tableName, [
            'id' => $this->primaryKey()->unsigned()->comment('自增ID'),
            'merchant_id' => $this->integer()->unsigned()->notNull()->defaultValue(0)->comment('商户ID'),
            'third_id' => $this->bigInteger()->unsigned()->notNull()->defaultValue(0)->comment('外部系统数据ID'),
            'dns_index' => $this->string(64)->notNull()->defaultValue('')->comment('DNS文档编号'),
            'batch_no' => $this->string(64)->notNull()->defaultValue('')->comment('批次号'),
            'check_date' => $this->date()->null()->comment('核查日期'),
            'ip' => $this->string(64)->notNull()->defaultValue('')->comment('IP'),
            'ip_type' => $this->tinyInteger()->notNull()->defaultValue(0)->comment('IP类型：4=IPv4，6=IPv6，0=未知'),
            'province_name' => $this->string(64)->notNull()->defaultValue('')->comment('省份名称'),
            'city_name' => $this->string(64)->notNull()->defaultValue('')->comment('城市名称'),
            'isp' => $this->string(32)->notNull()->defaultValue('')->comment('运营商'),
            'is_basis' => $this->tinyInteger()->notNull()->defaultValue(0)->comment('基础数据命中：1=是，0=否'),
            'is_active' => $this->tinyInteger()->notNull()->defaultValue(0)->comment('活跃数据命中：1=是，0=否'),
            'port_active_num' => $this->integer()->unsigned()->notNull()->defaultValue(0)->comment('存活端口数量'),
            'port_active_list' => $this->string(500)->notNull()->defaultValue('')->comment('存活端口明细'),
            'domain_num' => $this->integer()->unsigned()->notNull()->defaultValue(0)->comment('域名数量'),
            'domain_list' => $this->string(1000)->notNull()->defaultValue('')->comment('域名明细'),
            'is_cdn' => $this->tinyInteger()->notNull()->defaultValue(0)->comment('疑似CDN：1=是，0=否'),
            'is_cloud' => $this->tinyInteger()->notNull()->defaultValue(0)->comment('疑似云：1=是，0=否'),
            'is_export' => $this->tinyInteger()->notNull()->defaultValue(0)->comment('导出状态：1=已导出，0=未导出'),
            'filter_status' => $this->smallInteger()->notNull()->defaultValue(-20)->comment('处理状态：-20=待处理，0=处理失败，1=已处理'),
            'reachable_status' => $this->tinyInteger()->notNull()->defaultValue(0)->comment('可访问状态：1=可访问，0=不可访问或未知'),
            'audit_image_url' => $this->string(1000)->notNull()->defaultValue('')->comment('研判截图地址'),
            'image_status' => $this->smallInteger()->notNull()->defaultValue(-2)->comment('截图状态：-2=待截图，0=失败，1=成功'),
            'status' => $this->tinyInteger()->notNull()->defaultValue(1)->comment('业务状态：1=正常，0=废弃，-2=人工删除'),
            'note' => $this->string(2000)->notNull()->defaultValue('')->comment('备注'),
            'created_time' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP')->comment('创建时间'),
            'updated_time' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP')->append('ON UPDATE CURRENT_TIMESTAMP')->comment('更新时间'),
        ], $this->tableOptions . " COMMENT='信安漏覆盖DNS/IP数据'");

        $this->createIndex('uk_infosec_dns_merchant_third', $this->tableName, ['merchant_id', 'third_id'], true);
        $this->createIndex('idx_infosec_dns_merchant_id', $this->tableName, ['merchant_id', 'id']);
        $this->createIndex('idx_infosec_dns_check_date', $this->tableName, ['check_date', 'id']);
        $this->createIndex('idx_infosec_dns_merchant_check', $this->tableName, ['merchant_id', 'check_date', 'id']);
        $this->createIndex('idx_infosec_dns_area_isp', $this->tableName, ['merchant_id', 'province_name', 'city_name', 'isp', 'id']);
        $this->createIndex('idx_infosec_dns_batch', $this->tableName, ['merchant_id', 'batch_no', 'id']);
        $this->createIndex('idx_infosec_dns_filter_export', $this->tableName, ['merchant_id', 'filter_status', 'is_export', 'id']);
        $this->createIndex('idx_infosec_dns_status', $this->tableName, ['merchant_id', 'status', 'filter_status', 'image_status', 'id']);
        $this->createIndex('idx_infosec_dns_created', $this->tableName, ['created_time', 'id']);
        $this->createIndex('idx_infosec_dns_ip', $this->tableName, 'ip');
    }

    public function safeDown()
    {
        if ($this->isInfosecDnsTableOwnedByMigration()) {
            $this->dropTable($this->tableName);
        }
    }

    private function isInfosecDnsTableOwnedByMigration(): bool
    {
        return $this->tableHasColumns($this->tableName, [
            'id',
            'merchant_id',
            'third_id',
            'dns_index',
            'batch_no',
            'check_date',
            'ip',
            'ip_type',
            'province_name',
            'city_name',
            'isp',
            'is_basis',
            'is_active',
            'port_active_num',
            'port_active_list',
            'domain_num',
            'domain_list',
            'is_cdn',
            'is_cloud',
            'is_export',
            'filter_status',
            'reachable_status',
            'audit_image_url',
            'image_status',
            'status',
            'note',
            'created_time',
            'updated_time',
        ]) && $this->tableHasIndexes($this->tableName, [
            'uk_infosec_dns_merchant_third',
            'idx_infosec_dns_merchant_id',
            'idx_infosec_dns_check_date',
            'idx_infosec_dns_merchant_check',
            'idx_infosec_dns_area_isp',
            'idx_infosec_dns_batch',
            'idx_infosec_dns_filter_export',
            'idx_infosec_dns_status',
            'idx_infosec_dns_created',
            'idx_infosec_dns_ip',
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
