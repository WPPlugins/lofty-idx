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

  /**
   * 当前请求的自指向 canonical URL。
   *
   * 只取 path 并丢弃 query / fragment：翻页、埋点参数等不应产生多个 canonical。
   *
   * 尾斜杠原样保留，不做增删。WordPress 会按 permalink 设置把非规范形式 301 到
   * 规范形式（实测 /listing-detail/x/y 301 到 /listing-detail/x/y/），所以能渲染出
   * 页面的请求，其 path 本身就已经是规范 URL；反过来若在这里 rtrim 掉尾斜杠，
   * canonical 会指向一个仍会 301 的地址，属 SEO 反模式。
   *
   * scheme + host 取自 home_url()，path 直接用请求原样的 path，不能写成
   * home_url($path)：WordPress 装在子目录时 home_url() 自带该子目录，而 REQUEST_URI
   * 的 path 里也已包含它，拼起来会变成 /sub/sub/listing-detail/...。
   *
   * @return string 绝对 URL；无法解析时返回空串（调用方会保持插件原有行为）
   */
  public static function buildSelfCanonical()
  {
      $request_uri = isset($_SERVER['REQUEST_URI']) ? sanitize_url(wp_unslash($_SERVER['REQUEST_URI'])) : '';
      if (empty($request_uri)) {
          return '';
      }

      $path = wp_parse_url($request_uri, PHP_URL_PATH);
      if (empty($path)) {
          return '';
      }

      $home = wp_parse_url(home_url());
      if (empty($home['scheme']) || empty($home['host'])) {
          return '';
      }

      $origin = $home['scheme'] . '://' . $home['host'];
      if (!empty($home['port'])) {
          $origin .= ':' . $home['port'];
      }

      return $origin . $path;
  }

  public function getListingDetail()
  {
      $data = self::fetchDetail($this->sold);
      $this->data = $data['data'] ?? [];
      
      // Extract SEO data for filters from API response
      $page_info = isset($this->data['pluginPage']) ? $this->data['pluginPage'] : [];
      $seo_params = isset($this->data['seoParamMap']) ? $this->data['seoParamMap'] : [];
      
      $defaultTitle = ($this->data['info']['streetAddress'] ?? '').' '.($this->data['info']['cityAddress'] ?? '');
      if(!$this->sold) {
          $defaultTitle = 'Homes for sale - '.$defaultTitle;
      }
      
      // Store comprehensive SEO data for use in filters
      $this->seoData = [
          'title' => $seo_params['og:title'] ?? $seo_params['title'] ?? $defaultTitle,
          'description' => $seo_params['og:description'] ?? $seo_params['description'] ?? '',
          'image' => $seo_params['og:image'] ?? '',
          'favicon' => $seo_params['favicon'] ?? '',
          // 后端 seoParamMap 目前不下发 canonical（word-press-plugin 全仓无该字段），
          // 因此在取值源头一次性兜底为自指向 URL；后端将来补下发时自动优先采用其值。
          'canonical' => !empty($seo_params['canonical'])
              ? $seo_params['canonical']
              : self::buildSelfCanonical(),
          'keywords' => $seo_params['keywords'] ?? '',
          'page_info' => $page_info, // Store full page info for additional meta extraction
          'seo_params' => $seo_params // Store all seo params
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
      
      // Common SEO plugin filters (Yoast SEO)
      add_filter('wpseo_title', [$this, 'filterSeoTitle'], 10, 1);
      add_filter('wpseo_metadesc', [$this, 'filterSeoDescription'], 10, 1);
      add_filter('wpseo_opengraph_title', [$this, 'filterSeoTitle'], 10, 1);
      add_filter('wpseo_opengraph_desc', [$this, 'filterSeoDescription'], 10, 1);
      add_filter('wpseo_opengraph_image', [$this, 'filterSeoImage'], 10, 1);
      add_filter('wpseo_canonical', [$this, 'filterSeoCanonical'], 10, 1);
      add_filter('wpseo_opengraph_url', [$this, 'filterSeoCanonical'], 10, 1);
      
      // RankMath SEO plugin filters
      add_filter('rank_math/frontend/title', [$this, 'filterSeoTitle'], 10, 1);
      add_filter('rank_math/frontend/description', [$this, 'filterSeoDescription'], 10, 1);
      add_filter('rank_math/opengraph/facebook/og_title', [$this, 'filterSeoTitle'], 10, 1);
      add_filter('rank_math/opengraph/facebook/og_description', [$this, 'filterSeoDescription'], 10, 1);
      add_filter('rank_math/opengraph/facebook/og_image', [$this, 'filterSeoImage'], 10, 1);
      add_filter('rank_math/frontend/canonical', [$this, 'filterSeoCanonical'], 10, 1);
      add_filter('rank_math/opengraph/facebook/og_url', [$this, 'filterSeoCanonical'], 10, 1);
      
      // All in One SEO plugin filters
      add_filter('aioseo_title', [$this, 'filterSeoTitle'], 10, 1);
      add_filter('aioseo_description', [$this, 'filterSeoDescription'], 10, 1);
      add_filter('aioseo_facebook_title', [$this, 'filterSeoTitle'], 10, 1);
      add_filter('aioseo_facebook_description', [$this, 'filterSeoDescription'], 10, 1);
      add_filter('aioseo_canonical_url', [$this, 'filterSeoCanonical'], 10, 1);
      
      // Always add our custom meta tags
      add_action('wp_head', [$this, 'addCustomMetaTags'], 1);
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
   * 覆盖 SEO 插件为虚拟路由算出的 canonical / og:url。
   *
   * 插件的 listing / sold-listing 详情是虚拟路由，没有对应的 WP 文章，Yoast 等
   * 会退回 posts page（典型为 /blog/），使所有房源指向同一个 URL。seoData['canonical']
   * 已在 getListingDetail() 里兜底为自指向 URL，此处仅在其为空时保持插件默认值不变。
   */
  public function filterSeoCanonical($canonical)
  {
      if (!empty($this->seoData['canonical'])) {
          return $this->seoData['canonical'];
      }
      return $canonical;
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
              // 在未装 SEO 插件的站上的表现）。装了 SEO 插件时走 filterSeoCanonical，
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
   * 只在没有 SEO 插件时调用：有插件时由 filterSeoCanonical 接管，重复输出会让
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
          $processed_tags = preg_replace_callback('/\{([^}]+)}/', function ($matches) use ($seo_params) {
              return $seo_params[$matches[1]] ?? $matches[0];
          }, $meta_tag);
          
          // Filter and output meta tags safely
          if (!empty($processed_tags)) {
              $filtered_tags = LoftyIDXListingHelper::filterMetaTags($processed_tags);
              foreach ($filtered_tags as $tag) {
                  if (!empty(trim($tag))) {
                      echo $tag . "\n";
                  }
              }
          }
      }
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
        $info['firstGroup'] = $first_groups;
        $info['otherGroup'] = $other_groups;
        $info['detailsDescribe'] = $original_info['detailsDescribe'] ?? '';
        $info['tourLink'] = $original_info['link'] ?? '';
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
      'mls_list'=> $mls_list
    ];
  }
}
