<?php

use yii\db\Migration;

class m260625_002000_add_factory_images_to_factory_info extends Migration
{
    public function up(): void
    {
        $this->addColumn('{{%factory_info}}', 'video_cover',  $this->string(500)->null()->defaultValue(null)->after('intro_image')->comment('视频封面图'));
        $this->addColumn('{{%factory_info}}', 'side_image_1', $this->string(500)->null()->defaultValue(null)->after('video_cover')->comment('视频区右侧上图'));
        $this->addColumn('{{%factory_info}}', 'side_image_2', $this->string(500)->null()->defaultValue(null)->after('side_image_1')->comment('视频区右侧下图'));
    }

    public function down(): void
    {
        $this->dropColumn('{{%factory_info}}', 'side_image_2');
        $this->dropColumn('{{%factory_info}}', 'side_image_1');
        $this->dropColumn('{{%factory_info}}', 'video_cover');
    }
}
