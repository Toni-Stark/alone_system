<?php

namespace common\services;

class GlobalUrlService
{
    public static function buildStaticBaseUrl($path = '')
    {
        $config = self::getStaticConfig();
        $domain = rtrim(trim((string)($config['domain'] ?? '')), '/');
        $path = self::normalizePathPart((string)$path);

        if ($domain !== '') {
            return $path === '' ? $domain : $domain . '/' . $path;
        }

        return $path === '' ? '' : '/' . $path;
    }

    public static function buildStaticUrl($path, $params = [])
    {
        $url = self::buildStaticBaseUrl($path);
        $query = http_build_query($params);

        if ($query === '') {
            return $url;
        }

        return $url . (strpos($url, '?') === false ? '?' : '&') . $query;
    }

    private static function getStaticConfig()
    {
        $config = [];
        if (class_exists('\Yii', false) && property_exists('\Yii', 'app') && \Yii::$app !== null) {
            $config = \Yii::$app->params['static'] ?? [];
        }

        return is_array($config) ? $config : [];
    }

    private static function normalizePathPart($path)
    {
        $path = trim((string)$path, '/');

        return $path === '' ? '' : preg_replace('#/+#', '/', $path);
    }
}
