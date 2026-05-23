<?php

namespace common\services;

class GlobalUrlService
{
    public static function buildStaticBaseUrl($path = '')
    {
        $config = self::getStaticConfig();
        $domain = rtrim(trim((string)$config['domain']), '/');
        $basePath = self::normalizePathPart((string)$config['basePath']);
        $path = self::normalizePathPart((string)$path);

        $urlPath = implode('/', array_filter([$basePath, $path], static function ($part) {
            return $part !== '';
        }));

        if ($domain !== '') {
            return $urlPath === '' ? $domain : $domain . '/' . $urlPath;
        }

        return $urlPath === '' ? '' : '/' . $urlPath;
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
        $defaults = [
            'domain' => '',
            'basePath' => '/component',
        ];

        $config = [];
        if (class_exists('\Yii', false) && \Yii::$app !== null) {
            $config = \Yii::$app->params['static'] ?? [];
        }

        return is_array($config) ? array_merge($defaults, $config) : $defaults;
    }

    private static function normalizePathPart($path)
    {
        $path = trim((string)$path, '/');

        return $path === '' ? '' : preg_replace('#/+#', '/', $path);
    }
}
