<?php

namespace LoftyIDX\includes\pages;

use LoftyIDX\includes\LoftyIDX;
use LoftyIDX\includes\common\LoftyIDXHouseHelper;
use LoftyIDX\includes\common\LoftyIDXListingDetailHelper;
use LoftyIDX\includes\common\LoftyIDXListingHelper;
use LoftyIDX\includes\common\LoftyIDXListingSeo;

defined('ABSPATH') || exit;

class LoftyIDXListingDetailPage extends LoftyIDXPage
{
  protected $metaTags = '';
  protected $sold = false;
  protected $data = [];
  protected $seoData = [];
  private static $metaTagsInjected = false;
  /** @var array 请求级房源详情缓存，键为 active|sold + listingId，见 fetchDetail() */
  private static $detailCache = [];

  public function __construct($template='', $options=[])
  {
        parent::__construct($template, $options);
        $this->loadCss('lofty-listing-detail-page', 'templates/style/listing-detail.css');
        $this->options = $options;
        $this->sold = $this->options['is_sold_page'] ?? false;
        $this->trackingPageKey = $this->sold ? 'sold_listing_detail' : 'listing_detail';
        $lofty_listing_id = get_query_var('lofty_listing_id');
        if (!empty($lofty_listing_id)) {
            // 仅 listing-detail / sold-listing-detail 携带 listingId，
            // wp-plugin-server addLeadAccessTracking 走 enrich preview 路径拼 timeline 卡片详情。
            $this->trackingExtras = [
                'listingId' => $lofty_listing_id,
                'isSold' => $this->sold ? 'true' : 'false',
            ];
        }
        $this->getListingDetail();
        $this->changePageTitle();
        $this->setupSeoFilters();

  }

  /**
   * 拉取房源详情，按 listingId + isSold 做请求级缓存。
   *
   * listing/detail 不在 LoftyIDXApiCache 白名单内（见 LoftyIDXApiCache::$cacheApi），
   * 没有任何跨请求缓存。LoftyIDXTemplateServiceProvider::template_load 需要在决定
   * HTTP 状态码时先判断房源是否存在，若不共用结果，每个详情页都会多打一次后端。
   *
   * @param bool $sold 是否 sold 详情页
   * @return array|false 后端响应；请求失败时 get_data 返回 false
   */
  public static function fetchDetail($sold = false)
  {
      $lofty_listing_id = get_query_var('lofty_listing_id');
      $cache_key = ($sold ? 'sold:' : 'active:') . $lofty_listing_id;
      if (array_key_exists($cache_key, self::$detailCache)) {
          return self::$detailCache[$cache_key];
      }

      $request_uri = isset($_SERVER['REQUEST_URI']) ? sanitize_url(wp_unslash($_SERVER['REQUEST_URI'])) : '';
      // template_include 阶段就会调用（见 LoftyIDXTemplateServiceProvider::resolve_status_code），
      // 早于模板里构造本类，因此不假定 proxy 一定已注册。
      $forwarder = LoftyIDX::get_instance()->services['proxy'] ?? null;
      if ($forwarder === null) {
          return false;
      }

      $data = $forwarder->get_data('listing/detail', [
          "listingId" =>  $lofty_listing_id,
          "uri" => $request_uri,
          "isSold" => $sold
      ]);

      self::$detailCache[$cache_key] = $data;
      return $data;
  }

  public function getListingDetail()
  {
      $data = self::fetchDetail($this->sold);
      // 上游失败时 get_data() 返回 false，错误响应里 data 还可能是字符串错误文案，
      // 两种情况 ?? [] 都兜不住（取到的是 null 以外的标量），直接喂给
      // buildSeoData(array $data) 就是 TypeError → 详情页 500。
      $detail = is_array($data) ? ($data['data'] ?? null) : null;
      $this->data = is_array($detail) ? $detail : [];
      $this->seoData = LoftyIDXListingSeo::buildSeoData($this->data, $this->sold);
      $this->title = $this->seoData['title'];
  }

  /**
   * SEO 插件对接统一在 LoftyIDXListingSeo；正常情况下已在 wp 动作提前注册，
   * 这里只是兜底（register 幂等）。
   */
  public function setupSeoFilters()
  {
      LoftyIDXListingSeo::register($this->seoData);

      // Always add our custom meta tags
      add_action('wp_head', [$this, 'addCustomMetaTags'], 1);
  }

