<?php

use yii\db\Migration;

/**
 * Creates the RBAC tables and seed data used by the home management pages.
 */
class m260522_000300_create_rbac_tables extends Migration
{
    private const STATUS_ACTIVE = 1;
    private const DEFAULT_MERCHANT_ID = 0;
    private const DEFAULT_APP_ID = 1;

    private const DEPARTMENT_DEFAULT = 1;
    private const ROLE_ADMIN = 1;
    private const STAFF_ADMIN = 1;

    private const ACTION_DEPARTMENT_INDEX = 1;
    private const ACTION_DEPARTMENT_SAVE = 2;
    private const ACTION_STAFF_INDEX = 3;
    private const ACTION_STAFF_SAVE = 4;
    private const ACTION_ROLE_INDEX = 5;
    private const ACTION_ROLE_SAVE = 6;
    private const ACTION_ACTION_INDEX = 7;
    private const ACTION_ACTION_SAVE = 8;
    private const ACTION_AUTH_INDEX = 9;
    private const ACTION_AUTH_SAVE = 10;

    private $tableOptions = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

    public function safeUp()
    {
        $this->createActionTable();
        $this->createDepartmentTable();
        $this->createRoleTable();
        $this->createRoleActionTable();
        $this->createStaffTable();
        $this->createStaffRoleTable();

        $this->insertSeedData();
    }

    public function safeDown()
    {
        $this->dropTable('{{%staff_role}}');
        $this->dropTable('{{%staff}}');
        $this->dropTable('{{%role_action}}');
        $this->dropTable('{{%role}}');
        $this->dropTable('{{%department}}');
        $this->dropTable('{{%action}}');
    }

    private function createActionTable()
    {
        $this->createTable('{{%action}}', [
            'id' => $this->primaryKey()->unsigned()->comment('权限ID'),
            'level1_name' => $this->string(100)->notNull()->defaultValue('')->comment('一级菜单名称'),
            'level2_name' => $this->string(100)->notNull()->defaultValue('')->comment('二级菜单名称'),
            'title' => $this->string(150)->notNull()->defaultValue('')->comment('权限标题'),
            'url' => $this->string(500)->notNull()->defaultValue('')->comment('允许访问的URL，多个URL用换行保存'),
            'level1_weight' => $this->integer()->notNull()->defaultValue(0)->comment('一级菜单权重'),
            'level2_weight' => $this->integer()->notNull()->defaultValue(0)->comment('二级菜单权重'),
            'weight' => $this->integer()->notNull()->defaultValue(0)->comment('action权重'),
            'status' => $this->tinyInteger()->notNull()->defaultValue(self::STATUS_ACTIVE)->comment('1有效 0无效'),
            'merchant_id' => $this->bigInteger()->unsigned()->notNull()->defaultValue(self::DEFAULT_MERCHANT_ID)->comment('当前版本固定0'),
            'app_id' => $this->integer()->unsigned()->notNull()->defaultValue(self::DEFAULT_APP_ID)->comment('当前版本固定1'),
            'created_time' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
            'updated_time' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP')->append('ON UPDATE CURRENT_TIMESTAMP'),
        ], $this->tableOptions . " COMMENT='权限表'");

        $this->createIndex('idx_action_scope_status', '{{%action}}', ['merchant_id', 'app_id', 'status']);
        $this->createIndex('idx_action_menu', '{{%action}}', ['level1_name', 'level2_name', 'weight']);
    }

    private function createDepartmentTable()
    {
        $this->createTable('{{%department}}', [
            'id' => $this->primaryKey()->unsigned(),
            'merchant_id' => $this->bigInteger()->unsigned()->notNull()->defaultValue(self::DEFAULT_MERCHANT_ID)->comment('当前版本固定0'),
            'app_id' => $this->integer()->unsigned()->notNull()->defaultValue(self::DEFAULT_APP_ID)->comment('当前版本固定1'),
            'name' => $this->string(50)->notNull()->defaultValue('')->comment('部门名称'),
            'pid' => $this->integer()->unsigned()->notNull()->defaultValue(0)->comment('上级部门ID'),
            'status' => $this->tinyInteger()->notNull()->defaultValue(self::STATUS_ACTIVE)->comment('1有效 0无效'),
            'created_time' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
            'updated_time' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP')->append('ON UPDATE CURRENT_TIMESTAMP'),
        ], $this->tableOptions . " COMMENT='部门表'");

        $this->createIndex('idx_department_parent', '{{%department}}', ['pid', 'status']);
        $this->createIndex('uk_department_name_scope', '{{%department}}', ['merchant_id', 'app_id', 'pid', 'name', 'status'], true);
    }

