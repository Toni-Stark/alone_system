<?php

namespace app\modules\company\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property string $title
 * @property string|null $description
 * @property string|null $icon
 * @property int $sort
 */
class HomepageAdvantage extends ActiveRecord
{
    public static function tableName()
    {
        return 'homepage_advantage';
    }

    public function rules()
    {
        return [
            [['title'], 'required'],
            [['sort'], 'integer'],
            [['description'], 'string'],
            [['title', 'icon'], 'string', 'max' => 200],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'title' => 'Title',
            'description' => 'Description',
            'icon' => 'Icon',
            'sort' => 'Sort',
        ];
    }
}
