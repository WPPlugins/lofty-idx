<?php

namespace LoftyIDX\includes\providers;

use LoftyIDX\includes\LoftyIDXHelpers;
use LoftyIDX\apis\LoftyIDXListingApi;
use LoftyIDX\includes\common\LoftyIDXCustomizationHelper;
use LoftyIDX\includes\common\LoftyIDXApiCache;
use LoftyIDX\includes\LoftyIDXRouter;

defined('ABSPATH') || exit;

class LoftyIDXProxyServiceProvider implements LoftyIDXBaseProvider
{
    protected $container = null;

    protected $count = 1;

    protected $api_url = LOFTY_API_PROXY;

    /**
     * get_data() 在单次 PHP 请求内的结果复用，key 为 path + 参数。
     *
     * @var array<string,mixed>
     */
    protected $requestMemo = [];
    
    public function __construct($container)
    {
        $this->container = $container;
    }

    public function register()
    {
        $this->init_hooks();
    }

    public function init_hooks()
    {
        //  Handling logged in users Ajax ask
        add_action('wp_ajax_lofty_idx', [$this, 'handle_request']);

        //  Handling of non-logged in users Ajax ask
        add_action('wp_ajax_nopriv_lofty_idx', [$this, 'handle_request']);

        add_action('wp_ajax_lofty_idx_api', [$this, 'api_request_proxy']);

        add_action('wp_ajax_nopriv_lofty_idx_api', [$this, 'api_request_proxy']);

        add_action('wp_ajax_lofty_idx_customization', [$this, 'handle_customization_data']);

        // 独立 PV 统计 action：不走 handle_request 的 cache 逻辑，每次都打 wp-plugin-server，
        // 用于触发 addLeadAccessTracking 写 lead_action_tracking 表（AM-584538）。
        add_action('wp_ajax_lofty_idx_pv', [$this, 'handle_pv_tracking']);
        add_action('wp_ajax_nopriv_lofty_idx_pv', [$this, 'handle_pv_tracking']);

        add_action('lofty_idx_add_internal_routes_to_menu', [$this, 'add_internal_routes_to_menu'], 200);

        // Property alert email links built for a Lofty website, opened on this site after it
        // took over the domain (AM-635347).
        add_action('init', [$this, 'handle_legacy_alert_link'], 1);
    }

    /**
     * The only two url shapes a Lofty website alert email can carry. Matched in full, so no other
     * path under /admin or /api on the site is touched.
     */
    private const LEGACY_ALERT_LINK_PATTERNS = [
        '#^/admin/lead/alert/url/[A-Za-z0-9-]{1,128}/[A-Za-z0-9-]{1,128}/-?\d{1,19}$#',
        '#^/api/link-gateway/agent-transfer/[A-Za-z0-9._-]{1,4096}$#',
    ];

    /**
     * Redirects a legacy property alert link to the matching page of this site.
     *
     * The backend resolves the link and answers with the target url. Whenever the link cannot be
     * resolved this returns without output and WordPress serves its normal 404.
     */
    public function handle_legacy_alert_link()
    {
        $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper(sanitize_key($_SERVER['REQUEST_METHOD'])) : '';
        if ($method !== 'GET' || empty($_SERVER['REQUEST_URI'])) {
            return;
        }

        $path = wp_parse_url(wp_unslash($_SERVER['REQUEST_URI']), PHP_URL_PATH);
        if (!is_string($path)) {
            return;
        }
        // WordPress installed in a subdirectory: match the path below the site home.
        $home_path = rtrim((string) wp_parse_url(home_url(), PHP_URL_PATH), '/');
        if ($home_path !== '') {
            if (!str_starts_with($path, $home_path . '/')) {
                return;
            }
            $path = substr($path, strlen($home_path));
        }

        $matched = false;
        foreach (self::LEGACY_ALERT_LINK_PATTERNS as $pattern) {
            if (preg_match($pattern, $path) === 1) {
                $matched = true;
                break;
            }
        }
        if (!$matched) {
            return;
        }

        $settings = get_option('lofty_idx_settings');
        if (!is_array($settings) || empty($settings['lofty_idx_api_key'])) {
            return;
        }

        $args = ['path' => $path];
        foreach (['url' => 2048, 'isPopup' => 5, 'schedule' => 5] as $name => $max_length) {
            if (!isset($_GET[$name]) || !is_string($_GET[$name])) {
                continue;
            }
            $value = wp_unslash($_GET[$name]);
            if ($value === '' || strlen($value) > $max_length) {
                continue;
            }
            $args[$name] = $value;
        }

        try {
            $headers = array_merge(
                ['Accept' => 'application/json'],
                $this->build_auth_headers($settings['lofty_idx_api_key'], LoftyIDXHelpers::get_current_url(), '')
            );
        } catch (\Exception $e) {
            return;
        }

        // http_build_query encodes every value, so "url" cannot add parameters of its own.
        $response = $this->remote_request(
            'GET',
            $this->api_url . 'alert-link/redirect?' . http_build_query($args, '', '&', PHP_QUERY_RFC3986),
            ['headers' => $headers, 'timeout' => 5, 'redirection' => 0]
        );
        if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) {
            return;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        if (!is_array($body)
            || !isset($body['status']['code']) || (int) $body['status']['code'] !== 0
            || !isset($body['data']['location']) || !is_string($body['data']['location'])) {
            return;
        }

        // The visitor is never sent to another host: the location must be on this site's domain,
        // and only its path and query are used, on top of home_url().
        $target = wp_parse_url($body['data']['location']);
        if (!is_array($target)
            || empty($target['scheme']) || !in_array(strtolower($target['scheme']), ['http', 'https'], true)
            || empty($target['host']) || isset($target['user']) || isset($target['pass'])
            || empty($target['path']) || $target['path'][0] !== '/' || str_starts_with($target['path'], '//')) {
            return;
        }
        // A development install proxying a real site declares that site in LOFTY_API_REFERRER.
        $site_host = strlen(LOFTY_API_REFERRER) > 0
            ? wp_parse_url(LOFTY_API_REFERRER, PHP_URL_HOST)
            : wp_parse_url(home_url(), PHP_URL_HOST);
        if (!is_string($site_host)
            || $this->strip_www($target['host']) !== $this->strip_www($site_host)) {
            return;
        }

        $redirect = home_url($target['path']);
        if (isset($target['query']) && $target['query'] !== '') {
            $redirect .= '?' . $target['query'];
        }

        nocache_headers();
        wp_safe_redirect($redirect, 302, 'Lofty IDX');
        exit;
    }

