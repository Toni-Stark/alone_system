<?php

namespace app\modules\company\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property string $title
 * @property string $image
 * @property string $layout_type
 * @property int $is_top
 * @property int $sort
 * @property int $status
 * @property int $created_at
 */
class ClientCase extends ActiveRecord
{
    public static function tableName()
    {
        return 'client_case';
    }

    public function rules()
    {
        return [
            [['title', 'image'], 'required'],
            [['is_top', 'sort', 'status', 'created_at'], 'integer'],
            [['title'], 'string', 'max' => 300],
            [['image'], 'string', 'max' => 500],
            [['layout_type'], 'string', 'max' => 20],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'title' => 'Title',
            'image' => 'Image',
            'layout_type' => 'Layout Type',
            'is_top' => 'Is Top',
            'sort' => 'Sort',
            'status' => 'Status',
            'created_at' => 'Created At',
        ];
    }

    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }

        if ((int)$this->is_top === 1) {
            $query = static::find()->where(['is_top' => 1]);
            if (!$this->isNewRecord && $this->id !== null) {
                $query->andWhere(['<>', 'id', $this->id]);
            }

            if ((int)$query->count() >= 6) {
                $this->addError('is_top', 'Homepage top client cases cannot exceed 6.');
                return false;
            }
        }

        if ($insert && empty($this->created_at)) {
            $this->created_at = time();
        }

        return true;
    }
}
