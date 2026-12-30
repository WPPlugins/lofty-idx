<?php

namespace LoftyIDX\includes\providers;

use LoftyIDX\includes\LoftyIDXRouter;
use LoftyIDX\includes\pages\LoftyIDXListingDetailPage;
use LoftyIDX\includes\common\LoftyIDXListingSeo;
use Twig\Loader\FilesystemLoader;
use Twig\Environment;
use Twig\Cache\FilesystemCache;
use LoftyIDX\includes\twig\LoftyIDXResilientCache;
use LoftyIDX\includes\extensions\LoftyIDXTwigScriptExtension;
use LoftyIDX\includes\extensions\LoftyIDXTwigFunctionExtension;

defined('ABSPATH') || exit;

class LoftyIDXTemplateServiceProvider implements LoftyIDXBaseProvider
{
    protected $container = null;

    public $viewer = null; // template loader

    public function __construct($container)
    {
        $this->container = $container;
    }

    public function setup_template_engine()
    {
        $is_dev_mode = defined('LOFTY_ENABLE_TEMPLATE_CACHE') && LOFTY_ENABLE_TEMPLATE_CACHE;

        // Get cache path from configuration, with fallback to plugin directory
        $cache_path = $this->getCachePath();

        // Wrap the filesystem cache so a directory that turns read-only after
        // the writability probe degrades to no-cache instead of fataling.
        if (false === $cache_path) {
            $cache = false;
        } else {
            $cache = new LoftyIDXResilientCache(
                new FilesystemCache(
                    $cache_path,
                    $is_dev_mode ? FilesystemCache::FORCE_BYTECODE_INVALIDATION : 0
                )
            );
        }

        $loader = new FilesystemLoader(LOFTY_IDX_PATH . 'templates');
        $this->viewer = new Environment($loader, [
            'cache' => $cache,
            'auto_reload' => $is_dev_mode,
            'debug' => $is_dev_mode
        ]);

        $this->viewer->addExtension(new LoftyIDXTwigFunctionExtension());
        $this->viewer->addExtension(new LoftyIDXTwigScriptExtension($this->viewer));

        return $this->viewer;
    }

    /**
     * Get the template cache path, ensuring it exists and is writable
     * @return string The cache path to use
     */
    public function getCachePath()
    {
        // Use cache path from environment variable if configured
        $custom_cache_path = !empty(LOFTY_TEMPLATE_CACHE_PATH) ? trim(LOFTY_TEMPLATE_CACHE_PATH) : '';
        
        // Determine primary cache path
        if (!empty($custom_cache_path)) {
            // Handle both absolute and relative paths from environment
            if ($this->isAbsolutePath($custom_cache_path)) {
                $primary_cache_path = wp_normalize_path($custom_cache_path);
            } else {
                $primary_cache_path = wp_normalize_path(ABSPATH . ltrim($custom_cache_path, '/'));
            }
        } else {
            $primary_cache_path = LOFTY_IDX_PATH . 'cache';
        }

        // Try to use the primary cache path
        if ($this->ensureCacheDirectory($primary_cache_path)) {
            return $primary_cache_path;
        }

        // If primary path fails, try wp-content/cache/lofty-idx as fallback
        $wp_content_cache = WP_CONTENT_DIR . '/cache/lofty-idx';
        if ($this->ensureCacheDirectory($wp_content_cache)) {
            return $wp_content_cache;
        }

        // Final fallback to plugin directory
        $fallback_cache_path = LOFTY_IDX_PATH . 'cache';
        if ($this->ensureCacheDirectory($fallback_cache_path)) {
            return $fallback_cache_path;
        }

        // If all else fails, disable cache by returning false
        return false;
    }

    /**
     * Checks if a path is absolute.
     * @param string $path The path to check.
     * @return bool True if absolute, false otherwise.
     */
    private function isAbsolutePath($path)
    {
        // Check if path starts with a slash or a drive letter (Windows)
        return (strpos($path, '/') === 0 || (strpos($path, ':') !== false && strpos($path, ':') === 1));
    }

