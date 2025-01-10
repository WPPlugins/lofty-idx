<?php

namespace LoftyIDX\includes\providers;

use LoftyIDX\includes\LoftyIDXHelpers;
use LoftyIDX\includes\LoftyIDXRouter;
use Twig\Loader\FilesystemLoader;
use Twig\Environment;
use LoftyIDX\includes\extensions\LoftyIDXTwigStyleExtension;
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

        $loader = new FilesystemLoader(LOFTY_IDX_PATH . 'templates');
        $this->viewer = new Environment($loader, [
            'cache' => LOFTY_IDX_PATH . 'cache',
            'auto_reload' => $is_dev_mode,
            'debug' => $is_dev_mode
        ]);

        $this->viewer->addExtension(new LoftyIDXTwigFunctionExtension());
        $this->viewer->addExtension(new LoftyIDXTwigStyleExtension($this->viewer));
        $this->viewer->addExtension(new LoftyIDXTwigScriptExtension($this->viewer));

        return $this->viewer;
    }

    public function register()
    {
        $this->init_hooks();
        $this->setup_template_engine();
    }

    public function init_hooks()
    {
        add_action('init', [$this, 'add_rewrite_rules']);
        add_filter('query_vars', [$this, 'register_query_vars']);
        add_filter('template_include', array($this, 'template_load'));
        add_action('wp_head', array($this, 'set_header'));
        add_action('lofty_idx_flush_rewrite_rules', [$this, 'mlp_activate_plugin']);
        add_action('lofty_idx_uninstall_rewrite_rules', [$this, 'mlp_deactivate_plugin']);
        add_action('admin_enqueue_scripts', [$this, 'add_custom_scripts'], 1);  // for admin
        add_action('wp_enqueue_scripts', [$this, 'add_custom_scripts'], 1); // for frontend
    }

    public function set_header()
    {
        echo '<meta name="viewport" content="width=device-width, initial-scale=1.0, minimum-scale=1.0, maximum-scale=1.0 " />';
    }

    public function template_load($template)
    {
        global $wp_query;

        if (isset($wp_query->query_vars['lofty_page'])) {
            $page = $wp_query->query_vars['lofty_page'];
            $routes = LoftyIDXRouter::getRoutes();
            if (array_key_exists($page, $routes)) {
                $template_file = LOFTY_IDX_PATH . 'templates/' .   $routes[$page]["template"];
                if (file_exists($template_file)) {
                    return $template_file;
                }
            }
        }

        return $template;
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
                'ajax_nonce'=> wp_create_nonce('lofty-idx-ajax-nonce')
            ]
        );
    }

    public static function register_scripts()
    {
        $scripts = [
          'lofty-idx' => [
            'src' => 'data',
            'deps' => ['ajaxUrl' => admin_url('admin-ajax.php')],
            'version' => '1.0.0',
            'strategy' => 'defer'
          ]
        ];

        foreach ($scripts as $key => $script) {
            wp_register_script($key, $script['src'], $script['deps'], $script['version'], ['strategy' => 'defer']);
        }
    }

    public static function register_styles()
    {
        $styles = [
          // 'bootstrap' => [
          // 'src' => 'https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css',
          // 'deps' => [],
          // 'version' => '5.1.3',
          // 'media' => 'all'
          // ]
        ];

        foreach ($styles as $key => $style) {
            wp_register_style($key, $style['src'], $style['deps'], $style['version'], $style['media']);
        }
    }

    public static function load_scripts()
    {
        global $post;

        self::register_scripts();
        self::register_styles();

        $pages = ['listing', 'listing_detail', 'sold_listing', 'sold_detail'];
        foreach ($pages as $key) {
            if (LoftyIDXHelpers::get_page_id($key) === $post->ID) {
                wp_enqueue_script('bootstrap');
                wp_enqueue_style('bootstrap');
                return;
            }
        }
    }

    public function add_rewrite_rules()
    {
        $routes = LoftyIDXRouter::getRoutes();
        foreach ($routes as $route) {
            add_rewrite_rule(
                $route['pattern'],
                $route['match'],
                'top'
            );
        }
    }

    public function register_query_vars($vars)
    {
        $allParams = LoftyIDXRouter::parseAllParams();
        foreach ($allParams as $v) {
            $vars[] = $v;
        }
        return $vars;
    }

    public function mlp_activate_plugin()
    {
        $this->add_rewrite_rules();
        flush_rewrite_rules();
    }

    public function mlp_deactivate_plugin()
    {
        flush_rewrite_rules();
    }
}