    private function strip_www($host)
    {
        $host = strtolower($host);
        return str_starts_with($host, 'www.') ? substr($host, 4) : $host;
    }

    /**
     * 独立 PV 上报 handler，所有 lofty-idx 页面 head 里 <script>new Image().src=...</script>
     * 触发，HTML 解析时即上报。不走 cache，fire-and-forget 转发到 wp-plugin-server tracking endpoint。
     * 入参由 query param 传入（img 像素请求带不了 header）：
     *   - action=lofty_idx_pv（注册的 wp_ajax action）
     *   - path=/wp-plugin/tracking/page-view（wp-plugin-server 接口）
     *   - listingId / isSold / pageUrl / trackingpagekey
     * 返回 1x1 透明 GIF。
     */
    public function handle_pv_tracking()
    {
        try {
            $params = LoftyIDXHelpers::get_request_param();
            $path = isset($params['path']) ? $params['path'] : '';
            if (empty($path)) {
                $this->outputPixelGif();
                return;
            }
            $default_headers = $this->set_default_headers();
            if (!is_array($default_headers)) {
                $this->outputPixelGif();
                return;
            }
            // img 像素请求带不了 header，trackingpagekey 由 query param 传入，转成 header 让
            // wp-plugin-server SiteTrackingServiceImpl.addLeadAccessTracking 走原有 header 读取路径。
            if (isset($params['trackingpagekey'])) {
                $default_headers['trackingpagekey'] = sanitize_text_field($params['trackingpagekey']);
            }
            $args = array_replace_recursive([], $params);
            unset($args['path']);
            unset($args['action']);
            unset($args['trackingpagekey']);
            if (str_ends_with($this->api_url, 'wp-plugin/') && str_starts_with($path, '/wp-plugin')) {
                $path = ltrim(str_replace('/wp-plugin', '', $path), '/');
            }
            $path = ltrim($path, '/');
            // Same checks as handle_request: this action is also open to anonymous visitors.
            if (!$this->is_valid_api_path($path)
                || ($this->is_admin_api($path) && !current_user_can('manage_options'))) {
                $this->outputPixelGif();
                return;
            }
            $url = add_query_arg($args, $this->api_url . $path);
            // fire-and-forget：不等响应（blocking=false）但 timeout 留 1s，给 TCP socket
            // connect + 发送 HTTP request bytes 完成的时间，否则 0.01s 会让 WP_HTTP_Streams
            // 直接 abort，请求根本发不到 wp-plugin-server（AM-584538 stage 验证失败的根因）。
            wp_remote_get($url, [
                'headers' => $default_headers,
                'timeout' => 1,
                'blocking' => false,
            ]);
        } catch (\Exception $e) {
            // 静默失败：像素上报失败不影响业务，但保证返回 GIF 让 <img> 不报错
        }
        $this->outputPixelGif();
    }

