<?php

namespace LoftyIDX\includes;

defined('ABSPATH') || exit;

class LoftyIDXHelpers
{
    /**
     * Lead login cookie (VRP-1377). Its value is "leadId.expires.signature", signed with the
     * site's API key, so a visitor cannot put another lead's id in it. Only lead ids returned by
     * the backend's login responses are signed (LoftyIDXProxyServiceProvider::handle_response).
     * Cookies from older plugin versions held the bare lead id; they no longer count as logged in.
     */
    const LEAD_COOKIE = 'lofty_idx_lead_id';
    const LEAD_COOKIE_TTL = 30 * 24 * 3600;

    private static $current_lead_id = null;

    /**
     * Signed cookie value for a lead id, or null when the plugin has no API key.
     */
    public static function lead_cookie_value($lead_id)
    {
        $lead_id = (string) $lead_id;
        $api_key = self::api_key();
        if (!preg_match('/^\d{1,19}$/', $lead_id) || $api_key === '') {
            return null;
        }
        $expires = (string) (time() + self::LEAD_COOKIE_TTL);
        return $lead_id . '.' . $expires . '.' . self::lead_cookie_signature($lead_id, $expires, $api_key);
    }

    /**
     * Lead id of the signed login cookie, or '' when there is none or it is invalid / expired.
     */
    public static function current_lead_id()
    {
        if (self::$current_lead_id !== null) {
            return self::$current_lead_id;
        }
        self::$current_lead_id = '';
        if (!isset($_COOKIE[self::LEAD_COOKIE]) || !is_string($_COOKIE[self::LEAD_COOKIE])) {
            return self::$current_lead_id;
        }
        $parts = explode('.', sanitize_text_field(wp_unslash($_COOKIE[self::LEAD_COOKIE])));
        $api_key = self::api_key();
        if (count($parts) !== 3 || $api_key === ''
            || !preg_match('/^\d{1,19}$/', $parts[0]) || !preg_match('/^\d{1,12}$/', $parts[1])
            || (int) $parts[1] < time()) {
            return self::$current_lead_id;
        }
        if (hash_equals(self::lead_cookie_signature($parts[0], $parts[1], $api_key), $parts[2])) {
            self::$current_lead_id = $parts[0];
        }
        return self::$current_lead_id;
    }

    public static function is_lead_logged_in()
    {
        return self::current_lead_id() !== '';
    }

    /**
     * Forgets the lead read in this request, after the cookie was set or cleared.
     */
    public static function reset_current_lead_id()
    {
        self::$current_lead_id = null;
    }

    private static function lead_cookie_signature($lead_id, $expires, $api_key)
    {
        return hash_hmac('sha256', 'lead-cookie|' . $lead_id . '|' . $expires, $api_key);
    }

    private static function api_key()
    {
        $settings = get_option('lofty_idx_settings');
        return is_array($settings) && !empty($settings['lofty_idx_api_key'])
            ? (string) $settings['lofty_idx_api_key']
            : '';
    }

    public static function get_page_id($page)
    {
        $page = apply_filters('lofty_idx_get_' . $page . '_page_id', get_option('lofty_idx_' . $page . '_page_id'));

        return $page ? absint($page) : -1;
    }

    public static function get_current_url()
    {
        // 构建当前页面的完整URL
        $REQUEST_URI = isset($_SERVER['REQUEST_URI']) ? sanitize_url(wp_unslash($_SERVER['REQUEST_URI'])) : "";
        if (strlen(LOFTY_API_REFERRER) > 0) {
            return LOFTY_API_REFERRER . $REQUEST_URI;
        }
        // 检查 HTTP_REFERER 是否来自同一域名
        $HTTP_REFERER = isset($_SERVER['HTTP_REFERER']) ? sanitize_url(wp_unslash($_SERVER['HTTP_REFERER'])) : "";
        if (strlen($HTTP_REFERER) > 0) {
            $referer_host = wp_parse_url($HTTP_REFERER, PHP_URL_HOST);
            $current_host = wp_parse_url(home_url(), PHP_URL_HOST);

            // 只有当 referer 来自同一域名时才使用，避免第三方域名跳转的问题
            if ($referer_host === $current_host) {
                return $HTTP_REFERER;
            }
        }
        return home_url($REQUEST_URI);
    }

    public static function parse_request_params_type($value)
    {
        if ($value === 'true') {
            return true;
        } elseif ($value === 'false') {
            return false;
        } elseif (is_numeric($value)) {
            //  Convert to integer or floating point number
            if (strpos($value, '.') !== false) {
                return (float) $value;  //  If you include a decimal point ， Convert to floating point
            } else {
                return (int) $value;    //  Otherwise convert to integer
            }
        }
        return $value;
    }

