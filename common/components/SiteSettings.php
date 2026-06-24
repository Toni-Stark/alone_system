<?php

namespace app\common\components;

use app\modules\company\models\SiteSettings as SiteSettingsModel;
use Yii;

class SiteSettings
{
    public static function get(string $key, $default = null)
    {
        $parts = explode('.', $key, 2);
        $group = $parts[0];
        $settingKey = $parts[1] ?? $key;

        $cacheKey = 'site_settings_' . $group;
        $cache = Yii::$app->cache;

        $groupData = $cache->getOrSet($cacheKey, static function () use ($group) {
            $rows = SiteSettingsModel::find()
                ->where(['group' => $group])
                ->asArray()
                ->all();

            $map = [];
            foreach ($rows as $row) {
                $map[$row['key']] = $row['value'];
            }

            return $map;
        });

        return $groupData[$settingKey] ?? $default;
    }

    public static function clearGroup(string $group): void
    {
        Yii::$app->cache->delete('site_settings_' . $group);
    }
}
