<?php

use yii\db\Migration;

/**
 * Extends staff table with last_login_at for F5 employee management.
 */
class m260624_001300_alter_staff_add_last_login extends Migration
{
    public function safeUp()
    {
        $this->addColumn(
            '{{%staff}}',
            'last_login_at',
            $this->integer()->null()->defaultValue(null)->after('superior_id_str')->comment('最后登录时间 Unix 时间戳')
        );
    }

    public function safeDown()
    {
        $this->dropColumn('{{%staff}}', 'last_login_at');
    }
}