    private function outputPixelGif()
    {
        header('Content-Type: image/gif');
        header('Cache-Control: no-cache, no-store, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
        echo base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
        wp_die('', '', ['response' => 200]);
    }

    public function api_request_proxy()
    {
        LoftyIDXListingApi::index();
    }


    public function handle_customization_data()
    {
        try{
            $params = LoftyIDXHelpers::get_request_param();
            $path = ltrim($params['path'] ?? '', '/');
            $method = strtolower(sanitize_key(isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET'));
    
            if (empty($path)) {
                return $this->fail('Missing path parameter');
            }
            if ($method === 'get' && $path === 'get-custom-data') {
                // Only the Customization admin page reads this; it needs the same capability.
                if (!current_user_can('manage_options')) {
                    return $this->fail('permission denied');
                }
                return $this->success(LoftyIDXCustomizationHelper::getCustomData());
            }
            if ($method === 'post' && $path === 'set-custom-data') {
                if (!current_user_can('manage_options') ) {
                    return $this->fail('permission denied');
                }
                if (!$this->verify_admin_nonce()) {
                    return $this->fail(self::NONCE_EXPIRED_MESSAGE);
                }
                $config=$params['config'];  // stdClass
                $custom_css=$config->custom_css;
                $custom_js=$config->custom_js;
                $custom_html=$config->custom_html;

                LoftyIDXCustomizationHelper::setCustomData([
                    'css' => $custom_css,
                    'js'=> $custom_js,
                    'html'=> $custom_html
                ]);

                return $this->success(true);
            }
        } catch(\Exception $e){
            error_log('[lofty-idx] customization request failed: ' . $e->getMessage());
            return $this->fail('request failed');
        }
        wp_die();
    }

    public function handle_request()
    {
        try {
            $params = LoftyIDXHelpers::get_request_param();
            $path = $params['path'] ?? '';
            $request_method = strtolower(sanitize_key($_SERVER['REQUEST_METHOD'] ?? 'GET'));

            if($request_method === 'post' && trim($path, '/') === 'token/key/check'){
                if (!current_user_can('manage_options') ) {
                    return $this->fail('permission denied');
                }
                if (!$this->verify_admin_nonce()) {
                    return $this->fail(self::NONCE_EXPIRED_MESSAGE);
                }
                return $this->updateApiKey($params);
            }

            $default_headers = $this->set_default_headers();

            if (empty($path)) {
                return $this->fail('Missing path parameter');
            }

            if ($request_method === 'get' && trim($path, '/') === 'update-routes'){
                // flush rewrite + 清路由缓存属于改站点状态的特权操作，
                // 必须限管理员，避免匿名访客反复触发。CHIME-70506。
                if (!current_user_can('manage_options')) {
                    return $this->fail('permission denied');
                }
                // It changes site state on a GET, so another site must not be able to make an
                // administrator's browser send it (CSRF). See VRP-1744.
                if (!$this->verify_admin_nonce()) {
                    return $this->fail(self::NONCE_EXPIRED_MESSAGE);
                }
                do_action('lofty_idx_uninstall_rewrite_rules');
                do_action('lofty_idx_flush_rewrite_rules');
                LoftyIDXApiCache::deleteApiCacheData('admin/common/page/router');
                return $this->success(true);
            }

            if ($request_method === 'get' && trim($path, '/') === 'get-current-version') {
                // Only the admin update notice reads it (PluginUpdate.vue). See VRP-1744.
                if (!current_user_can('manage_options')) {
                    return $this->fail('permission denied');
                }
                global $wp_filesystem;
                if (empty($wp_filesystem)) {
                    require_once(ABSPATH . 'wp-admin/includes/file.php');
                    WP_Filesystem();
                }
                $readme_content = $wp_filesystem->get_contents(LOFTY_IDX_PATH . 'readme.txt');
                if (preg_match('/Stable tag:\s*([0-9]+\.[0-9]+\.[0-9]+)/', $readme_content, $matches)) {
                    return $this->success($matches[1]);
                }
                return $this->success(null);
            }

            // handle website logout, not wp logout
            if($request_method === 'get' && trim($path, '/') === 'lofty-logout') {
                $this->lofty_clear_cookie('lofty_idx_lead_id');
                $this->lofty_clear_cookie('lofty_idx_virtual_user_id');
                return $this->success(true);
            }

            if(str_ends_with($this->api_url, 'wp-plugin/') && str_starts_with($path, '/wp-plugin')){
                $path = ltrim(str_replace('/wp-plugin', '', $path), '/');
            }
            $path = ltrim($path, '/');

            // The path must stay below the API base. See VRP-1392.
            if (!$this->is_valid_api_path($path)) {
                return $this->fail('invalid path');
            }

            // Backend admin APIs may only be called by WordPress administrators.
            // This action is also registered as wp_ajax_nopriv_lofty_idx, so without this
            // check anonymous visitors could change site settings (including submitJs that
            // runs on visitor pages) through the proxy with the site key. See ACS-3034.
            if ($this->is_admin_api($path) && !current_user_can('manage_options')) {
                return $this->fail('permission denied');
            }
            // Admin writes also need the nonce, so another site cannot make an administrator's
            // browser send them (CSRF). See VRP-1381.
            if ($request_method === 'post' && $this->is_admin_api($path) && !$this->verify_admin_nonce()) {
                return $this->fail(self::NONCE_EXPIRED_MESSAGE);
            }

            $url = $this->api_url . $path;
            $args = array_replace_recursive([], $params);
            unset($args['path']);
            unset($args['action']);
            unset($args['_ajax_nonce']);

            if ($request_method === 'get') {
                $url = add_query_arg($args, $url);

                $cache_args = $this->cache_args($path, $args, $default_headers);
                // Check cache first
                $cacheData = LoftyIDXApiCache::getApiCacheData($path, 'GET', $cache_args);
                if($cacheData !== false) {
                    // Check if it's an error response cache
                    if (isset($cacheData['is_error']) && $cacheData['is_error'] === true) {
                        return $this->fail('API temporarily unavailable');
                    }
                    // It's a valid cached response, use it
                    return $this->handle_response($cacheData);
                }

                // No cache, make the API call
                // 读路径超时 10s→3s：init-info 等在页面渲染期同步拉取，10s 会长时间占住
                // PHP worker，后端一抖动就拖垮整个托管平台（Blok 报告 §3.4）。CHIME-70506。
                $response = $this->remote_request('GET', $url, [
                    'headers' => $default_headers,
                    'timeout' => 3,
                ]);
                
                // 超时 / 连接失败时 wp_remote_get() 返回的是 WP_Error 对象而不是数组，
                // 原先的 isset($response['response']['code']) 对它恒为 false，看似安全，
                // 实则让下游 handle_response() 拿着对象当数组读，整条请求变成 500（Blok 报告 §3）。
                // 这里与 get_data() 的判定对齐，任何失败形态都落到 else 分支，保证 300s 错误缓存
                // 一定写得进去 —— 它是上游抖动时唯一的熔断，写不进去就会无限重试打挂后端。
                if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) == 200) {
                    LoftyIDXApiCache::setApiCacheData($path, $response, 'GET', $cache_args, 3600);
                } else {
                    if (is_wp_error($response)) {
                        error_log('[lofty-idx] upstream request failed: path=' . $path
                            . ' error_code=' . $response->get_error_code()
                            . ' error_message=' . $response->get_error_message());
                    }
                    // Cache the error for a short time (5 minutes) to prevent repeated API calls
                    $errorCache = ['is_error' => true, 'timestamp' => time()];
                    LoftyIDXApiCache::setApiCacheData($path, $errorCache, 'GET', $cache_args, 300);
                }
                return $this->handle_response($response);
            } elseif ($request_method === 'post') {
                $response = $this->remote_request('POST', $url, [
                    'headers' => $default_headers,
                    'body' => wp_json_encode($args),
                    'timeout' => 10,
                ]);
                if ($this->is_page_config_write($path)) {
                    LoftyIDXApiCache::clearPageInitInfo();
                    $this->requestMemo = [];
                }
                return $this->handle_response($response);
            }
            return $this->fail('Unsupported request method');
        } catch (\Throwable $e) {
            // 用 \Throwable 而不是 \Exception：PHP 的 Error（TypeError / DivisionByZeroError 等）
            // 不继承 Exception，漏到这里会直接变成 500 白屏而不是一个可处理的失败响应。
            error_log('[lofty-idx] proxy request aborted: ' . $e->getMessage()
                . ' at ' . $e->getFile() . ':' . $e->getLine());
            // The message stays in the error log; visitors only get a generic one.
            return $this->fail('request failed');
        }
        wp_die();
    }

    private const NONCE_EXPIRED_MESSAGE = 'Your session has expired. Please refresh the page and try again.';

    /**
     * Nonce of admin write requests. The admin pages get it from LoftyIdxUtils.ajax_nonce
     * (LoftyIDXTemplateServiceProvider) and send it as the _ajax_nonce query parameter.
     */
    private function verify_admin_nonce()
    {
        return check_ajax_referer('lofty-idx-ajax-nonce', '_ajax_nonce', false) !== false;
    }

    /**
     * 后台保存页面配置的写接口。init-info 的响应由这几类数据拼成（页面设置、筛选条件、
     * 样式 / submitJs），任何一个写入后都要清 init-info 缓存。
     *
     * page-config/update/ 后面带页面类型（FEATURED_LISTING、MARKET_REPORT_PAGE …），按前缀匹配。
     */
    private function is_page_config_write($path)
    {
        return $path === 'admin/common/page/setting/update'
            || $path === 'admin/listing-search/searchCondition/saveOrUpdate'
            || strpos($path, 'admin/common/page/page-config/update/') === 0;
    }

    /**
     * Backend APIs that only the plugin's admin pages call but that live outside admin/* and
     * save-data/*: the image upload of the settings pages, the update notice and the SEO
     * variable list of the meta tag editor. Visitor pages read the SEO variables through
     * get_data(), which does not pass this check. See VRP-1744.
     */
    private const ADMIN_ONLY_PATHS = [
        'evaluation/upload-aws/image',
        'version/admin/new',
        'seo/original-param',
    ];

    /**
     * Backend admin APIs: admin/*, save-data/* and ADMIN_ONLY_PATHS, WordPress administrators
     * only, for every HTTP method. Visitor-side endpoints live outside these (/report/*,
     * /common-info).
     *
     * Callers check manage_options, the same capability the plugin's admin menu requires
     * (LoftyIDXSettingsServiceProvider), so anyone who can open the admin pages passes.
     */
    private function is_admin_api($path)
    {
        $segments = $this->resolve_api_path($path);
        // A path that leaves the API base is rejected by the callers anyway; treat it as admin
        // here as well so this check never lets it through on its own.
        return $segments === null
            || in_array($segments[0] ?? '', ['admin', 'save-data'], true)
            || in_array(implode('/', $segments), self::ADMIN_ONLY_PATHS, true);
    }

    /**
     * Whether the path stays below the API base once . / .. segments are resolved.
     */
    private function is_valid_api_path($path)
    {
        return $this->resolve_api_path($path) !== null;
    }

    /**
     * Segments of the path below the API base, as the request will actually resolve.
     *
     * The request url is api_url . $path, and curl, nginx and the backend all resolve . / ..
     * segments against the whole url path. So they are resolved here on top of the base path
     * of api_url (/wp-api/wp-plugin/): a path that climbs above the base, such as
     * ../../wp-api/wp-plugin/admin/..., returns null instead of passing as "wp-api".
     *
     * Decodes once (the backend decodes once as well), normalizes separators and case and drops
     * ;parameters, so variants such as %61dmin/, report/../admin/ or admin;x/ resolve to admin.
     */
    private function resolve_api_path($path)
    {
        $path_only = explode('?', (string) $path, 2)[0];
        $path_only = explode('#', $path_only, 2)[0];
        $normalized = strtolower(str_replace('\\', '/', rawurldecode($path_only)));

        $base = [];
        foreach (explode('/', strtolower((string) wp_parse_url($this->api_url, PHP_URL_PATH))) as $segment) {
            if ($segment !== '') {
                $base[] = $segment;
            }
        }
        $base_count = count($base);

        $segments = $base;
        foreach (explode('/', $normalized) as $segment) {
            $segment = explode(';', $segment, 2)[0];
            if ($segment === '' || $segment === '.') {
                continue;
            }
            if ($segment === '..') {
                if (count($segments) <= $base_count) {
                    return null;
                }
                array_pop($segments);
                continue;
            }
            $segments[] = $segment;
        }

        $segments = array_slice($segments, $base_count);
        if (isset($segments[0]) && $segments[0] === 'wp-plugin') {
            array_shift($segments);
        }
        return $segments;
    }

    public function initLoftyNavMenu($body)
    {
        $data = json_decode($body);
        if($data->status->code === 0) {
            do_action('lofty_idx_add_internal_routes_to_menu');
        }
    }
    function add_internal_routes_to_menu()
    {
        // Check if auto-set primary menu is enabled
        $settings = get_option('lofty_idx_settings', []);
        $auto_set_primary = isset($settings['lofty_idx_auto_set_primary_menu']) ? $settings['lofty_idx_auto_set_primary_menu'] : '1'; // Default to enabled for backward compatibility
        
        // First, check if a menu exists or create one
        $menu_name = 'Lofty IDX';
        $menu_exists = wp_get_nav_menu_object($menu_name);

        $routes = LoftyIDXRouter::getRoutes();

        if (!$menu_exists) {
            $menu_id = wp_create_nav_menu($menu_name);
        } else {
            $menu_id = $menu_exists->term_id;
        }

        // Define your internal routes, or get routes from api
        $internal_routes = array(
            [
                'title' => 'Home',
                'url' => '/',
                'order' => 1
            ],
            [
                'title' => 'Featured',
                'url' => $routes['feature-listing']['url'] ?? '/feature-listing',
                'order' => 2
            ],
            [
                'title' => 'Search',
                'url' => $routes['listing']['url'] ?? '/listing',
                'order' => 3
            ],
            [
                'title' => 'Profile',
                'url' => '/profile',
                'order' => 4
            ]
        );

        // Add each route as a menu item
        foreach ($internal_routes as $route) {
            // Check if menu item already exists
            $existing_items = wp_get_nav_menu_items($menu_id);
            $item_exists = false;

            foreach ($existing_items as $existing_item) {
                if ($existing_item->type === 'custom' && $existing_item->url == home_url($route['url'])) {
                    $item_exists = true;
                    break;
                }
            }

            if (!$item_exists) {
                wp_update_nav_menu_item($menu_id, 0, [
                    'menu-item-title' => $route['title'],
                    'menu-item-url' => home_url($route['url']),
                    'menu-item-status' => 'publish',
                    'menu-item-type' => 'custom',
                    'menu-item-position' => $route['order']
                ]);
            }
        }

        // Only set this menu as primary menu if the setting is enabled
        if ($auto_set_primary === '1') {
            $locations = get_theme_mod('nav_menu_locations');
            $locations['primary-menu'] = $menu_id;
            set_theme_mod('nav_menu_locations', $locations);
        }
    }

    public function get_data($path, $args = [])
    {
        if(str_ends_with($this->api_url, 'wp-plugin/') && str_starts_with($path, '/wp-plugin')){
            $path = ltrim(str_replace('/wp-plugin', '', $path), '/');
        }
        $path = ltrim($path, '/');
        $url = $this->api_url . $path;
        $settings = get_option('lofty_idx_settings');
        $hasApiKey = is_array($settings) && !empty($settings['lofty_idx_api_key']);
        $default_headers = [];
        if ($path !== 'admin/common/page/router' || $hasApiKey) {
            $default_headers = $this->set_default_headers();
        }
        unset($args['path']);
        $url = add_query_arg($args, $url);

        // 同一次页面渲染里，同一个 GET 只取一次：一个页面放多个 listing widget 时，
        // 每个 widget 都会要同一份 init-info。站点关掉缓存（lofty_idx_cache_enabled）
        // 或路径不在白名单时，下面的 transient 缓存帮不上忙，这里兜住。失败结果也记，
        // 避免上游故障时同一页面连等多个 3s 超时。
        $memoKey = md5($path . '|' . wp_json_encode($args));
        if (array_key_exists($memoKey, $this->requestMemo)) {
            return $this->requestMemo[$memoKey];
        }
        return $this->requestMemo[$memoKey] = $this->fetch_data($path, $url, $args, $default_headers, $hasApiKey);
    }

    /**
     * Cache key parameters for a GET. Including-Inactive-Mls changes what the backend returns
     * but is a header, not a parameter, so it is added here; otherwise a request carrying it
     * would fill the cache entry that normal visitors read. See VRP-1390.
     *
     * The signed-in lead is sent too (set_default_headers). Of the cached paths only
     * search/realTimeListings depends on it: the backend marks that lead's saved listings
     * (collectStatus). Without the lead in the key, other visitors were served one lead's saved
     * listings from the cache, so for that path a signed-in lead gets an entry of their own;
     * anonymous visitors still share one (ACS-3216). The other cached paths return site-level
     * data and stay shared, so signed-in leads do not use up the per-path key limit.
     */
    private function cache_args($path, $args, $default_headers)
    {
        // The cache-dimension keys are set only here, never taken from the request: an anonymous
        // visitor could otherwise send __lead=md5('lead|<id>') and read or overwrite that lead's
        // entry (ACS-3243).
        unset($args['__lead'], $args['__including_inactive_mls']);
        if (is_array($default_headers) && isset($default_headers['Including-Inactive-Mls'])) {
            $args['__including_inactive_mls'] = (string) $default_headers['Including-Inactive-Mls'];
        }
        $lead_id = LoftyIDXApiCache::isLeadScoped($path) ? LoftyIDXHelpers::current_lead_id() : '';
        if ($lead_id !== '') {
            $args['__lead'] = md5('lead|' . $lead_id);
        }
        return $args;
    }

    private function fetch_data($path, $url, $args, $default_headers, $hasApiKey)
    {
        $args = $this->cache_args($path, $args, $default_headers);
        // Check cache first
        $cachedResponse = LoftyIDXApiCache::getApiCacheData($path, 'GET', $args);
        if($cachedResponse !== false) {
            // Check if it's an error response cache
            if (isset($cachedResponse['is_error']) && $cachedResponse['is_error'] === true) {
                return false;
            }
            // It's a valid cached response, use it
            if (is_wp_error($cachedResponse) || $cachedResponse['response']['code'] != 200) {
                return false;
            }
            $body = wp_remote_retrieve_body($cachedResponse);
            return json_decode($body, true);
        }
        
        // No cache, make the API call
        // 渲染期读路径超时 10s→3s，避免后端抖动时长时间占住 PHP worker。CHIME-70506。
        $response = $this->remote_request('GET', $url, ['headers' => $default_headers, 'timeout'=> 3]);

        if (is_wp_error($response) || $response['response']['code'] != 200) {
            // Cache the error for a short time (5 minutes) to prevent repeated API calls
            $errorCache = ['is_error' => true, 'timestamp' => time()];
            LoftyIDXApiCache::setApiCacheData($path, $errorCache, 'GET', $args, 60);
            return false;
        }
        if ($hasApiKey) {
            LoftyIDXApiCache::setApiCacheData($path, $response, 'GET', $args);
        }
        $body = wp_remote_retrieve_body($response);
        return json_decode($body, true);
    }


    public function post_data($path, $params, $timeout = 10)
    {
        if(str_ends_with($this->api_url, 'wp-plugin/') && str_starts_with($path, '/wp-plugin')){
            $path = ltrim(str_replace('/wp-plugin', '', $path), '/');
        }
        $path = ltrim($path, '/');
        $url = $this->api_url . $path;
        unset($params['path']);
        unset($params['action']);
        $default_headers = $this->set_default_headers();
        $response = $this->remote_request('POST', $url, [
            'headers' => $default_headers,
            'timeout'=> $timeout,
            'body'=> wp_json_encode($params)
        ]);
        if (is_wp_error($response) || $response['response']['code'] != 200) {
            return false;
        }
        $body = wp_remote_retrieve_body($response);
        return json_decode($body, true);
    }

    public function updateApiKey($params)
    {
        $url = $this->api_url . 'token/key/check';
        $response = wp_remote_post($url, [
            'headers' => ['Content-Type' => 'application/json'],
            'timeout'=> 10,
            'body'=> wp_json_encode($params)
        ]);
        if (is_wp_error($response)) {
            return $this->fail($response->get_error_message());
        }
        $this->initLoftyNavMenu(wp_remote_retrieve_body($response));
        do_action('lofty_idx_uninstall_rewrite_rules');
        do_action('lofty_idx_flush_rewrite_rules');
        LoftyIDXApiCache::deleteApiCacheData('admin/common/page/router');
        $this->requestMemo = [];
        return $this->handle_response($response);
    }

    public function set_default_headers()
    {
        $params = LoftyIDXHelpers::get_request_param();
        $settings = get_option('lofty_idx_settings');

        if (empty($settings) || !isset($settings['lofty_idx_api_key'])) {
            return $this->fail('please set the API key in the settings first');
        }
        $secret = $settings['lofty_idx_api_key'];
        $default_headers = [
          'Content-Type' => 'application/json',
          'Accept' => 'application/json',
        ];


        if (
            isset($params['complianceCheck']) &&
            $params['complianceCheck'] === true &&
            isset($params['mlsOrgId']) && (
            ($params['lofty_page'] ?? null) == 'listing' ||
            ($params['lofty_page'] ?? null) == 'sold-listing' ||
            ($params['pageKey'] ?? null) == 'sold_listing' ||
            ($params['pageKey'] ?? null) == 'search'
            )
        ) {
            $default_headers['Including-Inactive-Mls'] = true;
        }
        
        // getallheaders() 返回的 header 名 case 不固定（Trackingpagekey / TRACKINGPAGEKEY 等），
        // HTTP 头本身 case 不敏感。统一转小写再匹配，否则 trackingpagekey/including-inactive-mls
        // 永远拿不到 —— 之前 wp-plugin-server addLeadAccessTracking 完全不工作的根因（AM-584538）。
        $headers = array_change_key_case($this->get_all_headers(), CASE_LOWER);
        if (!isset($default_headers['Including-Inactive-Mls'])) {
            if (isset($headers['including-inactive-mls'])) {
                $default_headers['Including-Inactive-Mls'] = $headers['including-inactive-mls'];
            }
        }
        if (isset($headers['trackingpagekey'])) {
            $default_headers['trackingpagekey'] = $headers['trackingpagekey'];
        }
        // reCAPTCHA v3 token of the register forms (src/common/recaptcha.js). The Lofty backend
        // rejects registrations without one (VRP-320), so pass it through unchanged. Tokens are
        // base64url-like; anything else is dropped rather than forwarded.
        if (isset($headers['x-recaptcha-token'])
            && preg_match('/^[A-Za-z0-9_\-]{1,4096}$/', (string) $headers['x-recaptcha-token'])) {
            $default_headers['X-Recaptcha-Token'] = $headers['x-recaptcha-token'];
        }
        // 只读，绝不在这里写 cookie（CHIME-70047 / AM-611324）。
        // 本方法被 handle_pv_tracking(L71) / handle_request(L170) / get_data(L350) / post_data(L396)
        // 共用，而 get_data 会在页面渲染期被调用（init 钩子 → add_rewrite_rules →
        // LoftyIDXRouter::getRoutes → get_data('/admin/common/page/router')），此时 setcookie 会把
        // Set-Cookie 打在可缓存的主 HTML 响应头上。CDN 缓存该响应后重放，所有访客共享同一个
        // virtual user id，lead 归因全部塌成一个 ID。
        // 身份 cookie 现由前端 bootstrap 生成（LoftyIDXTemplateServiceProvider::inject_vuid_bootstrap），
        // 浏览器写 cookie 不受任何页面/CDN 缓存影响。
        $default_headers['loftyVirtualUserId'] = isset($_COOKIE['lofty_idx_virtual_user_id'])
            ? sanitize_text_field(wp_unslash($_COOKIE['lofty_idx_virtual_user_id']))
            : '';
        // Only a lead id from the signed login cookie is sent (VRP-1377); the old wpLead request
        // parameter let any visitor name a lead and had no caller in the plugin.
        $lead_id = LoftyIDXHelpers::current_lead_id();
        try {
            $default_headers = array_merge(
                $default_headers,
                $this->build_auth_headers($secret, LoftyIDXHelpers::get_current_url(), (string) $lead_id)
            );
        } catch (\Exception $e) {
            // A malformed API key: send the request unsigned and let the backend answer 401, as it
            // does for any invalid key. get_data() runs during page rendering, so never throw here.
            error_log('[lofty-idx] request not signed: ' . $e->getMessage());
        }
     // error_log("default_headers:===============> " . json_encode($default_headers). ' '. json_encode($params). ' '. json_encode($headers));
        return $default_headers;
    }

    /**
     * Handle the response data from an external request.
     *
     * @param mixed $response The response data to handle.
     * @return mixed Processed response data.
     */
    public function handle_response($response)
    {
        // 必须在任何下标读取之前判定：(array) 强转会把 WP_Error 变成普通数组，
        // 之后的 is_wp_error() 恒为 false，等于没有守卫。
        if (is_wp_error($response)) {
            return $this->fail($response->get_error_message());
        }
        $code = wp_remote_retrieve_response_code($response);
        $message = wp_remote_retrieve_response_message($response);
        if ($code != 200) {
            return $this->fail($message);
        }
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, false); //  Decoding the Response body For array
        if (isset($data->data) && isset($data->data->user) && !empty($data->data->user->id)) {
            $cookie = LoftyIDXHelpers::lead_cookie_value($data->data->user->id);
            if ($cookie !== null) {
                $this->lofty_set_cookie(LoftyIDXHelpers::LEAD_COOKIE, $cookie, LoftyIDXHelpers::LEAD_COOKIE_TTL, true);
                LoftyIDXHelpers::reset_current_lead_id();
            }
        }
        return wp_send_json($data, 200);
    }

