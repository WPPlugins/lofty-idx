<?php

namespace LoftyIDX\includes\providers;

use LoftyIDX\includes\pages\LoftyIDXListingPage;
use LoftyIDX\includes\pages\LoftyIDXFeatureListingPage;
use LoftyIDX\includes\pages\LoftyIDXMarketReportPage;
use LoftyIDX\includes\pages\LoftyIDXHomeValuationPage;

defined('ABSPATH') || exit;

class LoftyIDXShortcodesProvider implements LoftyIDXBaseProvider
{
    const SHORTCODE_LISTING_PAGE = "lofty_idx_listing_page";
    const SHORTCODE_FEATURED_LISTING = "lofty_idx_featured_listing";
    const SHORTCODE_SOLD_LISTING = "lofty_idx_sold_listing";
    const SHORTCODE_MARKET_REPORT = "lofty_idx_market_report";
    const SHORTCODE_HOME_VALUATION = "lofty_idx_home_valuation";

    protected $container = null;

    public function __construct($container)
    {
        $this->container = $container;
    }

    public function register()
    {
        add_action('init', [$this, 'registerShortcodes']);
    }

    public function registerShortcodes()
    {
      add_shortcode(self::SHORTCODE_LISTING_PAGE, [$this, 'getListingPage']);
      add_shortcode(self::SHORTCODE_FEATURED_LISTING, [$this, 'getFeaturedListingPage']);
      add_shortcode(self::SHORTCODE_SOLD_LISTING, [$this, 'getSoldListingPage']);
      add_shortcode(self::SHORTCODE_MARKET_REPORT, [$this, 'getMarketReportPage']);
      add_shortcode(self::SHORTCODE_HOME_VALUATION, [$this, 'getHomeValuationPage']);
    }

    public function getListingPage($attrs=[])
    {
      $page_attrs = shortcode_atts([
        'search_type' => 'search',
        'layout' => 'grid',
        // 'listing_filters_name' => '',  // for search type
        // 'quick_listing_filters' => '' // for quick search type
      ], $attrs);

      $type=$page_attrs['search_type'];

      $listing_filters_name=$attrs['listing_filters_name'];
      $quick_listing_filters=$attrs['quick_listing_filters'];

      if($type === 'quick_search'){
        $parsed_listing_filters=base64_decode($quick_listing_filters);

        // parse and decode listing filters param
        // $parsed_string = html_entity_decode($listing_filters, ENT_QUOTES, 'UTF-8'); // decode quotes
        $quick_listing_filters = json_decode($parsed_listing_filters, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
          // error_log('listing_page shortcode decoded params failed: ' . json_last_error_msg());
          $quick_listing_filters=[];
          // return '';
        }
      }

      $extra_params=[];
      if($type === 'search'){
        $extra_params['listing_filters_name']=$listing_filters_name;
      } else {
        $extra_params['quick_listing_filters']=$quick_listing_filters;
      }

      $page=new LoftyIDXListingPage('module/md_result_listing/index', [
        'enable_header'=> false,
        'enable_footer'=> false,
        'shortcode_config'=> array_merge($page_attrs, $extra_params)
      ]);
      $output = $page->render(true, true);
      return $output;
    }

    public function getFeaturedListingPage($attrs=[])
    {
      $page_attrs = shortcode_atts([
        'layout' => 'grid',
        'layout_config'=> '', // base64
        'listing_filters_name' => '',
      ], $attrs);

      $encoded_layout_config=base64_decode($page_attrs['layout_config']);
      $layout_config = json_decode($encoded_layout_config, true);

      if (json_last_error() !== JSON_ERROR_NONE) {
        // error_log('featured_listing shortcode decoded params failed: ' . json_last_error_msg());
        $layout_config=[];
        // return '';
      }

      $page=new LoftyIDXFeatureListingPage('module/md_feature_listing/index', [
        'enable_header'=> false,
        'enable_footer'=> false,
        'shortcode_config'=> array_merge($page_attrs, ['layout_config'=> $layout_config])
      ]);
      $output = $page->render(true, true);
      return $output;
    }

    public function getSoldListingPage($attrs=[])
    {
      $page_attrs = shortcode_atts([
        'layout' => 'map-grid',
        'listing_filters_name'=> ''
      ], $attrs);

      $page=new LoftyIDXListingPage('module/md_result_listing/index', [
        'enable_header'=> false,
        'enable_footer'=> false,
        'shortcode_config'=> array_merge($page_attrs),
        'is_sold_page'=> true
      ]);
      $output = $page->render(true, true);
      return $output;
    }

    public function getMarketReportPage($attrs=[])
    {
      $page_attrs = shortcode_atts([
        'layout_config'=> '',
        'feature_listing_name'=> ''
      ], $attrs);

      $encoded_layout_config=base64_decode($page_attrs['layout_config']);
      $layout_config = json_decode($encoded_layout_config, true);

      if (json_last_error() !== JSON_ERROR_NONE) {
        $layout_config=[];
      }

      $page=new LoftyIDXMarketReportPage('module/md_market_report/index', [
        'enable_header'=> false,
        'enable_footer'=> false,
        'shortcode_config' => array_merge([
            'feature_listing_name' => $page_attrs['feature_listing_name']
          ],
          $layout_config
        ),
      ]);
      $output = $page->render(true, true);
      return $output;
    }

    public function getHomeValuationPage($attrs=[])
    {
        $page_attrs = shortcode_atts([
            'layout_config'=> '',
        ], $attrs);
        $encoded_layout_config=base64_decode($page_attrs['layout_config']);
        $layout_config = json_decode($encoded_layout_config, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $layout_config=[];
        }

        $page=new LoftyIDXHomeValuationPage('module/md_home_valuation/index', [
            'enable_header'=> false,
            'enable_footer'=> false,
            'shortcode_config' => array_merge(
                $layout_config
            ),
        ]);
        $output = $page->render(true, true);
        return $output;
    }
}