    /**
     * Ensure cache directory exists and is writable
     * @param string $path The directory path to check/create
     * @return bool True if directory is ready to use, false otherwise
     */
    private function ensureCacheDirectory($path)
    {
        try {
            // Check if directory exists
            if (!is_dir($path)) {
                // Try to create the directory
                if (!wp_mkdir_p($path)) {
                    return false;
                }
            }

            // Check if directory is writable
            if (!is_writable($path)) {
                return false;
            }

            // Create .htaccess file to protect cache directory
            $htaccess_file = $path . '/.htaccess';
            if (!file_exists($htaccess_file)) {
                $htaccess_content = "# Lofty IDX Template Cache\n";
                $htaccess_content .= "# Deny access to cache files\n";
                $htaccess_content .= "<Files \"*\">\n";
                $htaccess_content .= "    Require all denied\n";
                $htaccess_content .= "</Files>\n";
                
                file_put_contents($htaccess_file, $htaccess_content);
            }

            return true;
        } catch (Exception $e) {
            // Log error if logging is available
            if (function_exists('error_log')) {
                error_log('Lofty IDX: Failed to setup cache directory: ' . $e->getMessage());
            }
            return false;
        }
    }

    public function register()
    {
        $this->init_hooks();
        $this->setup_template_engine();
        $this->removeDefaultTitle();
    }

    public function removeDefaultTitle()
    {
        if(is_admin()) return;
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $is_html_request = strpos($accept, 'text/html') !== false;
        if ($is_html_request) {
            $current_path = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
            $current_page_key = $_GET['pageKey'] ?? '';
            $routes = LoftyIDXRouter::getRoutes();
            $paths = [];
            $page_keys = [];
            foreach ($routes as $route) {
                $paths[] = trim($route['url'], '/');
                $page_keys[] = $route['pageKey'];
            }
            if(in_array($current_path, $paths) || in_array($current_page_key, $page_keys)) {
                add_action('after_setup_theme', function() {
                    remove_theme_support('title-tag');
                    remove_action('wp_head', '_wp_render_title_tag', 1);
                }, 100);
            }
        }
    }

    public function init_hooks()
    {
        add_action('init', [$this, 'add_rewrite_rules']);
        add_filter('query_vars', [$this, 'register_query_vars']);
        add_filter('template_include', array($this, 'template_load'));
        // 优先级 0：必须早于 LoftyIDXPage::injectPvTrackingPixel（wp_head 优先级 2），
        // 否则首访的 PV 像素请求带不上 virtual user id，wp-plugin-server
        // addLeadAccessTracking 会 early return 不写 tracking（AM-584538）。
        add_action('wp_head', [$this, 'inject_vuid_bootstrap'], 0);
        add_action('wp_head', array($this, 'set_header'));
        // 优先级 0：SEO 插件可能在 template_include 之前取值并缓存（如 Rank Math 在 wp 优先级 25
        // 缓存 canonical），SEO filter 必须在此之前注册（AM-628094）。
        add_action('wp', [$this, 'register_listing_seo'], 0);

        // Check for pending flush on each page load
        add_action('wp_loaded', [$this, 'check_and_flush_rewrite_rules']);
        
        // Set flush flags instead of immediate flushing
        // This avoids timing issues where deactivation hooks run after init actions
        add_action('lofty_idx_flush_rewrite_rules', [$this, 'set_flush_flag']);
        add_action('lofty_idx_uninstall_rewrite_rules', [$this, 'set_flush_flag']);
        add_action('after_switch_theme', [$this, 'set_flush_flag']);
        
        add_action('admin_enqueue_scripts', [$this, 'add_custom_scripts'], 1);  // for admin
        add_action('wp_enqueue_scripts', [$this, 'add_custom_scripts'], 1); // for frontend
    }

    public function set_header()
    {
        echo '<meta name="viewport" content="width=device-width, initial-scale=1.0, minimum-scale=1.0, maximum-scale=1.0 " />';
    }

