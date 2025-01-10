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
  public function getContextData()
  {
    $sold = false;
    $request_uri = isset($_SERVER['REQUEST_URI']) ? sanitize_url(wp_unslash($_SERVER['REQUEST_URI'])) : '';

    if (!empty($request_uri)) {
      $parsed_url = wp_parse_url($request_uri);
      if (isset($parsed_url['path']) && strpos($parsed_url['path'], 'sold-listing') !== false) {
        $sold = true;
      }
    }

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

    $info = LoftyIDXHouseHelper::format_house($data['data']['info'], $mls_list);
    $info['marketInfo'] = LoftyIDXListingDetailHelper::createTime($original_info);
    $info['mlsInfo'] = LoftyIDXHouseHelper::get_provider_html($original_info['mlsOrg']['template'] ?? null, $original_info);
    $info['bedInfo'] = LoftyIDXHouseHelper::get_bed_bath_sqft_text($original_info);
    $info['firstGroup'] = $first_groups;
    $info['otherGroup'] = $other_groups;
    $info['detailsDescribe'] = $original_info['detailsDescribe'];
    $info['tourLink'] = $original_info['link'];
    $info['updateTimeLong'] = $original_info['updateTimeLong'];
    $data['data']['info'] = $info;
    $isActiveMls = LoftyIDXHouseHelper::is_active_mls($original_info, $mls_list);

    // ssr data
    $json = wp_json_encode([
      'listingId' => $info['id'],
      'collectStatus' => $data['data']['collectStatus'],
      'previewPictures' => $info['previewPictures'],
      'sold'=> $sold
    ]);

    // $module = esc_url(LoftyIDXHelpers::loftyVites("src/module/listing-detail/index.js"));
    // $inline_script = "import('$module').then(module => module.default('$this->moduleId'))";
      return [
      'isMobile' => $isMobile, 
      'data' => $data['data'], 
      'isActiveMls'=>$isActiveMls,
      'json_data'=> $json,
      'moduleId'=> $this->moduleId,
      'sold'=> $sold
      // 'inline_js_content'=> $inline_script
    ];
  }
}

// $page = new LoftyIDXListingDetailPage('module/md_listing_detail/index');
// $page->render();
