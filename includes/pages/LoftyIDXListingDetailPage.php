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
  protected $seoData = [];

  public function __construct($template='', $options=[])
  {
        parent::__construct($template, $options);
        $this->loadCss('lofty-listing-detail-page', 'templates/style/listing-detail.css');
        $this->options = $options;
        $this->getListingDetail();
        $this->changePageTitle();
        $this->setupSeoFilters();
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
      $this->data = $data['data'] ?? [];
      
      // Extract SEO data for filters instead of raw meta tags
      $page_info = $this->data['pluginPage'] ?? [];
      $seo_params = $this->data['seoParamMap'] ?? [];
      
      $defaultTitle = ($this->data['info']['streetAddress'] ?? '').' '.($this->data['info']['cityAddress'] ?? '');
      if(!$this->sold) {
          $defaultTitle = 'Homes for sale - '.$defaultTitle;
      }
      
      // Store SEO data for use in filters
      $this->seoData = [
          'title' => $seo_params['og:title'] ?? $defaultTitle,
          'description' => $seo_params['og:description'] ?? '',
          'image' => $seo_params['og:image'] ?? ''
      ];
      
      $this->title = $this->seoData['title'];
  }

  /**
   * Setup SEO filters - simplified version
   */
  public function setupSeoFilters()
  {
      // WordPress core title filters
      add_filter('document_title_parts', [$this, 'filterDocumentTitle'], 10, 1);
      add_filter('wp_title', [$this, 'filterWpTitle'], 10, 2);
      
      // Common SEO plugin filters (Yoast is most popular)
      add_filter('wpseo_title', [$this, 'filterSeoTitle'], 10, 1);
      add_filter('wpseo_metadesc', [$this, 'filterSeoDescription'], 10, 1);
      add_filter('wpseo_opengraph_title', [$this, 'filterSeoTitle'], 10, 1);
      add_filter('wpseo_opengraph_desc', [$this, 'filterSeoDescription'], 10, 1);
      add_filter('wpseo_opengraph_image', [$this, 'filterSeoImage'], 10, 1);
      
      // Fallback meta tags if no SEO plugin
      add_action('wp_head', [$this, 'addFallbackMetaTags'], 1);
  }

  public function filterDocumentTitle($title_parts)
  {
      if (!empty($this->seoData['title'])) {
          $title_parts['title'] = $this->seoData['title'];
      }
      return $title_parts;
  }

  public function filterWpTitle($title, $sep = '')
  {
      if (!empty($this->seoData['title'])) {
          return $this->seoData['title'];
      }
      return $title;
  }

  public function filterSeoTitle($title)
  {
      if (!empty($this->seoData['title'])) {
          return $this->seoData['title'];
      }
      return $title;
  }

  public function filterSeoDescription($description)
  {
      if (!empty($this->seoData['description'])) {
          return $this->seoData['description'];
      }
      return $description;
  }

  public function filterSeoImage($image)
  {
      if (!empty($this->seoData['image'])) {
          return $this->seoData['image'];
      }
      return $image;
  }

  /**
   * Add fallback meta tags if no SEO plugin is detected
   */
  public function addFallbackMetaTags()
  {
      // Simple check - if Yoast is not active, add basic meta tags
      if (!defined('WPSEO_VERSION') && !empty($this->seoData)) {
          if (!empty($this->seoData['description'])) {
              echo '<meta name="description" content="' . esc_attr($this->seoData['description']) . '">' . "\n";
          }
          if (!empty($this->seoData['title'])) {
              echo '<meta property="og:title" content="' . esc_attr($this->seoData['title']) . '">' . "\n";
          }
          if (!empty($this->seoData['description'])) {
              echo '<meta property="og:description" content="' . esc_attr($this->seoData['description']) . '">' . "\n";
          }
          if (!empty($this->seoData['image'])) {
              echo '<meta property="og:image" content="' . esc_url($this->seoData['image']) . '">' . "\n";
          }
      }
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
}
