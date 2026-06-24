<?php

namespace app\modules\company\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $product_id
 * @property string $url
 * @property int $sort
 */
class ProductImage extends ActiveRecord
{
    public static function tableName()
    {
        return 'product_image';
    }

    public function rules()
    {
        return [
            [['product_id', 'url'], 'required'],
            [['product_id', 'sort'], 'integer'],
            [['url'], 'string', 'max' => 500],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id'         => 'ID',
            'product_id' => 'Product',
            'url'        => 'URL',
            'sort'       => 'Sort',
        ];
    }
}