    /**
     * 身份 cookie bootstrap（CHIME-70047 / AM-611324）。
     *
     * 由浏览器生成并写入 lofty_idx_virtual_user_id，服务端只读不写
     * （见 LoftyIDXProxyServiceProvider::set_default_headers）。原实现在页面渲染期用 PHP
     * setcookie 下发，Set-Cookie 会随可缓存的 HTML 一起被 CDN 缓存并重放给所有访客，
     * 导致整站访客共享同一个 virtual user id。浏览器写 cookie 不受任何页面/CDN 缓存影响。
     *
     * 输出为 wp_head 优先级 0 的同步内联脚本，因此执行时机早于优先级 2 的 PV 像素
     * （LoftyIDXPage::injectPvTrackingPixel），像素请求能带上 cookie，
     * wp-plugin-server addLeadAccessTracking 不会因空 id 而 early return（AM-584538）。
     *
     * ID 形态对齐 homethy VirtualUserIdUtil：8 字符、字符集 0-9 a-z A-Z。
     * 生成方式为 8 位密码学随机，不含时间戳 —— 定长 8 字符下时间戳会把访客锁进
     * 「同一时刻的小格子」，反而显著提高撞号率（62^8 全空间 ≈ 2.18e14）。
     * 不照搬 base62(millis*10 + AtomicInteger)：该计数器的熵来自多次抽取共享同一计数器，
     * 而浏览器内每页只抽取一次，计数器恒为 1，10 个槽位会塌缩成 1 个 → 同毫秒首访必撞。
     *
     * 有效期 90 天滑动窗口，与 homethy CookieConstant::VIRTUAL_USER_ID_MAX_AGE 一致：
     * 每次页面加载都重写一次 cookie 续期（老访客只续期、不换号）。
     */
    public function inject_vuid_bootstrap()
    {
        if (is_admin()) {
            return;
        }

        // domain 必须与原服务端 lofty_set_cookie() 的第 5 参保持一致，否则会与存量 cookie
        // 形成 host-only + domain 两条同名 cookie，$_COOKIE 取哪条不确定 → 身份漂移。
        // 注：RFC 6265 不允许 Domain 属性为 IP 字面量（浏览器会整条丢弃 cookie），
        // 本地 / IP 访问场景下省略该属性，退化为 host-only。
        $host = parse_url(site_url(), PHP_URL_HOST);
        $domain_attr = '';
        if (!empty($host) && !filter_var($host, FILTER_VALIDATE_IP)) {
            $domain_attr = ';domain=' . $host;
        }

        $max_age = 90 * 24 * 3600; // 7776000，对齐 homethy VIRTUAL_USER_ID_MAX_AGE
        $secure  = is_ssl() ? ';secure' : '';

        $script = '(function(){try{'
            . 'var N="lofty_idx_virtual_user_id";'
            . 'var D="0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ";'
            . 'var m=document.cookie.match(/(?:^|;\s*)lofty_idx_virtual_user_id=([^;]*)/);'
            . 'var id=m?decodeURIComponent(m[1]):"";'
            . 'if(!id){'
            . 'var o="";'
            . 'if(window.crypto&&window.crypto.getRandomValues){'
            . 'var b=new Uint8Array(16);'
            . 'while(o.length<8){'
            . 'window.crypto.getRandomValues(b);'
            // 248 = 62*4：丢弃 248~255 消除模偏，否则 256%62=8 会让前 8 个字符概率高约 25%
            . 'for(var i=0;i<b.length&&o.length<8;i++){if(b[i]<248){o+=D.charAt(b[i]%62);}}'
            . '}'
            . '}else{'
            . 'for(var j=0;j<8;j++){o+=D.charAt(Math.floor(Math.random()*62));}'
            . '}'
            . 'id=o;'
            . '}'
            // 无条件重写：新访客写入、老访客续期（滑动窗口），值不变
            . 'document.cookie=N+"="+id+";path=/' . $domain_attr . ';max-age=' . $max_age
            . ';samesite=lax' . $secure . '";'
            . '}catch(e){}})();';

        echo '<script>' . $script . '</script>' . "\n";
    }

    public function template_load($template)
    {
        global $wp_query;
        if (!empty($wp_query->query_vars['lofty_page']) || !empty($wp_query->query_vars['name'])) {
            // when page url dynamically changed, lofty_page maybe null, name param maybe not normalized
            // http://127.0.0.1:8000/xxxx?pagekey=search&name=listing
            $page = $wp_query->query_vars['lofty_page'] ?? $wp_query->query_vars['name'];
            $routes = LoftyIDXRouter::getRoutes();
            
            // if pageKey in query string, replace path and redirect url
            $pageKey=isset($_GET['pageKey']) && is_string($_GET['pageKey']) ? sanitize_key($_GET['pageKey']) : '';

            $target_route = $this->match_target_route($routes, $page, $pageKey);
            if (is_array($target_route) && $pageKey && in_array($pageKey, LoftyIDXRouter::listingPageKeys)) {
                // check if url stale and should redirect
                $pattern=$target_route['pattern'];
                if (!preg_match("#$pattern#", $this->get_current_url_path())) {
                    $this->replace_url($target_route['url']);
                    return;
                }
            }
            if(is_array($target_route)){
                $template_file = LOFTY_IDX_PATH . 'templates/' .   $target_route["template"];
                if (file_exists($template_file)) {
                    $wp_query->is_404 = false;
                    status_header($this->resolve_status_code($target_route));
                    return $template_file;
                }
            }
        } 
        return $template;
    }

