<?php
namespace LoftyIDX\includes\pages;

use LoftyIDX\includes\common\LoftyIDXListingHelper;
use LoftyIDX\includes\common\LoftyIDXHouseHelper;;

defined('ABSPATH') || exit;

class LoftyIDXListingPage extends LoftyIDXPage
{
  protected $siteConfig=[]; // raw site config from api
  protected $metaTags='';
  protected $siteInfo=[];
  protected $sold=false;

  public function __construct($template='', $options=[])
  {
    parent::__construct($template, $options);
    $this->options=array_merge([
      'enable_header'=> true,
      'enable_footer'=> true
    ], $options);
    $this->parseSiteConfig();
    add_action('wp_head', [$this, 'injectMetaTags']);
  }

  public function parseSiteConfig()
  {
    if (isset($this->options['is_sold_page']) && $this->options['is_sold_page'] === true) {
        $this->sold = true;
    }
    $this->siteConfig=LoftyIDXListingHelper::getSiteConfig($this->sold);
    if (isset($this->siteConfig['data']['pluginPage']) && !empty($this->siteConfig)) {
      $site_info = $this->siteConfig['data']['pluginPage'];
      $tags = $site_info['metaTag'] ?? '';
      $this->siteInfo = $site_info;
      // handle seo params
      $seo_params = $this->siteConfig['data']['seoParamMap'] ?? [];
      $result = preg_replace_callback('/\{\{([^}]+)\}\}/', function ($matches) use ($seo_params) {
        return $seo_params[$matches[1]] ?? $matches[0];
      }, $tags);
      $this->metaTags = implode(PHP_EOL, LoftyIDXListingHelper::filterMetaTags($result));
    }
  }

  public function getContextData()
  {
    $shortcode_class = '';
    $is_compliance = LoftyIDXListingHelper::get_is_mls_compliance();
    $mls_list = LoftyIDXListingHelper::get_mls_info($is_compliance);
    $compliance_class = $is_compliance === true ? 'lofty-mls-compliance' : '';
    $extra = [];
    $shortcode_config = $this->options['shortcode_config'] ?? [];
    if (isset($shortcode_config['listing_filters_name'])) {
        $extra['featureListingName'] = $shortcode_config['listing_filters_name'];
        $shortcode_class = 'lofty-not-page-key';
    } elseif (isset($_GET['featureListingName'])) {
        $extra['featureListingName'] = sanitize_text_field(wp_unslash($_GET['featureListingName']));
    }
    if ($this->sold) {
      $listingResult = LoftyIDXListingHelper::getSoldListing(null, $extra);
    } else {
      $listingResult = LoftyIDXListingHelper::getActiveListing(null, $extra);
    }
    if (!empty($listingResult['listings'])) {
        foreach ($listingResult['listings'] as &$item) {
            LoftyIDXHouseHelper::format_house_card($item, $mls_list);
        }
        unset($item);
        $firstHouse = $listingResult['listings'][0];
    }
    $mapCenter = null;
    if(!empty($extra['featureListingName']) && !empty($firstHouse)) {
        $mapCenter = [
            'lng' => $firstHouse['longitude'],
            'lat' => $firstHouse['latitude'],
        ];
    }

    $layout = $this->options['shortcode_config']['layout'] ?? $this->siteInfo['layout'];

    $data = wp_json_encode([
      'counts' => $listingResult['counts'],
      'totalPage' => $listingResult['totalPage'],
      'searchType' => $listingResult['searchType'],
      'mls_list' => array_column($mls_list, 'id'),
      'sold' => $this->sold,
      'hasMap'=> $layout === 'map-grid' || $layout === '',
      'shortcode_config'=> $this->options['shortcode_config'] ?? [],
      'featureListingName'=> $extra['featureListingName'] ?? "",
      'mapCenter' => $mapCenter,
    ]);

    return [
      'moduleId'=> $this->moduleId,
      'compliance_class'=> $compliance_class,
      'list'=> $listingResult['listings'],
      'mls_list'=> $mls_list,
      'data'=> $data,
      'site_config'=> $this->siteInfo,
      'hasMap'=> $layout === 'map-grid' || $layout === '',
      'shortcode_class' => $shortcode_class
    ];
  }

  public function injectMetaTags()
  {
     echo wp_kses($this->metaTags, [
         'meta'=> ['name'=> [], 'content'=> []],
         'title'=> [],
         'link'=> ['rel'=>[], 'type'=>[], 'href'=>[]]
     ]);
  }
}