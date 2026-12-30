<?php

namespace LoftyIDX\includes\common;
use LoftyIDX\includes\LoftyIDX;
defined('ABSPATH') || exit;

class LoftyIDXApiCache
{
    /**
     * 单个 bucket 在单个站点上最多保留的缓存条目数，超出按最久未写入淘汰。
     *
     * 原先 key 基数无上限：Blok 实测单站单路径曾堆到 791 条。multisite 下
     * transient 是 per-site 的，1,220 站各自堆一份，是"0.4% 的 key 占 54.2%
     * 内存"的直接成因。
     */
    const MAX_KEYS_PER_BUCKET = 50;

    /**
     * 超过这个大小的响应体不进缓存：共享的对象缓存不是 blob 存储。
     * 超限时直接回源，比把整个缓存挤爆、让所有站点一起 evict 划算。
     */
    const MAX_CACHED_BODY_BYTES = 524288;   // 512 KB

    /** 注册表本身的存活时间；它记录的条目各自按自己的 TTL 过期。 */
    const REGISTRY_TTL = 86400;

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
        // shortcode 条件 → featured listing 名称。shortcode 每次渲染都要用，
        // 不缓存的话访客页要同步等一个 10s 超时的 POST（AM-633411）。
        'admin/listing-search/short-code/saveOrUpdate',
        // 各 listing widget 渲染时同步拉取的页面配置。原先不缓存，页面上每个 widget
        // 每次渲染都回源一次（AM-633411）。后台保存后的失效见 PAGE_INIT_INFO_PATHS。
        'admin/featured-listing/init-info',
        'admin/sold-listing/init-info',
        'admin/report/init-info',
    ];

    /**
     * 页面级 init-info：响应里是后台可编辑的页面配置、筛选条件、样式与 submitJs。
     * 后台任何一次保存都要把它们一并清掉，否则后台页面自己（同样经代理读这份缓存）
     * 和访客页都会读到保存前的旧配置，直到 TTL 到期。
     *
     * @var string[]
     */
    const PAGE_INIT_INFO_PATHS = [
        'admin/listing-search/searchCondition/init-info',
        'admin/featured-listing/init-info',
        'admin/sold-listing/init-info',
        'admin/report/init-info',
    ];

    /**
     * 带动态尾段的可缓存路径前缀，例如 search/listing/detailNearBySchool/{listingId}，
     * 这类路径无法用 $cacheApi 的精确匹配命中。
     *
     * @var string[]
     */
    private static $cacheApiPrefix = [
        'search/listing/detailNearBySchool',
    ];

    /**
     * 按白名单条目覆盖成功响应的缓存时长（秒）。房源搜索结果对时效敏感，
     * 上下架 / 改价必须尽快反映，不能沿用默认的 1 小时。
     *
     * @var array<string,int>
     */
    private static $cacheTtl = [
        'search/realTimeListings'     => 300,
        // 详情页学校数据是平台上基数最高的 bucket，沿用 realTimeListings
        // 已有的先例，从默认 1 小时降到 15 分钟。
        'search/listing/detailNearBySchool' => 900,
        // 名称在搜索时由后端按「站点 + 名称」到 search_condition 表里解析
        // （listing-core ListingFetcherService），该表的行不按时间清理，所以缓存住的
        // 名称不会失效。取 12 小时，只为减少渲染时回源的次数。
        'admin/listing-search/short-code/saveOrUpdate' => 43200,
        'admin/featured-listing/init-info' => 900,
        'admin/sold-listing/init-info' => 900,
        'admin/report/init-info' => 900,
    ];

    /**
     * 响应内容随已登录 lead 变化的缓存路径，缓存 key 要带上 lead（ACS-3216）。
     * search/realTimeListings：homethy 按当前 lead 给其收藏过的房源标 collectStatus
     * （SearchController#analyzeData）。其余白名单路径返回站点级数据，与 lead 无关，
     * 不要加进来——每加一条，已登录 lead 就会各占一条 key，挤占每路径 50 条的上限。
     *
     * @var string[]
     */
    const LEAD_SCOPED_PATHS = [
        'search/realTimeListings',
    ];

    public static function isLeadScoped($path)
    {
        return in_array(ltrim((string) $path, '/'), self::LEAD_SCOPED_PATHS, true);
    }

    /** 清掉全部页面级 init-info 缓存，后台保存页面配置后调用。 */
    public static function clearPageInitInfo()
    {
        foreach (self::PAGE_INIT_INFO_PATHS as $path) {
            self::deleteApiCacheData($path);
        }
    }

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
       }catch(\Throwable $e){
        // 用 \Throwable：Class not found 这类是 Error 不是 Exception，
        // catch(\Exception) 接不住，会把整个清缓存流程连带调用方一起打断。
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

    /**
     * 把 wp_remote_get()/wp_remote_post() 的完整返回裁成缓存需要的最小子集。
     *
     * 原始返回里 headers 是 CaseInsensitiveDictionary 对象、http_response 是
     * WP_HTTP_Requests_Response（内含完整的 Requests 响应与 header 对象），
     * 整个序列化进缓存时，这些附属结构往往比 body 本身还大 —— Blok 实测单条
     * detailNearBy 536KB、realTimeListings 612KB，裁掉后降到 1/3 左右。
     *
     * 保留的键构成一个合法的 WP HTTP 响应数组，wp_remote_retrieve_* 与
     * handle_response() 读取时无需做任何还原。
     *
     * 由 setApiCacheData() 在写入前统一调用，调用方无需关心 —— 守护放在
     * 落库的唯一入口上，将来新增的缓存写入点自动受保护。
     *
     * 只处理 wp_remote_*() 的响应数组：缓存里还存着 ['is_error' => true, ...]
     * 这类占位结构，它们不是 HTTP 响应，裁剪会把 is_error 标志抹掉，必须原样放行。
     * 对已裁剪过的响应再调用一次结果不变（幂等）。
     *
     * @param mixed $response
     * @return mixed 非 HTTP 响应数组原样返回
     */
    public static function compactResponse($response)
    {
        if (!is_array($response)
            || !isset($response['response'])
            || !is_array($response['response'])
            || !array_key_exists('code', $response['response'])) {
            return $response;
        }
        return [
            'headers' => [],
            'body' => isset($response['body']) ? $response['body'] : '',
            'response' => [
                'code' => isset($response['response']['code']) ? $response['response']['code'] : null,
                'message' => isset($response['response']['message']) ? $response['response']['message'] : '',
            ],
            'cookies' => [],
            'filename' => null,
        ];
    }

    public static function setApiCacheData($path, $data, $method = 'GET', $params = [], $expiration = 3600)
    {
        if(LOFTY_IS_DEV){
            return false;
        }
        $bucket = self::matchCacheApi($path);
        if ($bucket === null || !self::isCacheEnabled($path)) {
            return false;
        }
        // 取较小值：错误响应本身就用更短的 TTL（60s / 300s），不能被这里放大
        if (isset(self::$cacheTtl[$bucket])) {
            $expiration = min($expiration, self::$cacheTtl[$bucket]);
        }
        // 站点对 TTL 有最终决定权（含调短/调长），插件不再二次夹取。
        $expiration = (int) apply_filters('lofty_idx_cache_ttl', $expiration, $path);
        if ($expiration <= 0) {
            // 站点把 TTL 过滤成 0 或负数，语义是"这条别缓存"。不能原样交给
            // set_transient()：那里 0 表示永不过期，与意图恰好相反。
            return false;
        }
        $data = self::compactResponse($data);

        // 体积闸门：裁剪之后仍然过大的响应体不入缓存，调用方照常拿到数据，
        // 只是下次还得回源。错误占位（['is_error' => true, ...]）没有 body 键，
        // 不受影响。
        if (is_array($data) && isset($data['body']) && is_string($data['body'])
            && strlen($data['body']) > self::MAX_CACHED_BODY_BYTES) {
            return false;
        }

        $cache_key = self::getCacheKey($path, $method, $params, $bucket);
        set_transient($cache_key, $data, $expiration);
        self::registerKey($bucket, $cache_key);
    }

    /**
     * 站点是否允许缓存该路径。
     *
     * 读写两侧都必须走这个判断。只在写入侧生效的话，站点关掉缓存后仍会命中
     * 关闭之前写进去的旧条目，直到 TTL 自然到期 —— 表现为"关了没反应"。
     *
     * 给自建托管的站点一个不改插件源码就能按路径关缓存的入口，否则他们每次
     * 插件升级都要重新打一遍补丁（Blok 1,220 站共用一套对象缓存即是此情形）。
     */
    private static function isCacheEnabled($path)
    {
        return (bool) apply_filters('lofty_idx_cache_enabled', true, $path);
    }

    public static function getApiCacheData($path, $method = 'GET', $params = [])
    {
        if(LOFTY_IS_DEV){
            return false;
        }
        $bucket = self::matchCacheApi($path);
        if ($bucket === null || !self::isCacheEnabled($path)) {
            return false;
        }
        $cache_key = self::getCacheKey($path, $method, $params, $bucket);
        return get_transient($cache_key);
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
     * 删除指定路径的所有缓存（不管请求方法和参数）。
     *
     * 走每站每 bucket 的注册表，逐条 delete_transient()。这是唯一在启用外部对象
     * 缓存（Redis / Valkey）时真正有效的删法：那种站点上 transient 根本不落
     * wp_options，原先的 DELETE FROM wp_options 匹配不到任何行，clearAllCache()、
     * 换 API key 清缓存、页面配置更新后的定向失效从来没有真正清掉过任何东西
     * （Blok 1,220 站共用 Valkey 的现场即此）。
     *
     * 这里必须真删而不是让 key 失效：本案的核心矛盾是共享缓存的内存被占满，
     * 只让旧 key 不再命中的话，孤儿条目仍然占着内存直到 TTL 到期，等于没解决。
     *
     * 未启用对象缓存的站点，transient 确实在 options 表里，下面的 DELETE 作为
     * 兜底保留 —— 它同时能清掉注册表之外的历史遗留条目。
     */
    private static function deleteApiCacheByPath($path)
    {
        $bucket = self::matchCacheApi($path) ?? $path;

        $regKey = self::registryKey($bucket);
        $reg = get_transient($regKey);
        if (is_array($reg)) {
            foreach (array_keys($reg) as $cache_key) {
                delete_transient($cache_key);
            }
        }
        delete_transient($regKey);

        global $wpdb;
        $path_prefix = self::getPathPrefix($bucket);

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

    /**
     * 每站每 bucket 的 key 注册表。
     *
     * transient 在 multisite 下天然是 per-site 的，注册表因此也自动按站隔离。
     * 名字刻意不套用 getPathPrefix() 的 "lofty_api_<32hex>_" 形状：按那个 pattern
     * 统计缓存条目的外部工具（含客户的验收脚本）不会把注册表自身算成一条缓存。
     */
    private static function registryKey($bucket)
    {
        return 'lofty_api_reg_' . md5($bucket);
    }

    /**
     * 登记一个 cache key，并在超出上限时淘汰最久未写入的条目。
     *
     * 已知限制：读-改-写不是原子的。两个并发写入可能各自登记、丢失其中一次，
     * 使条目数短暂超过上限；被漏登记的条目仍会按自己的 TTL 过期，不会永久泄漏。
     * 对缓存而言可以接受。要精确封顶需要 Redis 有序集合（ZADD / ZREMRANGEBYRANK），
     * 代价是放弃对无 Redis 站点的兼容。
     */
    private static function registerKey($bucket, $cache_key)
    {
        $regKey = self::registryKey($bucket);
        $reg = get_transient($regKey);
        if (!is_array($reg)) {
            $reg = [];
        }

        if (isset($reg[$cache_key])) {
            $reg[$cache_key] = time();   // 刷新写入时间
        } else {
            $over = count($reg) - self::MAX_KEYS_PER_BUCKET + 1;
            if ($over > 0) {
                asort($reg);             // 最久未写入的排前面
                foreach (array_slice(array_keys($reg), 0, $over) as $old) {
                    delete_transient($old);
                    unset($reg[$old]);
                }
            }
            $reg[$cache_key] = time();
        }

        set_transient($regKey, $reg, self::REGISTRY_TTL);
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
