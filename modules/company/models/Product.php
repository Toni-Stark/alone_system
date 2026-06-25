<?php

namespace app\modules\company\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $category_id
 * @property string $name
 * @property string $cover_image
 * @property string|null $spec_tags
 * @property string|null $description
 * @property string|null $layout_flag
 * @property int $is_top
 * @property int $status
 * @property int $sort
 * @property int $created_at
 * @property int $updated_at
 */
class Product extends ActiveRecord
{
    public static function tableName()
    {
        return 'product';
    }

    public function rules()
    {
        return [
            [['category_id', 'cover_image'], 'required'],
            [['name'], 'default', 'value' => ''],
            [['category_id', 'is_top', 'status', 'sort', 'created_at', 'updated_at'], 'integer'],
            [['description'], 'string'],
            [['name', 'cover_image'], 'string', 'max' => 500],
            [['spec_tags'], 'string', 'max' => 1000],
            [['layout_flag'], 'string', 'max' => 50],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id'          => 'ID',
            'category_id' => 'Category',
            'name'        => 'Name',
            'cover_image' => 'Cover Image',
            'spec_tags'   => 'Spec Tags',
            'description' => 'Description',
            'layout_flag' => 'Layout Flag',
            'is_top'      => 'Is Top',
            'status'      => 'Status',
            'sort'        => 'Sort',
            'created_at'  => 'Created At',
            'updated_at'  => 'Updated At',
        ];
    }

    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }
        $now = time();
        if ($insert) {
            $this->created_at = $now;
        }
        $this->updated_at = $now;
        return true;
    }
}