  /**
   * Add meta tags intelligently - avoid conflicts with SEO plugins
   */
  public function addCustomMetaTags()
  {
      // prevent duplicate execution across multiple instances
      if (self::$metaTagsInjected) {
          return;
      }
      self::$metaTagsInjected = true;
      
      // Debug comment to confirm this method is called
      echo "<!-- LoftyIDX Custom Meta Tags Start -->\n";
      
      // Check if major SEO plugins are active
      $has_seo_plugin = defined('WPSEO_VERSION') || // Yoast SEO
                       defined('RANK_MATH_VERSION') || // RankMath
                       defined('AIOSEO_VERSION') || // All in One SEO
                       class_exists('SEOPressor');
      
      if (!empty($this->seoData)) {
          
          // Always add favicon (SEO plugins usually don't handle this)
          if (!empty($this->seoData['favicon'])) {
              echo '<link rel="icon" href="' . esc_url($this->seoData['favicon']) . '" type="image/x-icon">' . "\n";
              echo '<link rel="shortcut icon" href="' . esc_url($this->seoData['favicon']) . '" type="image/x-icon">' . "\n";
          }
          
          // Always process API-specific meta tags (these are unique to our plugin)
          $this->processApiMetaTags();
          
          // Only add basic meta tags if no SEO plugin is present AND no API meta tags were processed
          if (!$has_seo_plugin) {
              // Check if API meta tags already contain title/description to avoid duplication
              $page_info = $this->seoData['page_info'] ?? [];
              $api_meta_tag = $page_info['metaTag'] ?? $page_info['metaTagHtml'] ?? '';
              $has_api_meta = strpos($api_meta_tag, '<meta') !== false;
              
              if (!$has_api_meta) {
                  echo "<!-- No SEO plugin detected and no api meta tags, adding fallback meta tags -->\n";
                  
                  // Basic meta tags
                  if (!empty($this->seoData['description'])) {
                      echo '<meta name="description" content="' . esc_attr($this->seoData['description']) . '">' . "\n";
                  }
                  
                  if (!empty($this->seoData['keywords'])) {
                      echo '<meta name="keywords" content="' . esc_attr($this->seoData['keywords']) . '">' . "\n";
                  }
                  
                  // Open Graph meta tags
                  if (!empty($this->seoData['title'])) {
                      echo '<meta property="og:title" content="' . esc_attr($this->seoData['title']) . '">' . "\n";
                  }
                  if (!empty($this->seoData['description'])) {
                      echo '<meta property="og:description" content="' . esc_attr($this->seoData['description']) . '">' . "\n";
                  }
                  if (!empty($this->seoData['image'])) {
                      echo '<meta property="og:image" content="' . esc_url($this->seoData['image']) . '">' . "\n";
                  }
                  
                  echo '<meta property="og:type" content="website">' . "\n";
                  
                  // Twitter Card meta tags
                  echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
                  if (!empty($this->seoData['title'])) {
                      echo '<meta name="twitter:title" content="' . esc_attr($this->seoData['title']) . '">' . "\n";
                  }
                  if (!empty($this->seoData['description'])) {
                      echo '<meta name="twitter:description" content="' . esc_attr($this->seoData['description']) . '">' . "\n";
                  }
                  if (!empty($this->seoData['image'])) {
                      echo '<meta name="twitter:image" content="' . esc_url($this->seoData['image']) . '">' . "\n";
                  }
              } else {
                  echo "<!-- no seo plugin detected but API meta tags present, skipping fallback meta tags -->\n";
              }

              // canonical / og:url 不随 fallback 一起跳过：后端下发的 metaTag 模板实测只含
              // title / description / og:title / og:description，没有 canonical。若跟着上面
              // 的 $has_api_meta 分支一起 skip，页面就完全没有规范链接（AM-611808 item 1
              // 在未装 SEO 插件的站上的表现）。装了 SEO 插件时走 LoftyIDXListingSeo 的 filter，
              // 不会进到这里。
              $this->echoCanonicalTags($api_meta_tag);
          } else {
              echo "<!-- SEO plugin detected, using filters only -->\n";
          }
      }
      
      // Debug comment to confirm method completed
      echo "<!-- LoftyIDX Custom Meta Tags End -->\n";
  }
  
  /**
   * 输出 canonical 与 og:url，跳过后端 metaTag 里已经给过的那一个。
   *
   * 只在没有 SEO 插件时调用：有插件时由 LoftyIDXListingSeo 的 filter 接管，重复输出会让
   * 页面出现两个 canonical。
   *
   * @param string $api_meta_tag 后端下发的 metaTag 原文，用于判重
   */
  private function echoCanonicalTags($api_meta_tag)
  {
      if (empty($this->seoData['canonical'])) {
          return;
      }

      if (stripos($api_meta_tag, 'rel="canonical"') === false
          && stripos($api_meta_tag, "rel='canonical'") === false) {
          echo '<link rel="canonical" href="' . esc_url($this->seoData['canonical']) . '">' . "\n";
      }

      if (stripos($api_meta_tag, 'og:url') === false) {
          echo '<meta property="og:url" content="' . esc_url($this->seoData['canonical']) . '">' . "\n";
      }
  }

