<?php

namespace app\modules\company\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $step
 * @property string $title
 * @property string|null $description
 * @property string|null $icon
 * @property int $sort
 */
class HomepageProcess extends ActiveRecord
{
    public static function tableName()
    {
        return 'homepage_process';
    }

    public function rules()
    {
        return [
            [['step', 'title'], 'required'],
            [['step', 'sort'], 'integer'],
            [['description'], 'string'],
            [['title', 'icon'], 'string', 'max' => 200],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'step' => 'Step',
            'title' => 'Title',
            'description' => 'Description',
            'icon' => 'Icon',
            'sort' => 'Sort',
        ];
    }
}
