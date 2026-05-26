<?php

use yii\db\Migration;

/**
 * Adds staff-level multi-application authorization source.
 */
class m260526_000400_add_staff_app_ids extends Migration
{
    public function safeUp()
    {
        $this->addColumn(
            '{{%staff}}',
            'app_ids',
            $this->string(500)->notNull()->defaultValue('')->after('app_id')->comment('授权应用ID列表，英文逗号分隔')
        );

        $this->execute('UPDATE {{%staff}} SET [[app_ids]] = CAST([[app_id]] AS CHAR) WHERE [[app_id]] > 0');
    }

    public function safeDown()
    {
        $this->dropColumn('{{%staff}}', 'app_ids');
    }
}