    private const CLOCK_OFFSET_TRANSIENT = 'lofty_idx_clock_offset_ms';

    /**
     * Authentication headers of a backend request (VRP-1375).
     *
     * The API key itself is never sent. The request fields are signed with it (HMAC-SHA256) and
     * the backend, which stores the same key, recomputes the signature. Replaces the old wpKey /
     * referrerUrl / wpLead headers, which were AES-encrypted with a key shipped in every copy of
     * the plugin. Referrer and lead are URL-encoded so the header values stay ASCII, and the
     * signature covers them exactly as sent.
     *
     * @throws \Exception If the API key is not a valid Lofty API key.
     */
    private function build_auth_headers($api_key, $referrer, $lead_id)
    {
        $headers = [
            'Lofty-Auth-Version' => '1',
            'Lofty-Agent-Id' => self::agent_id_from_api_key($api_key),
            'Lofty-Referrer' => rawurlencode((string) $referrer),
            'Lofty-Lead' => rawurlencode((string) $lead_id),
        ];
        return $this->sign_auth_headers($headers, $api_key);
    }

    /**
     * Sets a fresh timestamp and the signature on headers built by build_auth_headers().
     */
    private function sign_auth_headers($headers, $api_key)
    {
        $timestamp = (string) $this->now_millis();
        $headers['Lofty-Timestamp'] = $timestamp;
        $canonical = "v1\n" . $headers['Lofty-Agent-Id'] . "\n" . $timestamp
            . "\n" . $headers['Lofty-Referrer'] . "\n" . $headers['Lofty-Lead'];
        $headers['Lofty-Signature'] = hash_hmac('sha256', $canonical, (string) $api_key);
        return $headers;
    }

