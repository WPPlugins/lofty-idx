<?php

namespace LoftyIDX\includes;

defined('ABSPATH') || exit;

class LoftyIDXInstall
{
  public static function install()
  {
    if (!is_blog_installed()) {
      return;
    }

    // self::remove_admin_notice();
    self::create_options();
    // self::setup_environment();
    // self::create_cron_jobs();
    // if (!has_action('lofty_idx_flush_rewrite_rules')) {
    //   flush_rewrite_rules();
    // }
    /**
     * Flush the rewrite rules after install or update;
     */
    do_action('lofty_idx_flush_rewrite_rules');

    /**
     * Run after the plugin is installed or updated.
     */
    do_action('lofty_idx_installed');

    /**
     * Run after the admin is installed or updated;
     */
    do_action('lofty_idx_admin_installed');
    

    do_action('lofty_idx_add_internal_routes_to_menu');
  }

  public static function uninstall()
  {
    do_action('lofty_idx_uninstall_rewrite_rules');
  }

  /**
   * Create default options and store into the database;
   */
  public static function create_options()
  {
    add_option('lofty_idx_secret_key', '', '', false);
    add_option('lofty_idx_listing_page_id', '', '', false);
    add_option('lofty_idx_listing_detail_page_id', '', '', false);
    add_option('lofty_idx_sold_listing_page_id', '', '', false);
    add_option('lofty_idx_sold_detail_page_id', '', '', false);

    add_option('lofty_idx_db_version', LOFTY_IDX_VERSION, '', false);

    // global customization options
    add_option('lofty_idx_custom_css', '', '');
    add_option('lofty_idx_custom_js', '', '');
    add_option('lofty_idx_custom_html', '', '');
  }

}
