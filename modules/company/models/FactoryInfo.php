<?php

namespace app\modules\company\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property int|null $established_year
 * @property string|null $area
 * @property string|null $employees
 * @property string|null $video_url
 */
class FactoryInfo extends ActiveRecord
{
    public static function tableName()
    {
        return 'factory_info';
    }

    public function rules()
    {
        return [
            [['name'], 'required'],
            [['description'], 'string'],
            [['established_year'], 'integer'],
            [['name'], 'string', 'max' => 200],
            [['area', 'employees'], 'string', 'max' => 100],
            [['video_url'], 'string', 'max' => 500],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'name' => 'Name',
            'description' => 'Description',
            'established_year' => 'Established Year',
            'area' => 'Area',
            'employees' => 'Employees',
            'video_url' => 'Video URL',
        ];
    }
}