    private function createRoleTable()
    {
        $this->createTable('{{%role}}', [
            'id' => $this->primaryKey()->unsigned()->comment('角色ID'),
            'merchant_id' => $this->bigInteger()->unsigned()->notNull()->defaultValue(self::DEFAULT_MERCHANT_ID)->comment('当前版本固定0'),
            'app_id' => $this->integer()->unsigned()->notNull()->defaultValue(self::DEFAULT_APP_ID)->comment('当前版本固定1'),
            'name' => $this->string(100)->notNull()->defaultValue('')->comment('角色名称'),
            'pid' => $this->integer()->unsigned()->notNull()->defaultValue(0)->comment('父级角色ID'),
            'dept_id' => $this->integer()->unsigned()->notNull()->defaultValue(0)->comment('所属部门ID'),
            'status' => $this->tinyInteger()->notNull()->defaultValue(self::STATUS_ACTIVE)->comment('1有效 0无效'),
            'created_time' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
            'updated_time' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP')->append('ON UPDATE CURRENT_TIMESTAMP'),
        ], $this->tableOptions . " COMMENT='角色表'");

        $this->createIndex('idx_role_parent', '{{%role}}', ['pid', 'status']);
        $this->createIndex('idx_role_department', '{{%role}}', ['dept_id', 'status']);
        $this->createIndex('uk_role_name_scope', '{{%role}}', ['merchant_id', 'app_id', 'dept_id', 'pid', 'name', 'status'], true);
    }

    private function createRoleActionTable()
    {
        $this->createTable('{{%role_action}}', [
            'id' => $this->primaryKey()->unsigned()->comment('角色权限ID'),
            'role_id' => $this->integer()->unsigned()->notNull()->defaultValue(0)->comment('角色ID'),
            'action_id' => $this->integer()->unsigned()->notNull()->defaultValue(0)->comment('权限ID'),
            'status' => $this->tinyInteger()->notNull()->defaultValue(self::STATUS_ACTIVE)->comment('1有效 0无效'),
            'created_time' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
            'updated_time' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP')->append('ON UPDATE CURRENT_TIMESTAMP'),
        ], $this->tableOptions . " COMMENT='角色权限表'");

        $this->createIndex('uk_role_action', '{{%role_action}}', ['role_id', 'action_id'], true);
        $this->createIndex('idx_role_action_status', '{{%role_action}}', ['role_id', 'status']);
        $this->createIndex('idx_action_role_status', '{{%role_action}}', ['action_id', 'status']);
    }

    private function createStaffTable()
    {
        $this->createTable('{{%staff}}', [
            'uid' => $this->primaryKey()->unsigned()->comment('员工ID'),
            'merchant_id' => $this->bigInteger()->unsigned()->notNull()->defaultValue(self::DEFAULT_MERCHANT_ID)->comment('当前版本固定0'),
            'app_id' => $this->integer()->unsigned()->notNull()->defaultValue(self::DEFAULT_APP_ID)->comment('当前版本固定1'),
            'app_ids' => $this->string(500)->notNull()->defaultValue('')->comment('授权应用ID列表，英文逗号分隔'),
            'type' => $this->tinyInteger()->notNull()->defaultValue(1)->comment('99管理员 1普通员工'),
            'nickname' => $this->string(100)->notNull()->defaultValue('')->comment('昵称'),
            'mobile' => $this->string(20)->notNull()->defaultValue('')->comment('手机号'),
            'email' => $this->string(100)->notNull()->defaultValue('')->comment('邮箱'),
            'sex' => $this->tinyInteger()->notNull()->defaultValue(0)->comment('0未知 1男 2女'),
            'avatar' => $this->string(255)->notNull()->defaultValue('')->comment('头像'),
            'login_name' => $this->string(50)->notNull()->defaultValue('')->comment('登录名'),
            'login_pwd' => $this->string(255)->notNull()->defaultValue('')->comment('密码hash'),
            'login_salt' => $this->string(64)->notNull()->defaultValue('')->comment('密码盐'),
            'dept_id' => $this->integer()->unsigned()->notNull()->defaultValue(0)->comment('所属部门ID'),
            'status' => $this->tinyInteger()->notNull()->defaultValue(self::STATUS_ACTIVE)->comment('1有效 0无效'),
            'superior_id' => $this->integer()->unsigned()->notNull()->defaultValue(0)->comment('直属上级员工ID'),
            'superior_id_str' => $this->string(500)->notNull()->defaultValue('')->comment('所有上级ID路径'),
            'created_time' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
            'updated_time' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP')->append('ON UPDATE CURRENT_TIMESTAMP'),
        ], $this->tableOptions . " COMMENT='员工表'");

        $this->createIndex('uk_staff_login_name', '{{%staff}}', 'login_name', true);
        $this->createIndex('uk_staff_mobile_scope', '{{%staff}}', ['merchant_id', 'app_id', 'mobile'], true);
        $this->createIndex('idx_staff_department', '{{%staff}}', ['dept_id', 'status']);
        $this->createIndex('idx_staff_superior', '{{%staff}}', ['superior_id', 'status']);
    }

