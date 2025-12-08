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
    ];

    public static function clearAllCache()
    {
       try{
        foreach (self::$cacheApi as $path) {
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

    public static function setApiCacheData($path, $data, $expiration = 3600)
    {
        if(LOFTY_IS_DEV){
            return false;
        }
        if (in_array($path, self::$cacheApi)) {
            $cache_key = self::getCacheKey($path);
            set_transient($cache_key, $data, $expiration);
        }
    }

    public static function getApiCacheData($path)
    {   
        if(LOFTY_IS_DEV){
            return false;
        }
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
       //  return 'lofty_api_cache_'  . $path;
    }
}
