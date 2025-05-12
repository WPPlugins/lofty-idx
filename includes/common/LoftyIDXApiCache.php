<?php

namespace LoftyIDX\includes\common;

defined('ABSPATH') || exit;

class LoftyIDXApiCache
{
    /**
     * @var string[]
     */
    private static $cacheApi = [
        'seo/original-param',
        'listing/mls-info',
        'admin/common/page/router',
        'search/center/conditions',
        'search/centerPoint',
        'listing-crm/here-api/systemSettings',
        'admin/listing-search/searchCondition/init-info',
    ];

    public static function setApiCacheData($path, $data, $expiration = 3600)
    {
        if (in_array($path, self::$cacheApi)) {
            $cache_key = self::getCacheKey($path);
            set_transient($cache_key, $data, $expiration);
        }
    }

    public static function getApiCacheData($path)
    {
        if (in_array($path, self::$cacheApi)) {
            $cache_key = self::getCacheKey($path);
            return get_transient($cache_key);
        }
        return false;
    }

    public static function deleteApiCacheData($path)
    {
        $cache_key = self::getCacheKey($path);
        delete_transient($cache_key);
    }

    private static function getCacheKey($path)
    {
        return 'lofty_api_cache_' . md5($path);
    }
}
