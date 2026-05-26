<?php

use yii\db\Migration;

/**
 * Adds staff-level multi-application authorization source.
 */
class m260526_000400_add_staff_app_ids extends Migration
{
    public function safeUp()
    {
        $table = $this->db->schema->getTableSchema('{{%staff}}', true);
        $hasAppId = $table !== null && isset($table->columns['app_id']);
        $hasAppIds = $table !== null && isset($table->columns['app_ids']);

        if (!$hasAppIds) {
            $column = $this->string(500)->notNull()->defaultValue('')->comment('授权应用ID列表，英文逗号分隔');
            $this->addColumn('{{%staff}}', 'app_ids', $hasAppId ? $column->after('app_id') : $column->after('merchant_id'));
        }

        if ($hasAppId) {
            $this->execute('UPDATE {{%staff}} SET [[app_ids]] = CAST([[app_id]] AS CHAR) WHERE [[app_ids]] = "" AND [[app_id]] > 0');
            $this->dropIndexIfExists('uk_staff_mobile_scope', '{{%staff}}');
            $this->dropColumn('{{%staff}}', 'app_id');
        }

        $this->createIndexIfMissing('uk_staff_mobile_scope', '{{%staff}}', ['merchant_id', 'mobile'], true);
    }

    public function safeDown()
    {
        $table = $this->db->schema->getTableSchema('{{%staff}}', true);
        $hasAppId = $table !== null && isset($table->columns['app_id']);
        $hasAppIds = $table !== null && isset($table->columns['app_ids']);

        if (!$hasAppId) {
            $this->addColumn(
                '{{%staff}}',
                'app_id',
                $this->integer()->unsigned()->notNull()->defaultValue(1)->after('merchant_id')->comment('当前版本固定1')
            );
        }

        if ($hasAppIds) {
            $this->execute('UPDATE {{%staff}} SET [[app_id]] = CAST(SUBSTRING_INDEX([[app_ids]], ",", 1) AS UNSIGNED) WHERE [[app_ids]] <> ""');
            $this->dropColumn('{{%staff}}', 'app_ids');
        }

        $this->dropIndexIfExists('uk_staff_mobile_scope', '{{%staff}}');
        $this->createIndexIfMissing('uk_staff_mobile_scope', '{{%staff}}', ['merchant_id', 'app_id', 'mobile'], true);
    }

    private function dropIndexIfExists(string $name, string $table): void
    {
        if ($this->indexExists($name, $table)) {
            $this->dropIndex($name, $table);
        }
    }

    private function createIndexIfMissing(string $name, string $table, array $columns, bool $unique): void
    {
        if (!$this->indexExists($name, $table)) {
            $this->createIndex($name, $table, $columns, $unique);
        }
    }

    private function indexExists(string $name, string $table): bool
    {
        $rawTable = $this->db->schema->getRawTableName($table);
        $row = $this->db->createCommand(
            'SHOW INDEX FROM ' . $this->db->quoteTableName($rawTable) . ' WHERE Key_name = :name',
            [':name' => $name]
        )->queryOne();

        return $row !== false;
    }
}