    /**
     * The agent id from the payload of the API key (a JWT issued by the backend). Only read to tell
     * the backend which agent's keys to check; the backend verifies the signature, not this value.
     *
     * @throws \Exception If the API key is not a JWT carrying a numeric agentId.
     */
    private static function agent_id_from_api_key($api_key)
    {
        $parts = explode('.', (string) $api_key);
        if (count($parts) !== 3) {
            throw new \Exception('Invalid API key.');
        }
        $payload = strtr($parts[1], '-_', '+/');
        $payload .= str_repeat('=', (4 - strlen($payload) % 4) % 4);
        $claims = json_decode((string) base64_decode($payload, true), true, 512, JSON_BIGINT_AS_STRING);
        $agent_id = is_array($claims) && isset($claims['agentId']) ? (string) $claims['agentId'] : '';
        if (!preg_match('/^\d{1,19}$/', $agent_id)) {
            throw new \Exception('Invalid API key.');
        }
        return $agent_id;
    }

    /**
     * Current time in milliseconds, corrected by the offset learned from the backend when this
     * server's clock was off.
     */
    private function now_millis()
    {
        return (int) round(microtime(true) * 1000) + (int) get_transient(self::CLOCK_OFFSET_TRANSIENT);
    }

    /**
     * wp_remote_get / wp_remote_post for backend calls. When the backend rejects the timestamp
     * (this server's clock is more than 5 minutes off), the offset is taken from the response Date
     * header, kept for a day, and the request is signed again and retried once.
     */
    private function remote_request($method, $url, $args)
    {
        $response = $method === 'POST' ? wp_remote_post($url, $args) : wp_remote_get($url, $args);
        if (is_wp_error($response)
            || (int) wp_remote_retrieve_response_code($response) !== 401
            || wp_remote_retrieve_header($response, 'lofty-auth-error') !== 'timestamp'
            || empty($args['headers']['Lofty-Signature'])) {
            return $response;
        }
        $server_time = strtotime((string) wp_remote_retrieve_header($response, 'date'));
        $settings = get_option('lofty_idx_settings');
        if (!$server_time || !is_array($settings) || empty($settings['lofty_idx_api_key'])) {
            return $response;
        }
        set_transient(
            self::CLOCK_OFFSET_TRANSIENT,
            $server_time * 1000 - (int) round(microtime(true) * 1000),
            DAY_IN_SECONDS
        );
        $args['headers'] = $this->sign_auth_headers($args['headers'], $settings['lofty_idx_api_key']);
        return $method === 'POST' ? wp_remote_post($url, $args) : wp_remote_get($url, $args);
    }

