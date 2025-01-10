<?php
namespace LoftyIDX\includes\pages;

use LoftyIDX\includes\common\LoftyIDXListingHelper;
use LoftyIDX\includes\common\LoftyIDXHouseHelper;;
use LoftyIDX\includes\LoftyIDXHelpers;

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
  }

  public function parseSiteConfig()
  {
    $parsed_url = wp_parse_url(sanitize_url(wp_unslash($_SERVER['REQUEST_URI'] ?? '')));
    if (isset($parsed_url['path']) && str_contains($parsed_url['path'], 'sold-listing')) {
        $this->sold = true;
    }
    if ($this->options['is_sold_page'] === true) {
        $this->sold = true;
    }
    $this->siteConfig=LoftyIDXListingHelper::getSiteConfig($this->sold);
    if (isset($this->siteConfig['data']['pluginPage']) && !empty($this->siteConfig)) {
      $site_info=$this->siteConfig['data']['pluginPage'];
      $tags = $site_info['metaTag'] ?? '';
      $this->metaTags = implode(PHP_EOL, LoftyIDXListingHelper::filterMetaTags($tags));
      $this->siteInfo = $site_info;
    }
  }

  public function getContextData()
  {
    $shortcode_class = '';
    $is_compliance=LoftyIDXListingHelper::get_is_mls_compliance();
    $compliance_class = $is_compliance === true ? 'lofty-mls-compliance' : '';
    $extra = [];
    $shortcode_config = $this->options['shortcode_config'] ?? [];
    if (isset($shortcode_config['listing_filters_name'])) {
        $extra['featureListingName'] = $shortcode_config['listing_filters_name'];
        $shortcode_class = 'is-short-code';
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
            LoftyIDXHouseHelper::format_house_card($item);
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


    $mls_list = LoftyIDXListingHelper::get_mls_info($is_compliance);
    $id_list = array_column($mls_list, 'id');
    $layout = $this->options['shortcode_config']['layout'] ?? $this->siteInfo['layout'];

    $data = wp_json_encode([
      'counts' => $listingResult['counts'],
      'totalPage' => $listingResult['totalPage'],
      'searchType' => $listingResult['searchType'],
      'mls_list' => $id_list,
      'sold' => $this->sold,
      'hasMap'=> $layout === 'map-grid' || $layout === '',
      'shortcode_config'=> $this->options['shortcode_config'] ?? [],
      'featureListingName'=> $extra['featureListingName'] ?? "",
      'mapCenter' => $mapCenter,
    ]);

    // $module = esc_url(LoftyIDXHelpers::loftyVites("src/module/listing/index.js"));
    // $inline_script = "import('$module').then(module => {console.log('mod: ', module); module.default('$this->moduleId')})";
    return [
      'moduleId'=> $this->moduleId,
      'compliance_class'=> $compliance_class,
      'list'=> $listingResult['listings'],
      'mls_list'=> $mls_list,
      'data'=> $data,
      'site_config'=> $this->siteInfo,
      'hasMap'=> $layout === 'map-grid',
      'shortcode_class' => $shortcode_class
      // 'inline_js_content'=> $inline_script
    ];
  }

  public function injectMetaTags()
  {
    echo wp_kses($this->metaTags, ['meta'=> ['name'=> [], 'content'=> []], 'title'=> []]);
  }
}