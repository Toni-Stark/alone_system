<?php

namespace app\modules\company\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property string $group
 * @property string $key
 * @property string $value
 * @property string $created_at
 * @property string $updated_at
 */
class SiteSettings extends ActiveRecord
{
    public static function tableName()
    {
        return 'site_settings';
    }

    public function rules()
    {
        return [
            [['group', 'key'], 'required'],
            [['group', 'key'], 'string', 'max' => 100],
            [['value'], 'string'],
            [['created_at', 'updated_at'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'group' => 'Group',
            'key' => 'Key',
            'value' => 'Value',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ];
    }
}
