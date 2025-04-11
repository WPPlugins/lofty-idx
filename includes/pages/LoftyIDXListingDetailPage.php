<?php

namespace LoftyIDX\includes\pages;

use LoftyIDX\includes\LoftyIDX;
use LoftyIDX\includes\common\LoftyIDXHouseHelper;
use LoftyIDX\includes\LoftyIDXHelpers;
use LoftyIDX\includes\common\LoftyIDXListingDetailHelper;
use LoftyIDX\includes\common\LoftyIDXListingHelper;

defined('ABSPATH') || exit;

class LoftyIDXListingDetailPage extends LoftyIDXPage
{
  protected $metaTags = '';

  public function getContextData()
  {
    $sold = $this->options['is_sold_page'] ?? false;
    $request_uri = isset($_SERVER['REQUEST_URI']) ? sanitize_url(wp_unslash($_SERVER['REQUEST_URI'])) : '';

    $lofty_listing_id = get_query_var('lofty_listing_id');
    $isMobile = LoftyIDXHelpers::is_mobile();
    $forwarder = LoftyIDX::get_instance()->services['proxy'];
    $data = $forwarder->get_data('listing/detail', [
      "listingId" =>  $lofty_listing_id,
      "uri" => $request_uri,
      "isSold" => $sold
    ]);
    $mls_list = LoftyIDXListingHelper::get_mls_info();
    $first_groups = LoftyIDXListingDetailHelper::first_group($data["data"]);
    $other_groups = array_slice($data["data"]["listingGroups"] ?: [], 1);
    $original_info = $data['data']['info'];

    // handle meta tags
    $page_info=$data['data']['pluginPage'];
    $meta_tags = $page_info['metaTag'] ?? '';
    // add og:title, image tags for page share
    $meta_tags .= implode(PHP_EOL, [
      '<meta property="og:title" content="{og:title}">',
      '<meta property="og:description" content="{og:description}">',
      '<meta property="og:image" content="{og:image}">',
      '<meta property="og:image:width" content="1200">',
      '<meta property="og:image:height" content="600">',
    ]);
    $seo_params = $data['data']['seoParamMap'] ?? [];
    $result = preg_replace_callback('/\{([^}]+)}/', function ($matches) use ($seo_params) {
      return $seo_params[$matches[1]] ?? $matches[0];
    }, $meta_tags);
    $this->metaTags = implode(PHP_EOL, LoftyIDXListingHelper::filterMetaTags($result));
    $info = LoftyIDXHouseHelper::format_house($data['data']['info'], $mls_list);
    $mapCenter = [
        'lat' => $info['latitude'],
        'lng' => $info['longitude']
    ];
    $info['marketInfo'] = LoftyIDXListingDetailHelper::createTime($original_info, $mls_list);
    $info['mlsInfo'] = LoftyIDXHouseHelper::get_provider_html($original_info['mlsOrg']['template'] ?? null, $original_info);
    $info['bedInfo'] = LoftyIDXHouseHelper::get_bed_bath_sqft_text($original_info);
    $info['firstGroup'] = $first_groups;
    $info['otherGroup'] = $other_groups;
    $info['detailsDescribe'] = $original_info['detailsDescribe'];
    $info['tourLink'] = $original_info['link'];
    $info['updateTimeLong'] = $original_info['updateTimeLong'];
    $info['mlsOrg'] = $original_info['mlsOrg'];
    $data['data']['info'] = $info;
    $isActiveMls = LoftyIDXHouseHelper::is_active_mls($original_info, $mls_list);

    // ssr data
    $json = wp_json_encode([
      'listingId' => $info['id'],
      'previewPictures' => $info['previewPictures'],
      'sold'=> $sold,
      'mapCenter' => $mapCenter
    ]);

      return [
      'isMobile' => $isMobile, 
      'data' => $data['data'], 
      'isActiveMls'=>$isActiveMls,
      'json_data'=> $json,
      'moduleId'=> $this->moduleId,
      'sold'=> $sold
    ];
  }

  public function injectMetaTags()
  {
    parent:: removeSiteTitle();
    echo wp_kses($this->metaTags, [
        'meta'=> ['name'=> [], 'content'=> [], 'itemprop'=>[], 'property'=>[]],
        'title'=> [],
        'link'=> ['rel'=>[], 'type'=>[], 'href'=>[]]
    ]);
  }
}