    private function createStaffRoleTable()
    {
        $this->createTable('{{%staff_role}}', [
            'id' => $this->primaryKey()->unsigned()->comment('主键ID'),
            'staff_id' => $this->integer()->unsigned()->notNull()->defaultValue(0)->comment('员工ID'),
            'role_id' => $this->integer()->unsigned()->notNull()->defaultValue(0)->comment('角色ID'),
            'app_id' => $this->integer()->unsigned()->notNull()->defaultValue(self::DEFAULT_APP_ID)->comment('当前版本固定1'),
            'status' => $this->tinyInteger()->notNull()->defaultValue(self::STATUS_ACTIVE)->comment('1有效 0无效'),
            'created_time' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
            'updated_time' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP')->append('ON UPDATE CURRENT_TIMESTAMP'),
        ], $this->tableOptions . " COMMENT='员工角色表'");

        $this->createIndex('uk_staff_role', '{{%staff_role}}', ['staff_id', 'role_id', 'app_id'], true);
        $this->createIndex('idx_staff_role_status', '{{%staff_role}}', ['staff_id', 'status']);
        $this->createIndex('idx_role_staff_status', '{{%staff_role}}', ['role_id', 'status']);
    }

    private function insertSeedData()
    {
        $now = date('Y-m-d H:i:s');
        $adminPasswordHash = \Yii::$app->security->generatePasswordHash('admin123');

        $this->batchInsert('{{%department}}', [
            'id',
            'merchant_id',
            'app_id',
            'name',
            'pid',
            'status',
            'created_time',
            'updated_time',
        ], [
            [self::DEPARTMENT_DEFAULT, self::DEFAULT_MERCHANT_ID, self::DEFAULT_APP_ID, '默认部门', 0, self::STATUS_ACTIVE, $now, $now],
        ]);

        $this->batchInsert('{{%role}}', [
            'id',
            'merchant_id',
            'app_id',
            'name',
            'pid',
            'dept_id',
            'status',
            'created_time',
            'updated_time',
        ], [
            [self::ROLE_ADMIN, self::DEFAULT_MERCHANT_ID, self::DEFAULT_APP_ID, '系统管理员', 0, self::DEPARTMENT_DEFAULT, self::STATUS_ACTIVE, $now, $now],
        ]);

        $this->batchInsert('{{%staff}}', [
            'uid',
            'merchant_id',
            'app_id',
            'app_ids',
            'type',
            'nickname',
            'mobile',
            'email',
            'sex',
            'avatar',
            'login_name',
            'login_pwd',
            'login_salt',
            'dept_id',
            'status',
            'superior_id',
            'superior_id_str',
            'created_time',
            'updated_time',
        ], [
            [self::STAFF_ADMIN, self::DEFAULT_MERCHANT_ID, self::DEFAULT_APP_ID, (string)self::DEFAULT_APP_ID, 99, 'admin', '13800000000', 'admin@example.com', 0, '', 'admin', $adminPasswordHash, '', self::DEPARTMENT_DEFAULT, self::STATUS_ACTIVE, 0, '', $now, $now],
        ]);

        $this->batchInsert('{{%action}}', [
            'id',
            'level1_name',
            'level2_name',
            'title',
            'url',
            'level1_weight',
            'level2_weight',
            'weight',
            'status',
            'merchant_id',
            'app_id',
            'created_time',
            'updated_time',
        ], [
            [self::ACTION_DEPARTMENT_INDEX, '权限管理', '部门管理', '部门列表', 'home/rbac/department/index', 10, 10, 10, self::STATUS_ACTIVE, self::DEFAULT_MERCHANT_ID, self::DEFAULT_APP_ID, $now, $now],
            [self::ACTION_DEPARTMENT_SAVE, '权限管理', '部门管理', '部门保存', "home/rbac/department/create\nhome/rbac/department/update\nhome/rbac/department/status", 10, 10, 20, self::STATUS_ACTIVE, self::DEFAULT_MERCHANT_ID, self::DEFAULT_APP_ID, $now, $now],
            [self::ACTION_STAFF_INDEX, '权限管理', '员工管理', '员工列表', 'home/rbac/staff/index', 10, 20, 10, self::STATUS_ACTIVE, self::DEFAULT_MERCHANT_ID, self::DEFAULT_APP_ID, $now, $now],
            [self::ACTION_STAFF_SAVE, '权限管理', '员工管理', '员工保存', "home/rbac/staff/create\nhome/rbac/staff/update\nhome/rbac/staff/status", 10, 20, 20, self::STATUS_ACTIVE, self::DEFAULT_MERCHANT_ID, self::DEFAULT_APP_ID, $now, $now],
            [self::ACTION_ROLE_INDEX, '权限管理', '角色管理', '角色列表', "home/rbac/role/index\nhome/rbac/role/by-department", 10, 30, 10, self::STATUS_ACTIVE, self::DEFAULT_MERCHANT_ID, self::DEFAULT_APP_ID, $now, $now],
            [self::ACTION_ROLE_SAVE, '权限管理', '角色管理', '角色保存', "home/rbac/role/create\nhome/rbac/role/update\nhome/rbac/role/status", 10, 30, 20, self::STATUS_ACTIVE, self::DEFAULT_MERCHANT_ID, self::DEFAULT_APP_ID, $now, $now],
            [self::ACTION_ACTION_INDEX, '权限管理', '权限管理', '权限列表', 'home/rbac/action/index', 10, 40, 10, self::STATUS_ACTIVE, self::DEFAULT_MERCHANT_ID, self::DEFAULT_APP_ID, $now, $now],
            [self::ACTION_ACTION_SAVE, '权限管理', '权限管理', '权限保存', "home/rbac/action/create\nhome/rbac/action/update\nhome/rbac/action/copy\nhome/rbac/action/status", 10, 40, 20, self::STATUS_ACTIVE, self::DEFAULT_MERCHANT_ID, self::DEFAULT_APP_ID, $now, $now],
            [self::ACTION_AUTH_INDEX, '权限管理', '角色授权', '授权页面', "home/rbac/auth/index\nhome/rbac/auth/actions", 10, 50, 10, self::STATUS_ACTIVE, self::DEFAULT_MERCHANT_ID, self::DEFAULT_APP_ID, $now, $now],
            [self::ACTION_AUTH_SAVE, '权限管理', '角色授权', '授权保存', 'home/rbac/auth/save', 10, 50, 20, self::STATUS_ACTIVE, self::DEFAULT_MERCHANT_ID, self::DEFAULT_APP_ID, $now, $now],
        ]);

        $this->batchInsert('{{%role_action}}', [
            'role_id',
            'action_id',
            'status',
            'created_time',
            'updated_time',
        ], [
            [self::ROLE_ADMIN, self::ACTION_DEPARTMENT_INDEX, self::STATUS_ACTIVE, $now, $now],
            [self::ROLE_ADMIN, self::ACTION_DEPARTMENT_SAVE, self::STATUS_ACTIVE, $now, $now],
            [self::ROLE_ADMIN, self::ACTION_STAFF_INDEX, self::STATUS_ACTIVE, $now, $now],
            [self::ROLE_ADMIN, self::ACTION_STAFF_SAVE, self::STATUS_ACTIVE, $now, $now],
            [self::ROLE_ADMIN, self::ACTION_ROLE_INDEX, self::STATUS_ACTIVE, $now, $now],
            [self::ROLE_ADMIN, self::ACTION_ROLE_SAVE, self::STATUS_ACTIVE, $now, $now],
            [self::ROLE_ADMIN, self::ACTION_ACTION_INDEX, self::STATUS_ACTIVE, $now, $now],
            [self::ROLE_ADMIN, self::ACTION_ACTION_SAVE, self::STATUS_ACTIVE, $now, $now],
            [self::ROLE_ADMIN, self::ACTION_AUTH_INDEX, self::STATUS_ACTIVE, $now, $now],
            [self::ROLE_ADMIN, self::ACTION_AUTH_SAVE, self::STATUS_ACTIVE, $now, $now],
        ]);

        $this->batchInsert('{{%staff_role}}', [
            'staff_id',
            'role_id',
            'app_id',
            'status',
            'created_time',
            'updated_time',
        ], [
            [self::STAFF_ADMIN, self::ROLE_ADMIN, self::DEFAULT_APP_ID, self::STATUS_ACTIVE, $now, $now],
        ]);
    }
}
