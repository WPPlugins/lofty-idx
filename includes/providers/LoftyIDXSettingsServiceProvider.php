<?php

namespace LoftyIDX\includes\providers;

use LoftyIDX\includes\LoftyIDXHelpers;
use LoftyIDX\includes\LoftyIDXFacades;
use LoftyIDX\includes\LoftyIDXRouter;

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


  public function settings_section_info()
  {
    // echo '<p>Settings for Lofty IDX</p>';
  }

  public function settings_page_render()
    {
        $this->options = get_option('lofty_idx_settings');
        ?>
        <div class="wrap">
            <h1>Lofty IDX Settings</h1>
            <p>Description Strings</p>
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
                    fetch(`/wp-admin/admin-ajax.php?action=lofty_idx&path=${encodeURIComponent('/wp-plugin/token/key/check')}`, {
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
      // 'Introduction'=> 'lofty-intro',
      // 'Page Migration'=> 'lofty-page-migration',
      'IDX Pages' => 'lofty-idx-pages',
      'Lead Capture Settings'=> 'lofty-lead-capture-setting',
      'Shortcodes' => 'lofty-shortcodes',
      // 'Customization'=> 'lofty-global-customization',
      // 'Quick Search Widget'=> 'lofty-quick-search-widget'
    ];

    if (!LOFTY_DISABLE_CUSTOMIZATION) {
      $sub_menus = array_merge($sub_menus, ['Customization' => 'lofty-global-customization']);
    }

    // Add top level menu
    add_menu_page(
      'Lofty IDX Plugin',
      'Lofty IDX Plugin',
      'manage_options',
      'lofty-idx-setting',
      // [$this, 'render_idx_setting_entry'],
      // 'dashicons-admin-home', // icon
      // 27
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

  public function render_intro_page()
  {
  ?>
    <div class="wrap">
      <h1>Introduction</h1>
    </div>
  <?php
  }

  public function render_page_migration_page()
  {
  ?>
    <div class="wrap">
      <h1>Page Migration</h1>
    </div>
  <?php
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

  public function render_quick_search_widget_page()
  {
  ?>
    <div class="wrap">
      <h1>Quick Search Widget</h1>
    </div>
<?php
  }

  public function render_global_customization_page()
  {
    LoftyIDXFacades::view('admin/customization/index');
  }
}