    /**
     * 按 pageKey 或 lofty_page / name 匹配路由定义，无副作用（不重定向）。
     *
     * @param array $routes LoftyIDXRouter::getRoutes()
     * @param string $page lofty_page 或 name query var
     * @param string $pageKey query string 里的 pageKey
     * @return array|null
     */
    private function match_target_route($routes, $page, $pageKey)
    {
        // lofty_page[]=x / name[]=x arrive as arrays; array_key_exists() and preg_match() below
        // would throw a TypeError and anonymous visitors could turn any page into a 500 (VRP-1748).
        if (!is_string($page)) {
            return null;
        }
        if ($pageKey && in_array($pageKey, LoftyIDXRouter::listingPageKeys)) {
            // when have page key, find target route rule
            $targets = array_filter($routes, function ($route, $key) use ($pageKey) {
                return isset($route['pageKey']) && ($route['pageKey'] === $pageKey);
            }, ARRAY_FILTER_USE_BOTH);
            // $target is like: [key=> $route]
            return count($targets) > 0 ? array_values($targets)[0] : null;
        }
        if (array_key_exists($page, $routes)) {
            return $routes[$page];
        }
        $targets = array_filter($routes, function ($route, $key) use ($page) {
            // dynamic page url
            $pattern = $route['pattern'];
            return !!preg_match("#$pattern#", $page);
        }, ARRAY_FILTER_USE_BOTH);
        return count($targets) > 0 ? array_values($targets)[0] : null;
    }

    /**
     * 命中路由后的 HTTP 状态码（AM-611808 item 3）。
     *
     * 详情页路由只要 URL 形状匹配 pattern 就会命中，房源是否真的存在要等后端
     * listing/detail 才知道，因此原先无条件 200：/listing-detail/<不存在的id>/<任意地址>
     * 也返回 200，搜索引擎会把这些页面当正常内容收录。
     *
     * 这里只改状态码，页面照常渲染（返回的 $template_file 不变），响应体与改动前一致。
     *
     * 详情结果经 LoftyIDXListingDetailPage::fetchDetail() 的请求级缓存，稍后模板里
     * 构造 Page 时复用同一份，不会多打一次后端。
     *
     * @param array $target_route 命中的路由定义，见 LoftyIDXRouter::getRoutes()
     * @return int 200 或 404
     */
    private function resolve_status_code($target_route)
    {
        $template = $target_route['template'] ?? '';
        $detail_templates = [
            'listing-detail.php' => false,
            'sold-listing-detail.php' => true,
        ];
        if (!array_key_exists($template, $detail_templates)) {
            return 200;
        }

        if (empty(get_query_var('lofty_listing_id'))) {
            return 404;
        }

        $data = LoftyIDXListingDetailPage::fetchDetail($detail_templates[$template]);
        // get_data 请求失败时返回 false。此时房源是否存在无从判断，
        // 保持 200 而不是把后端抖动放大成整站 404。
        if ($data === false) {
            return 200;
        }

        return empty($data['data']) ? 404 : 200;
    }

    public function get_current_url_path()
    {
         // current request url
         $url = home_url(add_query_arg());
         $parsed_url = wp_parse_url($url);
         return trim($parsed_url['path'], '/');
    }

    public function replace_url($new_pathname = '', $redirect = true)
    {
        // current request url
        $url = home_url(add_query_arg());

        // Parse the URL into components
        $parsed_url = wp_parse_url($url);

        // Parse the query string into an array
        parse_str($parsed_url['query'], $query_params);

        // don't remove pageKey parameter
        // unset($query_params['pageKey']);

        // Build new query string
        $new_query = http_build_query($query_params);

        // Replace old pathname with new pathname in the path
        $old_path = trim($parsed_url['path'], '/');
        
        // Handle both cases: with and without trailing slash
        $path = $parsed_url['path'];
        if ($path === "/$old_path") {
            // Exact match without trailing slash: /listing -> /map-search
            $new_path = "/$new_pathname";
        } elseif (strpos($path, "/$old_path/") !== false) {
            // Match with trailing slash: /listing/something -> /map-search/something
            $new_path = str_replace("/$old_path/", "/$new_pathname/", $path);
        } else {
            // No match, keep original path
            $new_path = $path;
        }
        // Reconstruct the URL
        $new_url = $parsed_url['scheme'] . '://' .
            $parsed_url['host'] .
            (isset($parsed_url['port']) ? ':' . $parsed_url['port'] : '') .
            $new_path .
            ($new_query ? '?' . $new_query : '');
        if($redirect){
            wp_safe_redirect($new_url);
            exit;
        }
        return $new_url;
    }

