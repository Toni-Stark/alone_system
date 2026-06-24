<?php

namespace app\modules\company\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property string $image
 * @property string|null $title
 * @property string|null $subtitle
 * @property string|null $link
 * @property int $sort
 * @property int $status
 */
class HomepageBanner extends ActiveRecord
{
    public static function tableName()
    {
        return 'homepage_banner';
    }

    public function rules()
    {
        return [
            [['image'], 'required'],
            [['sort', 'status'], 'integer'],
            [['image', 'subtitle', 'link'], 'string', 'max' => 500],
            [['title'], 'string', 'max' => 300],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'image' => 'Image',
            'title' => 'Title',
            'subtitle' => 'Subtitle',
            'link' => 'Link',
            'sort' => 'Sort',
            'status' => 'Status',
        ];
    }
}
