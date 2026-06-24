<?php

namespace app\modules\company\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $message
 * @property string $created_at
 */
class Inquiry extends ActiveRecord
{
    public static function tableName()
    {
        return 'inquiry';
    }

    public function rules()
    {
        return [
            [['name', 'email', 'message'], 'required'],
            [['name', 'email'], 'string', 'max' => 255],
            [['message'], 'string'],
            [['email'], 'email'],
            [['created_at'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'name' => 'Name',
            'email' => 'Email',
            'message' => 'Message',
            'created_at' => 'Created At',
        ];
    }
}
