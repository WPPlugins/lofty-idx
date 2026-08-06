<?php

namespace LoftyIDX\includes\common;
use LoftyIDX\includes\LoftyIDX;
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
        'search/realTimeListings',
    ];

    /**
     * 带动态尾段的可缓存路径前缀，例如 search/listing/detailNearBy/{listingId}，
     * 这类路径无法用 $cacheApi 的精确匹配命中。
     *
     * @var string[]
     */
    private static $cacheApiPrefix = [
        'search/listing/detailNearBy',
    ];

    /**
     * 按白名单条目覆盖成功响应的缓存时长（秒）。房源搜索结果对时效敏感，
     * 上下架 / 改价必须尽快反映，不能沿用默认的 1 小时。
     *
     * @var array<string,int>
     */
    private static $cacheTtl = [
        'search/realTimeListings' => 300,
    ];

    public static function clearAllCache()
    {
       try{
        foreach (array_merge(self::$cacheApi, self::$cacheApiPrefix) as $path) {
            self::deleteApiCacheData($path);
        }

        // if the api key is set, clear the cache
        $settings = get_option('lofty_idx_settings');
        if (empty($settings) || !isset($settings['lofty_idx_api_key'])) {
            return ;
        }
        $forwarder = LoftyIDX::get_instance()->services['proxy'];
        $forwarder->post_data('/token/active-plugin/clearCache',[
            "apiKey" =>  $settings['lofty_idx_api_key']
        ]);
       }catch(\Exception $e){
        error_log($e->getMessage());
       }
    }

    /**
     * 返回该路径命中的白名单条目（精确条目或前缀条目），未命中返回 null。
     * 命中的条目同时作为缓存 key 的分组前缀，见 getCacheKey()。
     */
    private static function matchCacheApi($path)
    {
        if (in_array($path, self::$cacheApi)) {
            return $path;
        }
        foreach (self::$cacheApiPrefix as $prefix) {
            if ($path === $prefix || strpos($path, $prefix . '/') === 0) {
                return $prefix;
            }
        }
        return null;
    }

    public static function setApiCacheData($path, $data, $method = 'GET', $params = [], $expiration = 3600)
    {
        if(LOFTY_IS_DEV){
            return false;
        }
        $bucket = self::matchCacheApi($path);
        if ($bucket !== null) {
            // 取较小值：错误响应本身就用更短的 TTL（60s / 300s），不能被这里放大
            if (isset(self::$cacheTtl[$bucket])) {
                $expiration = min($expiration, self::$cacheTtl[$bucket]);
            }
            $cache_key = self::getCacheKey($path, $method, $params, $bucket);
            set_transient($cache_key, $data, $expiration);
        }
    }

    public static function getApiCacheData($path, $method = 'GET', $params = [])
    {
        if(LOFTY_IS_DEV){
            return false;
        }
        $bucket = self::matchCacheApi($path);
        if ($bucket !== null) {
            $cache_key = self::getCacheKey($path, $method, $params, $bucket);
            return get_transient($cache_key);
        }
        return false;
    }

    public static function deleteApiCacheData($path, $method = null, $params = null)
    {
        if ($method === null && $params === null) {
            // 删除该路径下所有缓存
            self::deleteApiCacheByPath($path);
        } else {
            $cache_key = self::getCacheKey($path, $method ?? 'GET', $params ?? []);
            delete_transient($cache_key);
        }
    }

    /**
     * 删除指定路径的所有缓存（不管请求方法和参数）
     */
    private static function deleteApiCacheByPath($path)
    {
        global $wpdb;
        $path_prefix = self::getPathPrefix($path);
        
        // WordPress transients 存储在 options 表中
        // transient 的 option_name 格式为 _transient_xxx 或 _transient_timeout_xxx
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
                '_transient_' . $path_prefix . '%',
                '_transient_timeout_' . $path_prefix . '%'
            )
        );
    }

    private static function getPathPrefix($path)
    {
        return 'lofty_api_' . md5($path) . '_';
    }

    /**
     * $bucket 为命中的白名单条目：精确条目时等于 $path；前缀条目时是前缀本身，
     * 使同一前缀下所有动态尾段（如各个 listingId）共享 option_name 前缀，
     * deleteApiCacheByPath() 才能一次清干净。完整 $path 参与 md5，
     * 因此不同尾段仍是彼此独立的 key，不会互相污染。
     */
    private static function getCacheKey($path, $method = 'GET', $params = [], $bucket = null)
    {
        $key_data = [
            'path' => $path,
            'method' => strtoupper($method),
            'params' => $params
        ];
        return self::getPathPrefix($bucket ?? $path) . md5(json_encode($key_data));
    }
}
