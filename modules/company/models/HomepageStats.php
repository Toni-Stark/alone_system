<?php

namespace app\modules\company\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property string $label
 * @property string $value
 * @property int $sort
 */
class HomepageStats extends ActiveRecord
{
    public static function tableName()
    {
        return 'homepage_stats';
    }

    public function rules()
    {
        return [
            [['label', 'value'], 'required'],
            [['sort'], 'integer'],
            [['label'], 'string', 'max' => 200],
            [['value'], 'string', 'max' => 100],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'label' => 'Label',
            'value' => 'Value',
            'sort' => 'Sort',
        ];
    }
}
