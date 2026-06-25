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
 * @property string|null $intro_image
 * @property string|null $video_cover
 * @property string|null $side_image_1
 * @property string|null $side_image_2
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
            [['name'], 'default', 'value' => 'BAFULL'],
            [['name', 'description'], 'string'],
            [['established_year'], 'integer'],
            [['name'], 'string', 'max' => 200],
            [['area', 'employees'], 'string', 'max' => 100],
            [['video_url', 'intro_image', 'video_cover', 'side_image_1', 'side_image_2'], 'string', 'max' => 500],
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
            'video_url'    => 'Video URL',
            'intro_image'  => 'Intro Image',
            'video_cover'  => 'Video Cover',
            'side_image_1' => 'Side Image 1',
            'side_image_2' => 'Side Image 2',
        ];
    }
}
