<?php

namespace LoftyIDX\includes;

use LoftyIDX\includes\providers\LoftyIDXNoticeServiceProvider;
use LoftyIDX\includes\providers\LoftyIDXProxyServiceProvider;
use LoftyIDX\includes\providers\LoftyIDXSettingsServiceProvider;
use LoftyIDX\includes\providers\LoftyIDXTemplateServiceProvider;
use LoftyIDX\includes\providers\LoftyIDXShortcodesProvider;

defined('ABSPATH') || exit;

class LoftyIDX
{

  public $slug = 'lofty-idx';

  public $api_version = 'v1';

  public $option = [];

  private static $instance = null;

  public $client = null;

  public $config = [];

  public $services = [];

  protected function __construct()
  {
    $this->config = require_once(LOFTY_IDX_PATH . 'includes/config.php');
    $this->init_hooks();
  }

  public static function get_instance()
  {
    if (self::$instance == null) {
      self::$instance = new self();
    }
    return self::$instance;
  }

  public function register()
  {
    $providers = [
      'settings' => LoftyIDXSettingsServiceProvider::class, // Admin Dashboard Settings
      'proxy' => LoftyIDXProxyServiceProvider::class, // Rest Http forward
      'notice' => LoftyIDXNoticeServiceProvider::class, // Admin Dashboard Notice
      'template' => LoftyIDXTemplateServiceProvider::class, // Template Loader
      'shortcodes' => LoftyIDXShortcodesProvider::class,  // shortcodes provider
    ];

    /** @var Provider $provider */
    foreach ($providers as $key => $provider) {
      $service = (new $provider($this));
      $service->register();
      $this->services[$key] = $service;
    }

    include_once plugin_dir_path(__FILE__) . 'LoftyIDXWidgetQuickSearch.php';

    // add-theme-template
      add_filter('theme_page_templates', [$this, 'register_lofty_listing_template']);
      add_filter('template_include', [$this, 'load_lofty_listing_template']);
  }

  private function init_hooks()
  {
    register_activation_hook(LOFTY_IDX_FILE, array(LoftyIDXInstall::class, 'install'));
    register_deactivation_hook(LOFTY_IDX_FILE, array(LoftyIDXInstall::class, 'uninstall'));
  }
  public function register_lofty_listing_template($templates)
  {
        $templates['page-include-lofty-listing'] = 'Include Lofty Listing Page';
        return $templates;
  }
  public function load_lofty_listing_template($template)
  {
        if (is_page_template('page-include-lofty-listing')) {
            $plugin_template = plugin_dir_path(__FILE__) . '../templates/page/include-lofty-listing.php';
            if (file_exists($plugin_template)) {
                load_template($plugin_template);
                exit;
            }
        }
        return $template;
  }

}