    public function add_custom_scripts()
    {
        $handle = 'lofty-idx-utils';
        wp_enqueue_script(
            $handle, 
            LOFTY_IDX_URL . 'public/js/lofty-idx-utils.js', 
            [], 
            '0.1.0', 
            'defer'
        );
    
        // Pass plugin root URL to JavaScript
        wp_localize_script(
            $handle, 
            'LoftyIdxUtils', 
            [
                'plugin_root_url' => LOFTY_IDX_URL,
                'ajax_url' => admin_url('admin-ajax.php'),
                'ajax_nonce'=> wp_create_nonce('lofty-idx-ajax-nonce'),
                // 插件版本号。前端拼成请求头 Lofty-Version（见 src/const/index.js），
                // 不在前端构建时写入，避免每次发版连带改掉一批 chunk 的文件名。
                'version' => LOFTY_IDX_VERSION,
                // 站点固定链接是否以 / 结尾。前端拿到的房源链接要按它规范化，
                // 否则每次点击都会被 WordPress 301 一次（见 house-format.js）。
                // plain 固定链接下 WordPress 不做尾斜杠规范化，下发 null，前端一并不处理
                'use_trailing_slashes' => (is_object($GLOBALS['wp_rewrite'] ?? null) && $GLOBALS['wp_rewrite']->using_permalinks())
                    ? (bool) $GLOBALS['wp_rewrite']->use_trailing_slashes
                    : null,
            ]
        );
    }

    public function add_rewrite_rules()
    {
        if(wp_doing_ajax()) {
            return;
        }
        $request_uri = $_SERVER['REQUEST_URI'];
        $static_extensions = ['.css', '.js', '.jpg', '.jpeg', '.png','.ico', '.map', '.json'];
        foreach ($static_extensions as $ext) {
            if (str_ends_with($request_uri, $ext)) {
                return;
            }
        }
        
        $routes = LoftyIDXRouter::getRoutes();
        foreach ($routes as $route) {
            add_rewrite_rule(
                $route['pattern'],
                $route['match'],
                'top'
            );
        }
        // Don't flush on every page load - only when really needed
    }

    public function register_query_vars($vars)
    {
        $allParams = LoftyIDXRouter::parseAllParams();
        foreach ($allParams as $v) {
            $vars[] = $v;
        }
        return $vars;
    }

    /**
     * 房源详情页（含 sold）在 wp 动作提前注册全部 SEO filter，见 LoftyIDXListingSeo。
     *
     * 详情经 fetchDetail() 请求级缓存，template_load 与模板里构造 Page 时复用，不多打后端。
     * 房源不存在或接口失败时不注册，保持 SEO 插件默认行为。
     */
    public function register_listing_seo()
    {
        global $wp_query;
        if (empty(get_query_var('lofty_listing_id'))) {
            return;
        }
        $page = $wp_query->query_vars['lofty_page'] ?? $wp_query->query_vars['name'] ?? '';
        $pageKey = isset($_GET['pageKey']) && is_string($_GET['pageKey']) ? sanitize_key($_GET['pageKey']) : '';
        $route = $this->match_target_route(LoftyIDXRouter::getRoutes(), $page, $pageKey);
        $detail_templates = [
            'listing-detail.php' => false,
            'sold-listing-detail.php' => true,
        ];
        $template = $route['template'] ?? '';
        if (!array_key_exists($template, $detail_templates)) {
            return;
        }

        $sold = $detail_templates[$template];
        $data = LoftyIDXListingDetailPage::fetchDetail($sold);
        if (empty($data['data'])) {
            return;
        }
        LoftyIDXListingSeo::register(LoftyIDXListingSeo::buildSeoData($data['data'], $sold));
    }

    /**
     * Set a flag to indicate that rewrite rules should be flushed on next page load
     * 
     * This delayed approach solves timing issues where plugin deactivation hooks
     * run after the init action (when add_rewrite_rule() calls happen).
     * Instead of immediate flush, we set a flag and flush on next page load.
     */
    public function set_flush_flag()
    {
        update_option('lofty_idx_needs_rewrite_flush', true);
    }

    /**
     * Check if rewrite rules need to be flushed and do it if needed
     * 
     * This runs on wp_loaded hook to ensure all rewrite rules are added
     * before we flush them. The flag is reset after successful flush.
     */
    public function check_and_flush_rewrite_rules()
    {
        if (get_option('lofty_idx_needs_rewrite_flush')) {
            flush_rewrite_rules();
            delete_option('lofty_idx_needs_rewrite_flush');
        }
    }
}
