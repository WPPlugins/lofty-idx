<?php

namespace LoftyIDX\includes\providers;

use LoftyIDX\includes\pages\LoftyIDXListingPage;
use LoftyIDX\includes\pages\LoftyIDXFeatureListingPage;
use LoftyIDX\includes\pages\LoftyIDXMarketReportPage;
use LoftyIDX\includes\pages\LoftyIDXHomeValuationPage;
use LoftyIDX\includes\pages\LoftyIDXPage;
use LoftyIDX\includes\pages\LoftyIDXQuickSearchPage;
use LoftyIDX\includes\common\LoftyIDXListingHelper;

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
        add_filter('the_posts', function ($posts) {
            if (!is_singular() || !is_array($posts) || empty($posts)) {
                return $posts;
            }
            foreach ($posts as $post) {
                if (!isset($post->post_content)) {
                    continue;
                }
                $this->analyzeContent($post->post_content);
            }
            return $posts;
        });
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

    // Perform content analysis before the page loads to check whether our shortcode is used, and inject the corresponding CSS file into the <head> section.
    public function analyzeContent($content)
    {
        $shortcodes_to_check = [
            self::SHORTCODE_LISTING_PAGE,
            self::SHORTCODE_QUICK_SEARCH,
            self::SHORTCODE_FEATURED_LISTING,
            self::SHORTCODE_SOLD_LISTING,
            self::SHORTCODE_MARKET_REPORT,
            self::SHORTCODE_HOME_VALUATION,
        ];
        foreach ($shortcodes_to_check as $shortcode) {
            if (has_shortcode($content, $shortcode)) {
                LoftyIDXPage::loadCss('lofty-common', 'templates/style/common.css');
                LoftyIDXPage::loadCss('lofty-iconfont', 'templates/style/iconfont.css');
            }
        }
        foreach ([self::SHORTCODE_LISTING_PAGE, self::SHORTCODE_SOLD_LISTING] as $shortcode) {
            if (has_shortcode($content, $shortcode)) {
                LoftyIDXPage::loadCss('lofty-listing-page', 'templates/style/listing.css');
            }
        }
    }

    public function getListingPage($attrs=[], $content = '')
    {
      $data = $this->getContentData($content);
      $page = new LoftyIDXListingPage('module/md_result_listing/index', [
        'shortcode_config'=> [
            'layout'=> $data['layout'],
            'meta'=> $data['meta'],
            'featureListingName'=> LoftyIDXListingHelper::getFeaturedListingName([
                'condition' => $data['conditions'],
                'timezone' => $data['timezone'],
                'sort' => $data['sort']
            ]),
        ]
      ]);
      return $page->renderShortCode();
    }

    public function getQuickSearch($attrs=[], $content = '')
    {
        $data = $this->getContentData($content);
        $page = new LoftyIDXQuickSearchPage('module/md_widget_quick_search/index', [
            'shortcode_config'=> [
                'layout'=> $data['layout'],
                'meta'=> $data['meta'],
                'quick_listing_filters'=>explode(",", $data['quick_listing_filters']),
                'featureListingName'=> LoftyIDXListingHelper::getFeaturedListingName([
                    'condition' => $data['conditions'],
                    'timezone' => $data['timezone'],
                    'sort' => $data['sort']
                ]),
            ]
        ]);
        return $page->renderShortCode();
    }

    public function getSoldListingPage($attrs=[], $content='')
    {
        $data = $this->getContentData($content);
        $page = new LoftyIDXListingPage('module/md_result_listing/index', [
            'shortcode_config'=> [
               'layout'=>$data['layout'],
               'meta'=> $data['meta'],
               'featureListingName'=> LoftyIDXListingHelper::getFeaturedListingName([
                    'condition' => $data['conditions'],
                    'timezone' => $data['timezone'],
                    'sort' => $data['sort']
               ]),
            ],
            'is_sold_page'=> true
        ]);
        return $page->renderShortCode();
    }

    public function getFeaturedListingPage($attrs=[], $content='')
    {
      $data = $this->getContentData($content);
      $page = new LoftyIDXFeatureListingPage('module/md_feature_listing/index', [
          'shortcode_config'=> [
                'layout'=> $data['layout'],
                'layout_config'=>$data['layout_config'],
                'meta'=> $data['meta'],
                'featureListingName'=> LoftyIDXListingHelper::getFeaturedListingName([
                    'condition' => $data['conditions'],
                    'timezone' => $data['timezone'],
                    'sort' => $data['sort']
                ]),
          ]
      ]);
      return $page->renderShortCode();
    }
    public function getMarketReportPage($attrs=[], $content='')
    {
      $data = $this->getContentData($content);
      $page = new LoftyIDXMarketReportPage('module/md_market_report/index', [
        'shortcode_config'=> [
            'title'=> $data['title'],
            'location'=>$data['location'],
            'show_new'=>$data['show_new'],
            'show_pending'=>$data['show_pending'],
            'show_sold'=>$data['show_sold'],
            'meta'=> $data['meta'],
            'featureListingName'=> LoftyIDXListingHelper::getFeaturedListingName([
                'condition' => $data['conditions'],
                'timezone' => $data['timezone'],
                'sort' => 'RELEVANCE'
            ]),
        ]
      ]);
      return $page->renderShortCode();
    }
    public function getHomeValuationPage($attrs=[], $content='')
    {
        $data = $this->getContentData($content);
        $page = new LoftyIDXHomeValuationPage('module/md_home_valuation/index', [
            'shortcode_config' => [
                'imgUrl'=>$data['img_url'],
                'config'=>[
                   'step1'=> $data['step1'],
                   'step2'=> $data['step2'],
                   'step3'=> $data['step3'],
                ],
                'meta'=> $data['meta'],
                'submitJs'=> $data['submitJs'],
            ]
        ]);
        return $page->renderShortCode();
    }
    public function getContentData($content = '')
    {
        $json_string = html_entity_decode($content, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $json_string = wp_kses($json_string, [
            'meta'=> ['name'=> [], 'content'=> [], 'itemprop'=>[], 'property'=>[]],
            'title'=> [],
            'link'=> ['rel'=>[], 'type'=>[], 'href'=>[]]
        ]);
        // 替换meta,link属性值里的双引号为单引号
        $json_string = preg_replace_callback('/<[^>]+>/', function ($matches) {
            return preg_replace('/="([^"]*)"/', "='\$1'", $matches[0]);
        }, $json_string);
        $json_string = str_replace(['[[', ']]'], '', $json_string);
        $json_string = trim($json_string);
        $json_string = str_replace(['“', '”'], '"', $json_string);
        $json_string = str_replace(['‘', '’', '\'', '\''], '\'', $json_string);
        return json_decode($json_string, true);
    }
}
