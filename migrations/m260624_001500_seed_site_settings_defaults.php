<?php

use yii\db\Migration;

/**
 * Seeds default configuration keys into site_settings for F3 system settings management.
 */
class m260624_001500_seed_site_settings_defaults extends Migration
{
    private string $tableName = '{{%site_settings}}';

    private const DEFAULTS = [
        ['group' => 'contact',      'key' => 'whatsapp',               'value' => ''],
        ['group' => 'contact',      'key' => 'email',                  'value' => ''],
        ['group' => 'contact',      'key' => 'social_facebook',        'value' => ''],
        ['group' => 'contact',      'key' => 'social_instagram',       'value' => ''],
        ['group' => 'contact',      'key' => 'social_youtube',         'value' => ''],
        ['group' => 'contact',      'key' => 'social_linkedin',        'value' => ''],
        ['group' => 'footer',       'key' => 'brand_description',      'value' => ''],
        ['group' => 'footer',       'key' => 'footer_links',           'value' => '[]'],
        ['group' => 'footer',       'key' => 'copyright',              'value' => ''],
        ['group' => 'notification', 'key' => 'notify_emails',          'value' => ''],
        ['group' => 'notification', 'key' => 'email_subject_template', 'value' => ''],
        ['group' => 'notification', 'key' => 'email_body_template',    'value' => ''],
    ];

    public function safeUp()
    {
        $now = time();

        foreach (self::DEFAULTS as $row) {
            $exists = $this->db->createCommand(
                'SELECT COUNT(*) FROM ' . $this->tableName . ' WHERE [[key]] = :key',
                [':key' => $row['key']]
            )->queryScalar();

            if ($exists) {
                continue;
            }

            $this->insert($this->tableName, [
                'group'      => $row['group'],
                'key'        => $row['key'],
                'value'      => $row['value'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function safeDown()
    {
        $keys = array_column(self::DEFAULTS, 'key');
        $this->delete($this->tableName, ['key' => $keys]);
    }
}
