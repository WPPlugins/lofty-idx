<?php

namespace LoftyIDX\includes;

use LoftyIDX\includes\common\LoftyIDXApiCache;
use LoftyIDX\includes\common\LoftyIDXAssetBackup;

defined('ABSPATH') || exit;

class LoftyIDXInstall
{
  public static function install()
  {
    if (!is_blog_installed()) {
      return;
    }
    LoftyIDXApiCache::clearAllCache();
    self::create_options();
    
    /**
     * Set flag to flush the rewrite rules on next page load after install or update;
     */
    update_option('lofty_idx_needs_rewrite_flush', true);

    /**
     * Run after the plugin is installed or updated.
     */
    do_action('lofty_idx_installed');

    /**
     * Run after the admin is installed or updated;
     */
    do_action('lofty_idx_admin_installed');

  }

  /**
   * Detect a plugin upgrade (auto-update or manual) by comparing the stored version
   * with the running code version. Runs on wp_loaded in the NEW code, so it works for
   * the very first release that ships this check (upgrader_process_complete would not,
   * because that hook runs inside the OLD code during the update).
   *
   * On upgrade: persist the new version, clear well-known page caches (WP Rocket etc.)
   * so cached HTML stops referencing the previous build's entry/chunks, and flag a
   * rewrite flush so routes added by the new version take effect.
   */
  public static function check_upgrade()
  {
    $stored = get_option('lofty_idx_db_version');
    if ($stored === LOFTY_IDX_VERSION) {
      return;
    }
    update_option('lofty_idx_db_version', LOFTY_IDX_VERSION, false);

    // Fresh install (option missing) already handled by install(); nothing to purge yet.
    if ($stored === false) {
      return;
    }

    // Put the previous version's script files back first (they were copied out right before
    // the update, see LoftyIDXAssetBackup; opt-in, off by default), so that anything still
    // pointing at the old build keeps working while caches are purged below.
    LoftyIDXAssetBackup::restore();

    self::clear_page_caches();
    update_option('lofty_idx_needs_rewrite_flush', true);

    /**
     * Run after the plugin version changed on a site.
     */
    do_action('lofty_idx_upgraded', $stored, LOFTY_IDX_VERSION);
  }

  /**
   * Purge common WordPress page / full-page caches. Each integration is optional
   * and silently skipped when that plugin is not installed.
   *
   * Hosts may rely on the option name lofty_idx_db_version and on check_upgrade()
   * running at wp_loaded priority 5; keep both stable.
   */
  public static function clear_page_caches()
  {
    try {
      // WP Rocket
      if (function_exists('rocket_clean_domain')) {
        rocket_clean_domain();
      }
      // LiteSpeed Cache
      if (class_exists('LiteSpeed\\Purge') || has_action('litespeed_purge_all')) {
        do_action('litespeed_purge_all');
      }
      // W3 Total Cache
      if (function_exists('w3tc_flush_all')) {
        w3tc_flush_all();
      }
      // WP Super Cache
      if (function_exists('wp_cache_clear_cache')) {
        wp_cache_clear_cache();
      }
      // WP Fastest Cache
      if (isset($GLOBALS['wp_fastest_cache']) && method_exists($GLOBALS['wp_fastest_cache'], 'deleteCache')) {
        $GLOBALS['wp_fastest_cache']->deleteCache(true);
      }
      // The object cache is deliberately NOT flushed here. Without a persistent backend
      // wp_cache_flush() only empties the in-request array, so it does nothing useful;
      // with one it empties the whole store (FLUSHDB on Redis / Valkey), and on a
      // multisite network every site runs this check on its own first request, so each
      // site would wipe the shared cache of all sites, over and over (AM-633411).
    } catch (\Throwable $e) {
      error_log('[lofty-idx] clear_page_caches failed: ' . $e->getMessage());
    }
  }

  public static function uninstall()
  {
    // Set flag to flush rewrite rules on next page load
    update_option('lofty_idx_needs_rewrite_flush', true);
    LoftyIDXApiCache::clearAllCache();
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
    
    // Clear any pending rewrite flush flag for clean installation
    delete_option('lofty_idx_needs_rewrite_flush');
  }

}
