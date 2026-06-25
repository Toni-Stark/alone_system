<?php

namespace app\modules\company\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $parent_id
 * @property int $level
 * @property string $name
 * @property string|null $image
 * @property int $panel_columns
 * @property int $full_width
 * @property int $sort
 * @property int $status
 */
class ProductCategory extends ActiveRecord
{
    /** @var self[] Used by buildTree() to hold child nodes in memory. */
    public array $children = [];

    public static function tableName()
    {
        return 'product_category';
    }

    public function rules()
    {
        return [
            [['level', 'name'], 'required'],
            [['parent_id', 'level', 'panel_columns', 'full_width', 'sort', 'status'], 'integer'],
            [['name'], 'string', 'max' => 200],
            [['image'], 'string', 'max' => 500],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id'            => 'ID',
            'parent_id'     => 'Parent',
            'level'         => 'Level',
            'name'          => 'Name',
            'image'         => 'Image',
            'panel_columns' => 'Panel Columns',
            'full_width'    => 'Full Width',
            'sort'          => 'Sort',
            'status'        => 'Status',
        ];
    }

    /**
     * Build a nested tree from a flat query result by parent_id (pure PHP, no extra SQL).
     *
     * @param array $flat  Array of ProductCategory models or plain arrays with 'id' and 'parent_id'.
     * @return array       Root nodes, each with a 'children' key containing sub-nodes.
     */
    public static function buildTree(array $flat): array
    {
        $map = [];
        foreach ($flat as $item) {
            $id = is_array($item) ? $item['id'] : $item->id;
            $map[$id] = $item;
            if (is_array($item)) {
                $map[$id]['children'] = [];
            } else {
                $item->children = [];
            }
        }

        $roots = [];
        foreach ($map as $id => $item) {
            $parentId = is_array($item) ? $item['parent_id'] : $item->parent_id;
            if ($parentId == 0 || !isset($map[$parentId])) {
                $roots[] = &$map[$id];
            } else {
                if (is_array($map[$parentId])) {
                    $map[$parentId]['children'][] = &$map[$id];
                } else {
                    $map[$parentId]->children[] = &$map[$id];
                }
            }
        }

        return $roots;
    }

    /**
     * Returns true when this category has no child categories (is a leaf node).
     */
    public function isLeaf(): bool
    {
        return static::find()->where(['parent_id' => $this->id])->count() === 0;
    }
}