  /**
   * Process additional meta tags from API response
   */
  private function processApiMetaTags()
  {
      $page_info = $this->seoData['page_info'] ?? [];
      $meta_tag = $page_info['metaTag'] ?? $page_info['metaTagHtml'] ?? '';
      
      if (!empty($meta_tag)) {
          $seo_params = $this->seoData['seo_params'] ?? [];
          
          // Replace parameters in meta tags
          // The values are listing data (address, remarks ...), not markup: escape them for the
          // attribute they land in, and encode [ ] so filterMetaTags() does not run a shortcode
          // that a listing field happens to contain. See VRP-1746.
          // $end is tracked by hand: PREG_OFFSET_CAPTURE needs PHP 7.4 here, the plugin loads on 7.2.5.
          $end = 0;
          $processed_tags = preg_replace_callback('/\{([^}]+)}/', function ($matches) use ($seo_params, $meta_tag, &$end) {
              $start = strpos($meta_tag, $matches[0], $end);
              $end = $start + strlen($matches[0]);
              $value = $seo_params[$matches[1]] ?? null;
              if (!is_scalar($value)) {
                  return $matches[0];
              }
              $value = LoftyIDXListingSeo::formatMetaValue(
                  $matches[1],
                  (string) $value,
                  substr($meta_tag, 0, $start),
                  (string) substr($meta_tag, $end)
              );
              return str_replace(['[', ']'], ['&#91;', '&#93;'], esc_attr($value));
          }, $meta_tag);
          
          // Filter and output meta tags safely
          if (!empty($processed_tags)) {
              $filtered_tags = LoftyIDXListingHelper::filterMetaTags($processed_tags);
              foreach ($filtered_tags as $tag) {
                  if (!empty(trim($tag))) {
                      // Same allowlist as every other page (LoftyIDXPage::$allowedTags).
                      echo wp_kses($tag, $this->allowedTags) . "\n";
                  }
              }
          }
      }
  }

  /**
   * Runs wp_kses_post on the string values of a listing field group.
   */
  private static function kses_group_values($group)
  {
    if (!is_array($group) || !isset($group['fields']) || !is_array($group['fields'])) {
      return $group;
    }
    foreach ($group['fields'] as $key => $field) {
      if (is_array($field) && isset($field['value']) && is_string($field['value'])) {
        $group['fields'][$key]['value'] = wp_kses_post($field['value']);
      }
    }
    return $group;
  }

  /**
   * Only http(s) and protocol-relative links become the virtual tour button. Anything else
   * (javascript:, data:, the string "null" ...) hides the button.
   */
  private static function safe_link($link)
  {
    if (!is_string($link)) {
      return '';
    }
    $link = trim($link);
    return preg_match('#^(https?:)?//#i', $link) === 1 ? $link : '';
  }

  public function getContextData()
  {
    $mls_list = LoftyIDXListingHelper::get_mls_info();
    $first_groups = LoftyIDXListingDetailHelper::first_group($this->data);
    $other_groups = array_slice(isset($this->data["listingGroups"]) ? $this->data["listingGroups"] : [], 1);
    $original_info = isset($this->data['info']) ? $this->data['info'] : [];
    $info = LoftyIDXHouseHelper::format_house(isset($this->data['info']) ? $this->data['info'] : [], $mls_list);
            $mapCenter = [
            'lat' => isset($info['latitude']) ? $info['latitude'] : null,
            'lng' => isset($info['longitude']) ? $info['longitude'] : null
        ];
            $info['marketInfo'] = is_array($original_info) ? LoftyIDXListingDetailHelper::createTime($original_info, $mls_list) : null;
        $info['mlsInfo'] = LoftyIDXHouseHelper::get_provider_html(isset($original_info['mlsOrg']['template']) ? $original_info['mlsOrg']['template'] : null, $original_info);
        $info['bedInfo'] = LoftyIDXHouseHelper::get_bed_bath_sqft_text($original_info);
        // Field values and the description come from MLS feeds / agent input and are printed
        // with |raw, because they legitimately carry markup (<br>, <a>, <p> ...). wp_kses_post
        // keeps that markup and drops scripts and event handlers.
        $info['firstGroup'] = self::kses_group_values($first_groups);
        $info['otherGroup'] = is_array($other_groups) ? array_map([self::class, 'kses_group_values'], $other_groups) : $other_groups;
        $info['detailsDescribe'] = is_string($original_info['detailsDescribe'] ?? null)
            ? wp_kses_post($original_info['detailsDescribe'])
            : ($original_info['detailsDescribe'] ?? '');
        $info['tourLink'] = self::safe_link($original_info['link'] ?? '');
        $info['updateTimeLong'] = $original_info['updateTimeLong'] ?? 0;
        $info['mlsOrg'] = isset($original_info['mlsOrg']) ? $original_info['mlsOrg'] : [];
    $data['data']['info'] = $info;
    $isActiveMls = LoftyIDXHouseHelper::is_active_mls($original_info, $mls_list);

    // ssr data
    $json = wp_json_encode([
                  'listingId' => isset($info['id']) ? $info['id'] : null,
            'previewPictures' => isset($info['previewPictures']) ? $info['previewPictures'] : [],
      'sold'=> $this->sold,
      'mapCenter' => $mapCenter
    ]);

      return [
      'data' => $data['data'],
      'isActiveMls'=>$isActiveMls,
      'json_data'=> $json,
      'moduleId'=> $this->moduleId,
      'sold'=> $this->sold,
      'mls_list'=> $mls_list,
      'disclaimer_mls_list'=> LoftyIDXListingHelper::get_disclaimer_mls_info($mls_list)
    ];
  }
}