    public static function get_request_param($param_name = null, $allowed_params = null)
    {
        // if (empty($allowed_params)) {
        //     return null;
        // }

        //  Initialization parameter array
        $params = [];

        $request_method =  strtolower(sanitize_key(isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET'));

        // Process only allowed parameters based on request method
        switch ($request_method) {
            case 'get':
                if (is_array($allowed_params)) {
                    foreach ($allowed_params as $allowed_param) {
                        if (isset($_GET[$allowed_param])) {
                            $params[$allowed_param] = self::parse_request_params_type(sanitize_text_field($_GET[$allowed_param]));
                        }
                    }
                } else {
                    // compat with legacy code
                    // deal with  GET  Request parameters
                    foreach ($_GET as $key => $value) {
                        $params[$key] = self::parse_request_params_type(sanitize_text_field($value));
                    }
                }

                break;

            case 'post':
                if (is_array($allowed_params)) {
                    foreach ($allowed_params as $allowed_param) {
                        if (isset($_POST[$allowed_param])) {
                            $params[$allowed_param] = self::parse_request_params_type(sanitize_text_field($_POST[$allowed_param]));
                        }
                    }
                } else {
                    // deal with  POST  Request parameters
                    foreach ($_POST as $key => $value) {
                        $params[$key] = self::parse_request_params_type(sanitize_text_field($value));
                    }
                }

                // Handle JSON requests (PUT, PATCH, etc.)
                $input = file_get_contents('php://input');
                $json_params = json_decode($input, false);

                if ($json_params !== null) {
                    if (is_array($allowed_params)) {
                        foreach ($allowed_params as $allowed_param) {
                            if (isset($json_params[$allowed_param])) {
                                $params[$allowed_param] = $json_params[$allowed_param];
                            }
                        }
                    } else {
                        foreach ($json_params as $key => $value) {
                            $params[$key] = $value;
                        }
                    }
                }

                // attach GET params from url, otherwise will missing some params
                $extra_keys=['action', 'path'];
                foreach ($extra_keys as $key) {
                    if (isset($_GET[$key])) {
                        $params[$key] = self::parse_request_params_type(sanitize_text_field($_GET[$key]));
                    }
                }

                break;

            default:
                // Handle JSON requests (PUT, PATCH, etc.)
                $input = file_get_contents('php://input');
                $json_params = json_decode($input, true);

                if ($json_params !== null) {
                    if (is_array($allowed_params)) {
                        foreach ($allowed_params as $allowed_param) {
                            if (isset($json_params[$allowed_param])) {
                                $params[$allowed_param] = $json_params[$allowed_param];
                            }
                        }
                    } else {
                        foreach ($json_params as $key => $value) {
                            $params[$key] = $value;
                        }
                    }
                }
                break;
        }

        global $wp_query;
        $query_vars = $wp_query->query_vars ?? [];

        if (is_array($allowed_params)) {
            foreach ($allowed_params as $allowed_param) {
                if (isset($query_vars[$allowed_param]) && strpos($allowed_param, 'lofty') === 0) {
                    $params[$allowed_param] = self::parse_request_params_type($query_vars[$allowed_param]);
                }
            }
        } else {
            foreach ($query_vars as $key => $value) {
                if (strpos($key, 'lofty') === 0) {
                    $params[$key] = self::parse_request_params_type($value);
                }
            }
        }

        //  If no parameter name is specified ， Returns all parameters
        if ($param_name === null) {
            return $params;
        }
        return isset($params[$param_name]) ? $params[$param_name] : null;
    }


    public static function loftyVites($u, $dir = '')
    {
        if (LOFTY_IS_DEV) {
            return 'http://127.0.0.1:5173/' . $u;
        }
        preg_match('/\/([^\/]+)\/index\.js$/', $u, $matches);
        $module =  "assets/$matches[1].js";
        return LOFTY_IDX_URL . $module . "?t="  . LOFTY_BUILD_ID;
    }

    public static function is_mobile()
    {
        //  Define some common mobile terminals User-Agent string
        $mobile_user_agents = array(
            'Mobile',
            'Android',
            'iPhone',
            'iPad',
            'Windows Phone',
            'BlackBerry',
            'Opera Mini',
            'SymbianOS',
            'webOS',
            'DoCoMo',
            'iPhone Simulator',
            'BlackBerry Simulator',
            'Android Emulator',
            'Mobile Safari',
            'Opera Mobi',
            'IEMobile',
            'WPDesktop'
        );
        $HTTP_USER_AGENT = isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : "";
        $user_agent = strtolower($HTTP_USER_AGENT);
        foreach ($mobile_user_agents as $mobile_user_agent) {
            if (strpos($user_agent, strtolower($mobile_user_agent)) !== false) {
                return true;
            }
        }
        return false;
    }

    public static function numeral($number, $keep_decimal = 2)
    {
        $formattedNumber = number_format($number, $keep_decimal, '.', ',');
        $formattedNumber = '$' . $formattedNumber;
        return $formattedNumber;
    }

    public static function get_value_by_path($obj, $path, $def = null)
    {
        // Ensure $path is a string or handle other data types gracefully
        $path = is_string($path) ? $path : '';
        $paths = explode('.', $path);
        $current = $obj;

        foreach ($paths as $i => $key) {
            if (is_array($current) && array_key_exists($key, $current)) {
                $current = $current[$key];
            } elseif (is_object($current) && property_exists($current, $key)) {
                $current = $current->$key;
            } else {
                return $def;
            }
        }

        // If the loop completes, $current should be the result
        return isset($current) ? $current : $def;
    }

    public static function generate_random_hex($length = 32)
    {
        // 每两个字符对应一个字节，因此需要的字节数为 $length / 2
        $bytes = random_bytes($length / 2);
        return bin2hex($bytes);
    }

    /**
     * 把房源链接的 path 规范成站点固定链接设置要求的形式（尾斜杠加或不加）。
     *
     * WordPress 的 redirect_canonical() 会按 permalink 结构是否以 / 结尾
     * （WP_Rewrite::$use_trailing_slashes）把不规范的请求 301 到规范形式，
     * 而后端下发的 listing 链接一律不带尾斜杠 —— 于是尾斜杠站点上每一次房源点击
     * 都先吃一个 301（Blok 实测约 227,000 次/天），搜索引擎看到的站内链接也全是重定向。
     *
     * 这里用 user_trailingslashit() 而不是硬拼 '/'：它读站点设置，
     * 尾斜杠站补、非尾斜杠站去，两种配置都落在规范形式上。
     *
     * @param string|null $url 绝对或相对 URL
     * @return string|null 原样返回非字符串 / 空值
     */
    public static function normalize_permalink($url)
    {
        if (!is_string($url) || $url === '') {
            return $url;
        }

        // The link comes from the backend and is printed as an href. A scheme other than
        // http(s) (javascript:, data: ...) is dropped; relative links have no scheme and pass.
        // Control characters and spaces are ignored the way browsers ignore them. See VRP-1750.
        $compact = preg_replace('/[\x00-\x20\x7f]+/', '', $url);
        if (preg_match('#^[a-z][a-z0-9+.\-]*:#i', $compact) === 1
            && preg_match('#^https?:#i', $compact) !== 1) {
            return '';
        }

        // plain 固定链接（permalink_structure 为空）下 WordPress 不做尾斜杠规范化，
        // 插件路由本身也不工作，这里跟着不动。
        global $wp_rewrite;
        if (!is_object($wp_rewrite) || !$wp_rewrite->using_permalinks()) {
            return $url;
        }

        $parts = wp_parse_url($url);
        if ($parts === false || empty($parts['path'])) {
            return $url;
        }

        // 指向具体文件的地址（最后一段是 .jpg / .css 这类扩展名）不参与尾斜杠规范化。
        // 只认字母扩展名：房源地址 slug 里出现的 "1.5-acre"、"st.-louis" 不能被误判成文件。
        if (preg_match('/\.[a-zA-Z]{2,4}$/', $parts['path'])) {
            return $url;
        }

        $path = user_trailingslashit($parts['path']);
        if ($path === $parts['path']) {
            return $url;
        }

        $prefix = '';
        if (!empty($parts['scheme']) && !empty($parts['host'])) {
            $prefix = $parts['scheme'] . '://' . $parts['host'];
            if (!empty($parts['port'])) {
                $prefix .= ':' . $parts['port'];
            }
        } elseif (!empty($parts['host'])) {
            // 协议相对地址 //host/path
            $prefix = '//' . $parts['host'];
        }

        $suffix = '';
        if (isset($parts['query']) && $parts['query'] !== '') {
            $suffix .= '?' . $parts['query'];
        }
        if (isset($parts['fragment']) && $parts['fragment'] !== '') {
            $suffix .= '#' . $parts['fragment'];
        }

        return $prefix . $path . $suffix;
    }

    public static function respond($code, $message, $data = null)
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
}
