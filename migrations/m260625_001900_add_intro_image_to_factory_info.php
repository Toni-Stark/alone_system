<?php

use yii\db\Migration;

class m260625_001900_add_intro_image_to_factory_info extends Migration
{
    public function up(): void
    {
        $this->addColumn('{{%factory_info}}', 'intro_image', $this->string(500)->null()->defaultValue(null)->after('video_url')->comment('介绍区右侧配图'));
    }

    public function down(): void
    {
        $this->dropColumn('{{%factory_info}}', 'intro_image');
    }
}