    public function lofty_set_cookie($key, $value, $time = 10 * 365 * 24 * 3600, $httponly = false)
    {
        if (!headers_sent()) {
            // Same path and domain as before, so the new cookie replaces the old one.
            setcookie($key, $value, [
                'expires' => time() + $time,
                'path' => '/',
                'domain' => parse_url(site_url(), PHP_URL_HOST),
                'secure' => $httponly && is_ssl(),
                'httponly' => $httponly,
                'samesite' => 'Lax',
            ]);
        }
    }

    public function lofty_clear_cookie($key)
    {
        setcookie($key, '', time() - 3600, "/", parse_url(site_url(), PHP_URL_HOST));
        setcookie($key, '', time() - 3600, COOKIEPATH, COOKIE_DOMAIN); //  To maintain compatibility with previous versions.
    }

    public function respond($code, $message, $data = null)
    {
        wp_send_json([
          'status' => [
            'code' => $code,
            'message' => $message,
          ],
          'data' => $data
        ]);
        wp_die();
    }
    public function success($data, $message = 'success')
    {
        return $this->respond(200, $message, $data);
    }
    public function fail($message = 'fail', $data = null)
    {
        return $this->respond(400, $message, $data);
    }

    /**
     * 获取所有HTTP头信息，兼容低版本PHP
     * @return array
     */
    private function get_all_headers()
    {
        if (function_exists('getallheaders')) {
            return getallheaders();
        }
        
        $headers = [];
        foreach ($_SERVER as $name => $value) {
            if (substr($name, 0, 5) === 'HTTP_') {
                // 将 HTTP_HEADER_NAME 转换为 Header-Name 格式
                $header_name = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($name, 5)))));
                $headers[$header_name] = $value;
            }
        }
        
        return $headers;
    }
}
