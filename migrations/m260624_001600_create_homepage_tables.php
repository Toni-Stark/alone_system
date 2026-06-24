<?php

use yii\db\Migration;

/**
 * Creates homepage content, client case, and factory tables for P1 homepage management.
 */
class m260624_001600_create_homepage_tables extends Migration
{
    private string $tableOptions = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

    public function safeUp()
    {
        $this->createTable('{{%homepage_banner}}', [
            'id'       => $this->primaryKey()->comment('自增ID'),
            'image'    => $this->string(500)->notNull()->comment('横幅图片路径'),
            'title'    => $this->string(300)->null()->defaultValue(null)->comment('标题文字'),
            'subtitle' => $this->string(500)->null()->defaultValue(null)->comment('副标题'),
            'link'     => $this->string(500)->null()->defaultValue(null)->comment('点击跳转链接'),
            'sort'     => $this->integer()->notNull()->defaultValue(0)->comment('排序权重'),
            'status'   => $this->tinyInteger()->notNull()->defaultValue(1)->comment('1=启用 0=禁用'),
        ], $this->tableOptions . " COMMENT='首页轮播横幅'");

        $this->createIndex('idx_sort', '{{%homepage_banner}}', 'sort');
        $this->createIndex('idx_status', '{{%homepage_banner}}', 'status');

        $this->createTable('{{%homepage_stats}}', [
            'id'    => $this->primaryKey()->comment('自增ID'),
            'label' => $this->string(200)->notNull()->comment('统计项名称'),
            'value' => $this->string(100)->notNull()->comment('统计展示值'),
            'sort'  => $this->integer()->notNull()->defaultValue(0)->comment('排序权重'),
        ], $this->tableOptions . " COMMENT='首页统计数字'");

        $this->createIndex('idx_sort', '{{%homepage_stats}}', 'sort');

        $this->createTable('{{%homepage_process}}', [
            'id'          => $this->primaryKey()->comment('自增ID'),
            'step'        => $this->integer()->notNull()->comment('步骤序号'),
            'title'       => $this->string(200)->notNull()->comment('步骤标题'),
            'description' => $this->text()->null()->defaultValue(null)->comment('步骤说明'),
            'icon'        => $this->string(200)->null()->defaultValue(null)->comment('图标 URL 或 class'),
            'sort'        => $this->integer()->notNull()->defaultValue(0)->comment('排序权重'),
        ], $this->tableOptions . " COMMENT='首页合作流程'");

        $this->createIndex('idx_step', '{{%homepage_process}}', 'step');
        $this->createIndex('idx_sort', '{{%homepage_process}}', 'sort');

        $this->createTable('{{%homepage_advantage}}', [
            'id'          => $this->primaryKey()->comment('自增ID'),
            'title'       => $this->string(200)->notNull()->comment('优势标题'),
            'description' => $this->text()->null()->defaultValue(null)->comment('优势描述'),
            'icon'        => $this->string(200)->null()->defaultValue(null)->comment('图标 URL 或 class'),
            'sort'        => $this->integer()->notNull()->defaultValue(0)->comment('排序权重'),
        ], $this->tableOptions . " COMMENT='首页优势卡片'");

        $this->createIndex('idx_sort', '{{%homepage_advantage}}', 'sort');

        $this->createTable('{{%client_case}}', [
            'id'          => $this->primaryKey()->comment('自增ID'),
            'title'       => $this->string(300)->notNull()->comment('案例标题'),
            'image'       => $this->string(500)->notNull()->comment('案例图片路径'),
            'layout_type' => $this->string(20)->notNull()->defaultValue('1x1')->comment('布局类型 1x1/1x3/3x1'),
            'is_top'      => $this->tinyInteger()->notNull()->defaultValue(0)->comment('是否置顶到首页相册区 0/1'),
            'sort'        => $this->integer()->notNull()->defaultValue(0)->comment('排序权重'),
            'status'      => $this->tinyInteger()->notNull()->defaultValue(1)->comment('1=显示 0=隐藏'),
            'created_at'  => $this->integer()->notNull()->comment('创建时间 Unix 时间戳'),
        ], $this->tableOptions . " COMMENT='客户案例'");

        $this->createIndex('idx_is_top', '{{%client_case}}', 'is_top');
        $this->createIndex('idx_status', '{{%client_case}}', 'status');
        $this->createIndex('idx_sort', '{{%client_case}}', 'sort');

        $this->createTable('{{%factory_info}}', [
            'id'               => $this->primaryKey()->comment('自增ID'),
            'name'             => $this->string(200)->notNull()->defaultValue('')->comment('工厂名称'),
            'description'      => $this->text()->null()->defaultValue(null)->comment('工厂简介'),
            'established_year' => $this->integer()->null()->defaultValue(null)->comment('成立年份'),
            'area'             => $this->string(100)->null()->defaultValue(null)->comment('占地面积'),
            'employees'        => $this->string(100)->null()->defaultValue(null)->comment('员工数量'),
            'video_url'        => $this->string(500)->null()->defaultValue(null)->comment('宣传视频 URL'),
        ], $this->tableOptions . " COMMENT='工厂基础信息'");

        $this->createTable('{{%factory_image}}', [
            'id'         => $this->primaryKey()->comment('自增ID'),
            'url'        => $this->string(500)->notNull()->comment('图片路径'),
            'caption'    => $this->string(300)->null()->defaultValue(null)->comment('图片说明'),
            'is_gallery' => $this->tinyInteger()->notNull()->defaultValue(1)->comment('是否展示于 Photo Gallery 滑块 0/1'),
            'sort'       => $this->integer()->notNull()->defaultValue(0)->comment('排序权重'),
        ], $this->tableOptions . " COMMENT='工厂图片'");

        $this->createIndex('idx_is_gallery', '{{%factory_image}}', 'is_gallery');
        $this->createIndex('idx_sort', '{{%factory_image}}', 'sort');
    }

    public function safeDown()
    {
        $this->dropTable('{{%factory_image}}');
        $this->dropTable('{{%factory_info}}');
        $this->dropTable('{{%client_case}}');
        $this->dropTable('{{%homepage_advantage}}');
        $this->dropTable('{{%homepage_process}}');
        $this->dropTable('{{%homepage_stats}}');
        $this->dropTable('{{%homepage_banner}}');
    }
}
