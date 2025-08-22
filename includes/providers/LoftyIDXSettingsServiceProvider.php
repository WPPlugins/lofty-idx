<?php

namespace LoftyIDX\includes\providers;

use LoftyIDX\includes\LoftyIDXHelpers;
use LoftyIDX\includes\LoftyIDXFacades;
use LoftyIDX\includes\pages\LoftyIDXPage;
use LoftyIDX\includes\common\LoftyIDXApiCache;
defined('ABSPATH') || exit;

class LoftyIDXSettingsServiceProvider implements LoftyIDXBaseProvider
{

  protected $slug = 'lofty-idx';

  protected $options;

  protected $container = null;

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
    add_action('admin_menu', [$this, 'register_pages']);
    add_action('admin_init', [$this, 'register_settings']);
    $this->loadAdminCss();
    // display post state and disabled post or page delete button
    add_filter('display_post_states', array($this, 'add_display_post_states'), 10, 2);
    add_filter('page_row_actions', array($this, 'disable_post_deletion'), 10, 2);
    add_filter('post_row_actions', array($this, 'disable_post_deletion'), 10, 2);

    // register nav menus
    add_action( 'after_setup_theme', [$this, 'register_menus_locations'], 100 );
  }

  public function add_display_post_states($post_states, $post)
  {
    if (LoftyIDXHelpers::get_page_id('listing') === $post->ID) {
      $post_states['lofty_idx_listing'] = 'Listing Page';
    }

    if (LoftyIDXHelpers::get_page_id('listing_detail') === $post->ID) {
      $post_states['lofty_idx_listing_detail'] = 'Listing Detail Page';
    }

    if (LoftyIDXHelpers::get_page_id('sold_listing') === $post->ID) {
      $post_states['lofty_idx_sold_listing'] = 'Sold Listing Page';
    }

    if (LoftyIDXHelpers::get_page_id('sold_detail') === $post->ID) {
      $post_states['lofty_idx_sold_detail'] = 'Sold Detail Page';
    }

    return $post_states;
  }

  public function register_pages()
  {
    $this->add_settings_page();
    $this->register_custom_admin_menu();
  }

  public function add_settings_page()
  {
    add_options_page(
      'Lofty IDX Settings', // page_title
      'Lofty IDX Settings', // menu_title
      'manage_options', // capability
      'lofty-idx-settings', // menu_slug
      array($this, 'settings_page_render') // function
    );
  }

  public function register_settings()
  {
    register_setting('lofty_idx_settings_group', 'lofty_idx_settings', [$this, 'settings_validate']);

    add_settings_section(
      'lofty_idx_settings_section', // id
      'Settings', // title
      array($this, 'settings_section_info'), // callback
      'lofty-idx-settings-admin' // page
    );

    add_settings_field(
      'lofty_idx_api_key', // id
      'Lofty API Key', // title
      array($this, 'lofty_idx_api_key_callback'), // callback
      'lofty-idx-settings-admin', // page
      'lofty_idx_settings_section' // section
    );

    add_settings_field(
      'lofty_idx_auto_set_primary_menu', // id
      'Auto Set as Primary Menu', // title
      array($this, 'lofty_idx_auto_set_primary_menu_callback'), // callback
      'lofty-idx-settings-admin', // page
      'lofty_idx_settings_section' // section
    );

    add_settings_field(
      'lofty_idx_template_cache_path', // id
      'Template Cache Path', // title
      array($this, 'lofty_idx_template_cache_path_callback'), // callback
      'lofty-idx-settings-admin', // page
      'lofty_idx_settings_section' // section
    );
  }

  public function register_menus_locations()
  {
    // force add menu support, sometimes current theme not support customize menus or widgets
    if(!current_theme_supports('menus')){
      add_theme_support('menus');
    }

    if(!current_theme_supports('widgets')){
      add_theme_support('widgets');
    }

    // register nav menus
    $current_locations = array_keys( get_registered_nav_menus() );

    $lofty_locations = apply_filters(
      'lofty_menus_locations',
      array(
        'primary-menu' => __( 'Primary menu', 'lofty-menu' ),
        'footer-menu' => __('Footer Menu', 'lofty-menu'),
      )
    );
  
    foreach ( $lofty_locations as $location => $title ) {
      if ( in_array( $location, $current_locations ) ) {
        unset( $lofty_locations[ $location ] );
      }
    }
  
    register_nav_menus( $lofty_locations );
  }


  public function settings_validate($input)
  {
    $values = [];
    if (isset($input['lofty_idx_api_key'])) {
      $values['lofty_idx_api_key'] = sanitize_text_field(trim($input['lofty_idx_api_key']));
      LoftyIDXApiCache::clearAllCache();
    }
    
    // Handle auto set primary menu setting
    $values['lofty_idx_auto_set_primary_menu'] = isset($input['lofty_idx_auto_set_primary_menu']) ? '1' : '0';
    
    // Handle template cache path setting
    if (isset($input['lofty_idx_template_cache_path'])) {
      $cache_path = sanitize_text_field(trim($input['lofty_idx_template_cache_path']));
      
      if (!empty($cache_path)) {
        // Validate the cache path
        if ($this->validateCachePath($cache_path)) {
          $values['lofty_idx_template_cache_path'] = $cache_path;
          
          // Clear existing template cache if path changed
          $current_settings = get_option('lofty_idx_settings', []);
          $current_path = $current_settings['lofty_idx_template_cache_path'] ?? '';
          if ($current_path !== $cache_path) {
            $this->clearTemplateCache();
          }
          
          add_settings_error(
            'lofty_idx_settings',
            'cache_path_success',
            'Template cache path validated successfully: ' . $cache_path,
            'updated'
          );
        } else {
          add_settings_error(
            'lofty_idx_settings',
            'cache_path_error',
            'The specified cache path is not writable or cannot be created: ' . $cache_path . '. Using default cache directory instead.',
            'error'
          );
          // Don't save the invalid path, keep the previous value or empty
          $current_settings = get_option('lofty_idx_settings', []);
          $values['lofty_idx_template_cache_path'] = $current_settings['lofty_idx_template_cache_path'] ?? '';
        }
      } else {
        // Empty path means use default
        $values['lofty_idx_template_cache_path'] = '';
      }
    }
    
    return $values;
  }

    function lofty_idx_api_key_callback() {
        $options = get_option('lofty_idx_settings', []);
        $api_key = isset($options['lofty_idx_api_key']) ? esc_textarea($options['lofty_idx_api_key']) : '';
        printf(
            '<textarea id="lofty_idx_api_key" name="lofty_idx_settings[lofty_idx_api_key]" rows="5" cols="50">%s</textarea>',
            $api_key
        );
    }

    function lofty_idx_auto_set_primary_menu_callback() {
        $options = get_option('lofty_idx_settings', []);
        $auto_set = isset($options['lofty_idx_auto_set_primary_menu']) ? esc_attr($options['lofty_idx_auto_set_primary_menu']) : '1'; // Default to enabled for backward compatibility
        printf(
            '<input type="checkbox" id="lofty_idx_auto_set_primary_menu" name="lofty_idx_settings[lofty_idx_auto_set_primary_menu]" value="1" %s />
            <label for="lofty_idx_auto_set_primary_menu">Automatically set Lofty IDX menu as the primary menu (unchecking this will preserve your existing primary menu)</label>',
            checked($auto_set, '1', false)
        );
    }

    function lofty_idx_template_cache_path_callback() {
        $options = get_option('lofty_idx_settings', []);
        $cache_path = isset($options['lofty_idx_template_cache_path']) ? esc_attr($options['lofty_idx_template_cache_path']) : '';
        $default_path = LOFTY_IDX_PATH . 'cache';
        $wp_content_path = WP_CONTENT_DIR . '/cache/lofty-idx';
        
        printf(
            '<input type="text" id="lofty_idx_template_cache_path" name="lofty_idx_settings[lofty_idx_template_cache_path]" value="%s" class="regular-text" placeholder="%s" />
            <p class="description">
                Custom path for template cache files. Leave empty to use default plugin cache directory.<br/>
                <strong>Suggested paths:</strong><br/>
                • Default: <code>%s</code><br/>
                • Recommended: <code>%s</code><br/>
                • Custom: <code>/path/to/your/cache/directory</code><br/>
                <em>Note: The directory must be writable by the web server.</em>
            </p>',
            $cache_path,
            $default_path,
            $default_path,
            $wp_content_path
        );
    }

  public function settings_section_info()
  {
    echo '<p>Configure Lofty IDX plugin settings below.</p>';
    echo '<div class="notice notice-info inline">';
    echo '<p><strong>Template Cache Path:</strong> For shared hosting or multi-server environments, you can specify a custom cache directory outside the plugin folder. This is useful when the plugin directory has restricted write access or when you need to share cache between multiple servers.</p>';
    echo '</div>';
  }

  public function settings_page_render()
    {
        $this->options = get_option('lofty_idx_settings');
        ?>
        <div class="wrap">
            <h1>Lofty IDX Settings</h1>
            <p style="font-size: 16px">
                One domain corresponds to a unique API key. If your WordPress domain changes or you want to use the plugin on another WordPress site, you should update your domain in the CMS to generate a new API key.
            </p>
            <form id="lofty-settings-form" method="post" action="options.php">
                <?php
                settings_fields('lofty_idx_settings_group');
                do_settings_sections('lofty-idx-settings-admin');
                submit_button('Save Changes', 'primary', 'button', true, array('id'=>'lofty-save-button'));
                ?>
            </form>
        </div>

        <script>
            document.addEventListener("DOMContentLoaded", function () {
                const form = document.getElementById("lofty-settings-form");
                form.addEventListener("submit", function (event) {
                    event.preventDefault();
                    if(['127.0.0.1','localhost'].includes(window.location.hostname)) {
                        form.submit();
                        return;
                    }
                    // Use PHP to output the correct admin AJAX URL directly
                    fetch(`<?php echo esc_url(admin_url('admin-ajax.php')); ?>?action=lofty_idx&path=${encodeURIComponent('/token/key/check')}`, {
                        method: "POST",
                        headers: { "Content-Type": "application/json" },
                        body: JSON.stringify({
                            apiKey: event.target.lofty_idx_api_key.value,
                            domain: window.location.hostname
                        })
                    })
                        .then(response => response.json())
                        .then(data => {
                            if (data.status.code === 0) {
                                form.submit(); // 通过验证后，手动提交表单
                            } else {
                                alert(data.status.msg);
                            }
                        })
                        .catch(error => {
                            alert("Connected failed. Please mail wpidxsupport@lofty.com for help");
                        });
                });
            });
        </script>
        <?php
    }

  public function disable_post_deletion($actions, $post)
  {
    if (
      LoftyIDXHelpers::get_page_id('listing') === $post->ID ||
      LoftyIDXHelpers::get_page_id('listing_detail') === $post->ID ||
      LoftyIDXHelpers::get_page_id('sold_listing') === $post->ID ||
      LoftyIDXHelpers::get_page_id('sold_detail') === $post->ID
    ) {
      unset($actions['trash']);
    }
    return $actions;
  }

  public function register_custom_admin_menu()
  {
    $sub_menus = [
      'IDX Pages' => 'lofty-idx-pages',
      'Lead Capture Settings'=> 'lofty-lead-capture-setting',
      'Shortcodes' => 'lofty-shortcodes',
    ];

    if (!LOFTY_DISABLE_CUSTOMIZATION) {
      $sub_menus = array_merge($sub_menus, ['Customization' => 'lofty-global-customization']);
    }

    // Add top level menu
    add_menu_page(
      'Lofty IDX Plugin',
      'Lofty IDX Plugin',
      'manage_options',
      'lofty-idx-setting'
    );

    // Add each sub menus, wp not support three-level menu?
    foreach ($sub_menus as $title => $slug) {
      $strip_slug = str_replace('lofty-', '', $slug);
      add_submenu_page(
        'lofty-idx-setting',
        $title,
        $title,
        'manage_options',
        $slug,
        [$this, 'render_' . str_replace('-', '_', $strip_slug) . '_page']
      );
    }

    // fix: first menu item duplicate with top-level name, not recommend
    global $submenu;
    if (isset($submenu['lofty-idx-setting']) && $submenu['lofty-idx-setting'][0][2] === 'lofty-idx-setting') {
      array_shift($submenu['lofty-idx-setting']);
    }
  }

  public function loadAdminCss()
  {
      add_action('admin_enqueue_scripts', function($hook_suffix) {
          // Check if current page is a Lofty-related admin page
          if ($this->isLoftyAdminPage($hook_suffix)) {
              wp_enqueue_style(
                  'lofty-iconfont',
                  LOFTY_IDX_URL . 'templates/style/iconfont.css',
                  [],
                  LOFTY_IDX_VERSION
              );
          }
      });
  }

  /**
   * Check if the current admin page is a Lofty-related page
   * @param string $hook_suffix
   * @return bool
   */
  private function isLoftyAdminPage($hook_suffix)
  {
      // Check if hook suffix contains 'lofty-idx'
      if (strpos($hook_suffix, 'lofty-idx') !== false) {
          return true;
      }
      
      // Get current screen for additional checks
      $screen = get_current_screen();
      if ($screen) {
          // Check screen id
          if (strpos($screen->id, 'lofty-idx') !== false) {
              return true;
          }
          
          // Check screen base
          if (strpos($screen->base, 'lofty-idx') !== false) {
              return true;
          }
      }
      
      return false;
  }

  public function render_idx_pages_page()
  {
    LoftyIDXFacades::view('admin/idx-pages/search/index');
  }

  public function render_lead_capture_setting_page()
  {
    LoftyIDXFacades::view('admin/idx-pages/leadCaptureSetting/index');
  }

  public function render_shortcodes_page()
  {
    LoftyIDXFacades::view('admin/idx-pages/shortcodes/index');
  }

  public function render_global_customization_page()
  {
    LoftyIDXFacades::view('admin/customization/index');
  }

  /**
   * Validates if a directory is writable and can be created.
   * @param string $path The path to validate.
   * @return bool True if writable, false otherwise.
   */
  private function validateCachePath($path)
  {
    // If path is empty, use default
    if (empty($path)) {
      return true;
    }

    // Handle both absolute and relative paths
    if ($this->isAbsolutePath($path)) {
      $absolute_path = wp_normalize_path($path);
    } else {
      // Relative paths are relative to ABSPATH
      $absolute_path = wp_normalize_path(ABSPATH . ltrim($path, '/'));
    }

    // Check if directory exists and is writable
    if (is_dir($absolute_path)) {
      return is_writable($absolute_path);
    }

    // Get parent directory to check if we can create the directory
    $parent_dir = dirname($absolute_path);
    if (!is_dir($parent_dir) || !is_writable($parent_dir)) {
      return false;
    }

    // Attempt to create directory
    if (wp_mkdir_p($absolute_path)) {
      $is_writable = is_writable($absolute_path);
      // Clean up test directory if we created it for validation
      if ($is_writable && !file_exists($absolute_path . '/.gitkeep')) {
        rmdir($absolute_path);
      }
      return $is_writable;
    }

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
    if (strpos($path, '/') === 0 || (strpos($path, ':') !== false && strpos($path, ':') === 1)) {
      return true;
    }
    return false;
  }

  /**
   * Clears the template cache directory.
   * This is called when cache path settings change.
   */
  private function clearTemplateCache()
  {
    try {
      // Get current cache paths to clear
      $paths_to_clear = [
        LOFTY_IDX_PATH . 'cache',
        WP_CONTENT_DIR . '/cache/lofty-idx'
      ];

      // Add custom path if it exists in current settings
      $current_settings = get_option('lofty_idx_settings', []);
      $custom_path = $current_settings['lofty_idx_template_cache_path'] ?? '';
      if (!empty($custom_path)) {
        if ($this->isAbsolutePath($custom_path)) {
          $paths_to_clear[] = wp_normalize_path($custom_path);
        } else {
          $paths_to_clear[] = wp_normalize_path(ABSPATH . ltrim($custom_path, '/'));
        }
      }

      foreach ($paths_to_clear as $cache_path) {
        if (is_dir($cache_path)) {
          $this->recursiveRemoveDirectory($cache_path);
        }
      }
    } catch (Exception $e) {
      // Silently fail cache clearing, it's not critical
      error_log('Lofty IDX: Failed to clear template cache: ' . $e->getMessage());
    }
  }

  /**
   * Recursively removes a directory and its contents.
   * @param string $dir The directory to remove.
   */
  private function recursiveRemoveDirectory($dir)
  {
    if (!is_dir($dir)) {
      return;
    }

    $files = array_diff(scandir($dir), ['.', '..']);
    foreach ($files as $file) {
      $path = $dir . '/' . $file;
      if (is_dir($path)) {
        $this->recursiveRemoveDirectory($path);
      } else {
        unlink($path);
      }
    }
    
    // Don't remove the cache directory itself, just its contents
    // This prevents permission issues when recreating the directory
  }
}
