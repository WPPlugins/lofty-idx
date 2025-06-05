<?php

namespace LoftyIDX\includes\pages;

use LoftyIDX\includes\LoftyIDX;
use LoftyIDX\includes\common\LoftyIDXHouseHelper;
use LoftyIDX\includes\common\LoftyIDXListingDetailHelper;
use LoftyIDX\includes\common\LoftyIDXListingHelper;

defined('ABSPATH') || exit;

class LoftyIDXListingDetailPage extends LoftyIDXPage
{
  protected $metaTags = '';
  protected $sold = false;
  protected $data = [];

  public function __construct($template='', $options=[])
  {
        parent::__construct($template, $options);
        $this->loadCss('lofty-listing-detail-page', 'templates/style/listing-detail.css');
        $this->options = $options;
        $this->getListingDetail();
        $this->changePageTitle();
        add_action('wp_head', [$this, 'injectMetaTags']);
  }

  public function getListingDetail()
  {
      $this->sold = $this->options['is_sold_page'] ?? false;
      $request_uri = isset($_SERVER['REQUEST_URI']) ? sanitize_url(wp_unslash($_SERVER['REQUEST_URI'])) : '';
      $lofty_listing_id = get_query_var('lofty_listing_id');
      $forwarder = LoftyIDX::get_instance()->services['proxy'];
      $data = $forwarder->get_data('listing/detail', [
          "listingId" =>  $lofty_listing_id,
          "uri" => $request_uri,
          "isSold" => $this->sold
      ]);
      $this->data = $data['data'];
      // handle meta tags
      $page_info = $data['data']['pluginPage'];
      $meta_tags = $page_info['metaTag'] ?? '';
      $defaultTitle = ($data['data']['info']['streetAddress'] ?? '').' '.($data['data']['info']['cityAddress']??'');
      if(!$this->sold) {
          $defaultTitle = 'Homes for sale - '.$defaultTitle;
      }
      $meta_tags .= implode(PHP_EOL, [
          '<title>'.$defaultTitle.'</title>',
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
      $this->title = LoftyIDXListingHelper::filterTitle($result);
  }

  public function getContextData()
  {
    $mls_list = LoftyIDXListingHelper::get_mls_info();
    $first_groups = LoftyIDXListingDetailHelper::first_group($this->data);
    $other_groups = array_slice($this->data["listingGroups"] ?: [], 1);
    $original_info = $this->data['info'];
    $info = LoftyIDXHouseHelper::format_house($this->data['info'], $mls_list);
    $mapCenter = [
        'lat' => $info['latitude'],
        'lng' => $info['longitude']
    ];
    $info['marketInfo'] = LoftyIDXListingDetailHelper::createTime($original_info, $mls_list);
    $info['mlsInfo'] = LoftyIDXHouseHelper::get_provider_html($original_info['mlsOrg']['template'] ?? null, $original_info);
    $info['bedInfo'] = LoftyIDXHouseHelper::get_bed_bath_sqft_text($original_info);
    $info['firstGroup'] = $first_groups;
    $info['otherGroup'] = $other_groups;
    $info['detailsDescribe'] = $original_info['detailsDescribe'] ?? '';
    $info['tourLink'] = $original_info['link'] ?? '';
    $info['updateTimeLong'] = $original_info['updateTimeLong'] ?? 0;
    $info['mlsOrg'] = $original_info['mlsOrg'];
    $data['data']['info'] = $info;
    $isActiveMls = LoftyIDXHouseHelper::is_active_mls($original_info, $mls_list);

    // ssr data
    $json = wp_json_encode([
      'listingId' => $info['id'],
      'previewPictures' => $info['previewPictures'],
      'sold'=> $this->sold,
      'mapCenter' => $mapCenter
    ]);

      return [
      'data' => $data['data'],
      'isActiveMls'=>$isActiveMls,
      'json_data'=> $json,
      'moduleId'=> $this->moduleId,
      'sold'=> $this->sold
    ];
  }

  public function injectMetaTags()
  {
    echo wp_kses($this->metaTags, $this->allowedTags);
  }
}
