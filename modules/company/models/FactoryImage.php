<?php

namespace app\modules\company\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property string $url
 * @property string|null $caption
 * @property int $is_gallery
 * @property int $sort
 */
class FactoryImage extends ActiveRecord
{
    public static function tableName()
    {
        return 'factory_image';
    }

    public function rules()
    {
        return [
            [['url'], 'required'],
            [['is_gallery', 'sort'], 'integer'],
            [['url'], 'string', 'max' => 500],
            [['caption'], 'string', 'max' => 300],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'url' => 'URL',
            'caption' => 'Caption',
            'is_gallery' => 'Is Gallery',
            'sort' => 'Sort',
        ];
    }
}
