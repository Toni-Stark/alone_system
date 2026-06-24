<?php

use yii\db\Migration;

/**
 * Creates product_category, product, product_image tables for F4 product management (§3.1).
 */
class m260624_001200_create_product_tables extends Migration
{
    private string $tableOptions = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

    public function safeUp()
    {
        $this->createTable('{{%product_category}}', [
            'id'            => $this->primaryKey()->comment('自增ID'),
            'parent_id'     => $this->integer()->notNull()->defaultValue(0)->comment('父分类ID，0=顶级'),
            'level'         => $this->tinyInteger()->notNull()->comment('层级 1/2/3'),
            'name'          => $this->string(200)->notNull()->comment('分类名称'),
            'image'         => $this->string(500)->null()->defaultValue(null)->comment('分类图片'),
            'panel_columns' => $this->tinyInteger()->notNull()->defaultValue(3)->comment('面板列数 1~4'),
            'full_width'    => $this->tinyInteger()->notNull()->defaultValue(0)->comment('是否全宽 0/1'),
            'sort'          => $this->integer()->notNull()->defaultValue(0)->comment('排序权重'),
            'status'        => $this->tinyInteger()->notNull()->defaultValue(1)->comment('1=显示 0=隐藏'),
        ], $this->tableOptions . " COMMENT='产品分类'");

        $this->createIndex('idx_parent_id', '{{%product_category}}', 'parent_id');
        $this->createIndex('idx_sort', '{{%product_category}}', 'sort');

        $this->createTable('{{%product}}', [
            'id'          => $this->primaryKey()->comment('自增ID'),
            'category_id' => $this->integer()->notNull()->comment('分类ID（逻辑关联，无外键）'),
            'name'        => $this->string(500)->notNull()->comment('产品名称'),
            'cover_image' => $this->string(500)->notNull()->comment('封面图路径'),
            'spec_tags'   => $this->string(1000)->null()->defaultValue(null)->comment('规格标签，逗号分隔'),
            'description' => 'MEDIUMTEXT DEFAULT NULL COMMENT \'产品详情富文本\'',
            'layout_flag' => $this->string(50)->null()->defaultValue(null)->comment('前台布局标识'),
            'is_top'      => $this->tinyInteger()->notNull()->defaultValue(0)->comment('是否置顶 0/1'),
            'status'      => $this->tinyInteger()->notNull()->defaultValue(1)->comment('1=上架 0=下架'),
            'sort'        => $this->integer()->notNull()->defaultValue(0)->comment('排序权重'),
            'created_at'  => $this->integer()->notNull()->comment('创建时间 Unix 时间戳'),
            'updated_at'  => $this->integer()->notNull()->comment('更新时间 Unix 时间戳'),
        ], $this->tableOptions . " COMMENT='产品'");

        $this->createIndex('idx_category_id', '{{%product}}', 'category_id');
        $this->createIndex('idx_status', '{{%product}}', 'status');
        $this->createIndex('idx_is_top', '{{%product}}', 'is_top');
        $this->createIndex('idx_sort', '{{%product}}', 'sort');

        $this->createTable('{{%product_image}}', [
            'id'         => $this->primaryKey()->comment('自增ID'),
            'product_id' => $this->integer()->notNull()->comment('产品ID（逻辑关联，无外键）'),
            'url'        => $this->string(500)->notNull()->comment('图片路径'),
            'sort'       => $this->integer()->notNull()->defaultValue(0)->comment('排序权重'),
        ], $this->tableOptions . " COMMENT='产品相册'");

        $this->createIndex('idx_product_id', '{{%product_image}}', 'product_id');
    }

    public function safeDown()
    {
        $this->dropTable('{{%product_image}}');
        $this->dropTable('{{%product}}');
        $this->dropTable('{{%product_category}}');
    }
}
