<?php

namespace LoftyIDX\includes\providers;

use DateTime;
use LoftyIDX\includes\pages\LoftyIDXListingPage;
use LoftyIDX\includes\pages\LoftyIDXFeatureListingPage;
use LoftyIDX\includes\pages\LoftyIDXMarketReportPage;
use LoftyIDX\includes\pages\LoftyIDXHomeValuationPage;
use LoftyIDX\includes\pages\LoftyIDXQuickSearchPage;

defined('ABSPATH') || exit;

class LoftyIDXShortcodesProvider implements LoftyIDXBaseProvider
{
    const SHORTCODE_LISTING_PAGE = "lofty_idx_listing_page";
    const SHORTCODE_QUICK_SEARCH = "lofty_idx_quick_search";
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
      add_shortcode(self::SHORTCODE_QUICK_SEARCH, [$this, 'getQuickSearch']);
      add_shortcode(self::SHORTCODE_FEATURED_LISTING, [$this, 'getFeaturedListingPage']);
      add_shortcode(self::SHORTCODE_SOLD_LISTING, [$this, 'getSoldListingPage']);
      add_shortcode(self::SHORTCODE_MARKET_REPORT, [$this, 'getMarketReportPage']);
      add_shortcode(self::SHORTCODE_HOME_VALUATION, [$this, 'getHomeValuationPage']);
    }

    public function getListingPage($attrs=[])
    {
      $page_attrs = shortcode_atts([
        'layout' => 'grid',
        'meta'=> '',
      ], $attrs);
      $extra_params = [];
      $extra_params['meta'] = base64_decode($page_attrs['meta']);
      $extra_params['condition'] = $this->getShortCodeCondition($attrs);
      $page = new LoftyIDXListingPage('module/md_result_listing/index', [
        'enable_header'=> false,
        'enable_footer'=> false,
        'shortcode_config'=> array_merge($page_attrs, $extra_params)
      ]);
      return $page->render(true);
    }

    public function getQuickSearch($attrs=[])
    {
        $page_attrs = shortcode_atts([
            'layout' => 'universal',
            'meta'=> '',
        ], $attrs);
        $extra_params = [];
        $extra_params['meta'] = base64_decode($page_attrs['meta']);
        $extra_params['quick_listing_filters'] =  explode(",", $attrs['quick_listing_filters']);
        $extra_params['condition'] = $this->getShortCodeCondition($attrs);
        $page = new LoftyIDXQuickSearchPage('module/md_widget_quick_search/index', [
            'enable_header'=> false,
            'enable_footer'=> false,
            'shortcode_config'=> array_merge($page_attrs, $extra_params)
        ]);
        return $page->render(true);
    }

    public function getSoldListingPage($attrs=[])
    {
        $page_attrs = shortcode_atts([
            'layout' => 'map-grid',
            'meta'=> ''
        ], $attrs);
        $extra_params = [
            'meta' => base64_decode($page_attrs['meta']),
            'condition' => $this->getShortCodeCondition($attrs)
        ];
        $page = new LoftyIDXListingPage('module/md_result_listing/index', [
            'enable_header'=> false,
            'enable_footer'=> false,
            'shortcode_config'=> array_merge($page_attrs, $extra_params),
            'is_sold_page'=> true
        ]);
        return $page->render(true);
    }

    public function getFeaturedListingPage($attrs=[])
    {
      $page_attrs = shortcode_atts([
        'layout' => 'grid',
        'button_text' => 'More',
        'title' => '',
        'layout_config'=> '',
        'meta' => '',
      ], $attrs);
      $layout_config = $this->string2json($page_attrs['layout_config']);
      $layout_config['buttonText'] = $page_attrs['button_text'];
      $layout_config['title'] = $page_attrs['title'];

      if (json_last_error() !== JSON_ERROR_NONE) {
        $layout_config=[];
      }

      $page = new LoftyIDXFeatureListingPage('module/md_feature_listing/index', [
        'enable_header'=> false,
        'enable_footer'=> false,
        'shortcode_config'=> array_merge($page_attrs, [
            'layout_config'=> $layout_config,
            'meta'=> base64_decode($page_attrs['meta']),
            'condition'=> $this->getShortCodeCondition($attrs)
            ]
        )]);
      return $page->render(true);
    }

    public function getMarketReportPage($attrs=[])
    {
      $page_attrs = shortcode_atts([
        'title'=> '',
        'show_new'=> '',
        'location'=> '',
        'show_pending'=> '',
        'show_sold'=> '',
        'feature_listing_name'=> '',
        'meta'=> ''
      ], $attrs);

      $layout_config = [
          'title'=> $page_attrs['title'],
          'location'=> $page_attrs['location'],
          'show_new'=> $page_attrs['show_new'] === 'true',
          'show_pending'=> $page_attrs['show_pending'] === 'true',
          'show_sold'=> $page_attrs['show_sold'] === 'true',
          'feature_listing_name'=>$page_attrs['feature_listing_name'],
          'meta'=> base64_decode($page_attrs['meta'])
      ];
      $page = new LoftyIDXMarketReportPage('module/md_market_report/index', [
        'enable_header'=> false,
        'enable_footer'=> false,
        'shortcode_config'=> $layout_config
      ]);
      return $page->render(true);
    }

    public function getHomeValuationPage($attrs=[])
    {
        $layout_config = [
            'imgUrl'=> $attrs['img_url'],
            'meta'=> base64_decode($attrs['meta']),
            'config'=> [
                'step1'=> [
                    'title'=> $attrs['step1_title'],
                    'desc'=> $attrs['step1_desc'],
                    'placeholder'=> $attrs['step1_placeholder'],
                    'buttonText'=> $attrs['step1_button_text'],
                    'showUnit'=> $attrs['step1_show_unit'] === 'true',
                ],
                'step2'=> [
                    'title'=> $attrs['step2_title'],
                    'desc'=> $attrs['step2_desc'],
                    'nameRequired'=> $attrs['step2_name_required'] === 'true',
                ],
                'step3'=> [
                    'title'=> $attrs['step3_title'],
                    'autoValuation'=> $attrs['step3_auto_valuation'] === 'true',
                    'thankYou'=> $attrs['step3_thank_you'],
                ],
            ]
        ];

        $page = new LoftyIDXHomeValuationPage('module/md_home_valuation/index', [
            'enable_header'=> false,
            'enable_footer'=> false,
            'shortcode_config' => $layout_config
        ]);
        return $page->render(true, true);
    }

    public function getShortCodeCondition($attrs=[])
    {
        $condition = [];
        $location = [];
        $conditionAttrs = array_diff_key($attrs, array_flip(["layout", "meta", "quick_listing_filters", "button_text", "title", "layout_config"]));
        foreach ($conditionAttrs as $key => $value) {
            // 将key转为正常的形式,see src/admin/shortcodes/search-page/index.vue line 111
            if(strpos($key, "location_") === 0) {
                if ($value) {
                    $location[$this->convertToUpperCase(substr($key, 9))] = explode("|", $value);
                }
            } elseif (strpos($key, "list_") === 0) {
                if ($value) {
                    $condition[$this->convertToUpperCase(substr($key, 5))] = explode("|", $value);
                }
            } elseif (strpos($key, "date_") === 0) {
                $date_array = explode(",", $value);
                $timestamp_array = array_map(function($date) {
                    $datetime = DateTime::createFromFormat("Y/m/d", str_replace("\/", "/", $date));
                    return $datetime ? ($datetime->getTimestamp() * 1000) : null; // 转换为毫秒
                }, $date_array);
                $condition[$this->convertToUpperCase(substr($key, 5))] = implode(",", $timestamp_array);
            } else {
                // 字符串 $value 如果是 "true" 或者 "false" 那就转化为对应的布尔值 否则就保持不变
                $condition[$this->convertToUpperCase($key)] = ["true" => true, "false" => false][$value] ?? $value;
            }
        }
        if(!empty($location)) {
            $condition['location'] = $location;
        }
        return $condition;
    }

    // 将 {default:6,showButton:true,buttonText:More123} 这种字符串转为标准的jsonString
    public function string2json($input)
    {
        $json_string = preg_replace_callback('/(\w+):([a-zA-Z]+|\d+|true|false)/', function ($matches) {
            $key = '"' . $matches[1] . '"';  // 为键加上双引号
            $value = $matches[2];
            // 如果值是字符串（非 true/false 或数字），也加上双引号
            if (!is_numeric($value) && $value !== 'true' && $value !== 'false') {
                $value = '"' . $value . '"';
            }
            return "$key:$value";
        }, $input);
        // 3. 将字符串转化为数组或对象
        return json_decode($json_string, true);  // 使用 true 表示返回关联数组
    }

    public function convertToUpperCase($string)
    {
        return preg_replace_callback('/-(\w)/', function($matches) {
            return strtoupper($matches[1]);
        }, $string);
    }
}
