<?php

namespace LoftyIDX\includes\providers;

use LoftyIDX\includes\LoftyIDXHelpers;
use LoftyIDX\apis\LoftyIDXListingApi;
use LoftyIDX\includes\common\LoftyIDXCustomizationHelper;

defined('ABSPATH') || exit;

class LoftyIDXProxyServiceProvider implements LoftyIDXBaseProvider
{
    protected $container = null;

    protected $request = null;

    protected $count = 1;

    protected $api_url = LOFTY_API_PROXY;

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
    }

    public function api_request_proxy()
    {
        LoftyIDXListingApi::index();
    }

    public function handle_customization_data()
    {
        try{
            $params = LoftyIDXHelpers::get_request_param();
            $path = ltrim($params['path'], '/');
            $method = strtolower(sanitize_key(isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET'));
    
            if (empty($path)) {
                return $this->fail('Missing path parameter');
            }
            if ($method === 'get' && $path === 'get-custom-data') {
                return $this->success(LoftyIDXCustomizationHelper::getCustomData());
            }
            if ($method === 'post' && $path === 'set-custom-data') {
                $config=$params['config'];  // stdClass
                $custom_css=$config->custom_css;
                $custom_js=$config->custom_js;
                $custom_html=$config->custom_html;

                // todo: validate and cleanup custom data
                LoftyIDXCustomizationHelper::setCustomData([
                    'css' => $custom_css,
                    'js'=> $custom_js,
                    'html'=> $custom_html
                ]);

                return $this->success(true);
            }
        } catch(\Exception $e){
            return $this->fail($e->getMessage());
        }
        wp_die();
    }

    public function handle_request()
    {
        try {
            $params = LoftyIDXHelpers::get_request_param();
            $default_headers = $this->set_default_headers();
            $path = $params['path'];
            $request_method = strtolower(sanitize_key(isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET'));

            if (empty($path)) {
                return $this->fail('Missing path parameter');
            }

            if (strtolower(trim($path, '/')) === 'checklogin') {
                // read lofty_idx_lead_id from cookie
                $lead_id = "";
                if (isset($params['lead_id'])) {
                    $lead_id = $params['lead_id'];
                } elseif (isset($_COOKIE['lofty_idx_lead_id'])) {
                    $lead_id = sanitize_text_field(wp_unslash($_COOKIE['lofty_idx_lead_id']));
                }
                if (empty($lead_id)) {
                    return $this->success(['is_logged_in' => false]);
                }
                return $this->success([
                  'lead_id' => $lead_id,
                  'is_logged_in' => true,
                ]);
            }

            if($request_method === 'get' && trim($path, '/') === 'update-routes'){
                do_action('lofty_idx_uninstall_rewrite_rules');
                do_action('lofty_idx_flush_rewrite_rules');
                return $this->success(true);
            }

            if ($request_method === 'get' && trim($path, '/') === 'get-current-version') {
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
            if($request_method === 'get' && trim($path, '/') === 'logout'){
                setcookie('lofty_idx_lead_id', '', time() - 3600, COOKIEPATH, COOKIE_DOMAIN);
                // wp_logout();
                return $this->success(true);
            }

            if ($request_method === 'get' && trim($path, '/') === 'get-current-version') {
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

            if(str_ends_with($this->api_url, 'wp-plugin/') && str_starts_with($path, '/wp-plugin')){
                $path = ltrim(str_replace('/wp-plugin', '', $path), '/');
            }
            $path=ltrim($path, '/');
            $url = $this->api_url . $path;
            // $args = LoftyIDXHelpers::get_request_param();
            $args = array_replace_recursive([], $params);
            unset($args['path']);
            unset($args['action']);

            if ($request_method === 'get') {
                $url = add_query_arg($args, $url);
                $response = wp_remote_get($url, [
                    'headers' => $default_headers,
                    'timeout' => 30,
                ]);
                return $this->handle_response($response);
            } elseif ($request_method === 'post') {
                $response = wp_remote_post($url, [
                    'headers' => $default_headers, 
                    'body' => wp_json_encode($args),
                    'timeout' => 30,

                ]);
                return $this->handle_response($response);
            }
            return $this->fail('Unsupported request method');
        } catch (\Exception $e) {
            return $this->fail($e->getMessage());
        }
        wp_die();
    }

    public function get_data($path, $args = [])
    {
        if(str_ends_with($this->api_url, 'wp-plugin/') && str_starts_with($path, '/wp-plugin')){
            $path = ltrim(str_replace('/wp-plugin', '', $path), '/');
        }
        $path=ltrim($path, '/');

        $url = $this->api_url . $path;

        $settings = get_option('lofty_idx_settings');
        if ($path !== 'admin/common/page/router' ||
            (!empty($settings) && isset($settings['lofty_idx_api_key']))) {
            $default_headers = $this->set_default_headers();
        }
        unset($args['path']);
        $url = add_query_arg($args, $url);
        $response = wp_remote_get($url, ['headers' => $default_headers, 'timeout'=> 30]);

        // var_dump(wp_json_encode($response));die;
        if (is_wp_error($response) || $response['response']['code'] != 200) {
            return false;
        }
        $body = wp_remote_retrieve_body($response);
        return json_decode($body, true);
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
          'wpKey' => $this->make_signature($secret),
          'referrerUrl' => $this->make_signature(LoftyIDXHelpers::get_current_url()),
        ];

        if (
            isset($params['complianceCheck']) &&
            $params['complianceCheck'] === true &&
            isset($params['mlsOrgId']) && (
            $params['lofty_page'] == 'listing' ||
            $params['lofty_page'] == 'sold-listing'
            )
        ) {
            $default_headers['Including-Inactive-Mls'] = 'true';
        }
        if (!isset($default_headers['Including-Inactive-Mls'])) {
            $headers = getallheaders();
            if (isset($headers['Including-Inactive-Mls'])) {
                $default_headers['Including-Inactive-Mls'] = $headers['Including-Inactive-Mls'];
            }
        }

        $lead_id = "";
        if (isset($params['wpLead'])) {
            $lead_id = $params['wpLead'];
        } elseif (isset($_COOKIE['lofty_idx_lead_id'])) {
            $lead_id = sanitize_text_field(wp_unslash($_COOKIE['lofty_idx_lead_id']));
        }
        if (!empty($lead_id)) {
            $default_headers['wpLead'] = $this->make_signature($lead_id);
        }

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
        $response = (array)$response;
        $code = $response['response']['code'];
        $message = $response['response']['message'];

        if (is_wp_error($response) || $code != 200) {
            return $this->fail($message);
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, false); //  Decoding the Response body For array

        if (isset($data->data) && isset($data->data->user) && !empty($data->data->user->id)) {
            $expiration_time = strtotime('+30 days');
            setcookie('lofty_idx_lead_id', $data->data->user->id, $expiration_time, '/');
        }

        return wp_send_json($data, 200);
    }

    /**
     * Generates a signature using the OpenSSL extension.
     *
     * @throws \Exception If the OpenSSL extension is not loaded or if the 'key' or 'salt' is not set in the configuration.
     * @throws \Exception If encryption fails.
     * @return string The encrypted signature in hexadecimal format.
     */
    public function make_signature($data)
    {
        if (!extension_loaded('openssl')) {
            throw new \Exception('openssl extension is not loaded.');
        }

        $config = $this->container->config;
        if (!isset($config['key']) || !isset($config['salt'])) {
            throw new \Exception('Key or salt is not set in the configuration.');
        }

        $salt = LoftyIDXHelpers::generate_random_hex();

        $encrypted = openssl_encrypt($data, 'AES-128-CBC', hex2bin($config['key']), OPENSSL_RAW_DATA, hex2bin($salt));

        if (false === $encrypted) {
            $error = openssl_error_string() ?: 'Unknown error';
            throw new \Exception('Encryption failed: ' . esc_html($error));
        }

        return  LoftyIDXHelpers::generate_random_hex(2) . $salt . bin2hex($encrypted);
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
}
