<?php
namespace LoftyIDX\includes\pages;

use LoftyIDX\includes\LoftyIDXFacades;
use LoftyIDX\includes\LoftyIDXHelpers;
use LoftyIDX\includes\common\LoftyIDXBlockTheme;
use LoftyIDX\includes\common\LoftyIDXCustomizationHelper;

defined('ABSPATH') || exit;

abstract class LoftyIDXPage
{
  protected $isLogin = false;
  protected $template = ''; // entry template path
  protected $moduleId = ''; // module id to inject frontend components
  protected $options = [];  // page options
  protected $customizationHelper = null;
  protected $title = null;
  protected static $injectedMetaTags = [];
  /**
   * PV 像素 trackingpagekey，子类 parent::__construct 后设置（如 listing_detail、search、profile）。
   * 留空则不注入像素（如 pwreset、quick-search widget 等不需要 PV 上报的页面）。
   */
  protected $trackingPageKey = '';
  /**
   * PV 像素附加参数（如 listingId/isSold），子类构造里按需设置。
   */
  protected $trackingExtras = [];
  protected static $pvPixelInjected = false;
  protected $allowedTags = [
      'meta'=> ['name'=> [], 'content'=> [], 'itemprop'=>[], 'property'=>[]],
      'title' => [],
      'link'=> ['rel'=>[], 'type'=>[], 'href'=>[]]
  ];

  public function __construct($template='', $options=[])
  {
    $this->isLogin = LoftyIDXHelpers::is_lead_logged_in();
    $this->template = $template;
    $this->moduleId = 'module'.random_int(1, 99999);
    $this->options = $options;
    $this->customizationHelper = new LoftyIDXCustomizationHelper();
    $this->loadCss('lofty-common', 'templates/style/common.css');
    $this->loadCss('lofty-iconfont', 'templates/style/iconfont.css');
    $this->handleCustomization();
    // PV 像素：所有页面通用，wp_head 阶段输出 <script>(new Image()).src=...</script>
    // 触发 lofty_idx_pv → wp-plugin-server /wp-plugin/tracking/page-view → addLeadAccessTracking
    // 写 lead_action_tracking 表，绕开业务接口的 PHP cache（AM-584538）。
    add_action('wp_head', [$this, 'injectPvTrackingPixel'], 2);
  }

  /**
   * 通用 PV 像素注入：所有继承 LoftyIDXPage 的页面（listing/sold-listing/detail/profile/market-report/
   * home-valuation/featured-listing）共用一套上报链路。
   * 子类只需在 parent::__construct 之后设置 $this->trackingPageKey 即可启用。
   * listingId 等额外参数通过 $this->trackingExtras 提供（仅 listing-detail 子类需要）。
   */
  public function injectPvTrackingPixel()
  {
      if (empty($this->trackingPageKey) || self::$pvPixelInjected) {
          return;
      }
      // 多 widget / shortcode 实例情况下避免重复注入像素（防止 N 倍上报）
      self::$pvPixelInjected = true;
      $params = array_merge([
          'action' => 'lofty_idx_pv',
          'path' => '/wp-plugin/tracking/page-view',
          'trackingpagekey' => $this->trackingPageKey,
      ], $this->trackingExtras);
      $base_url_with_params = admin_url('admin-ajax.php') . '?' . http_build_query($params);
      $base_url_json = wp_json_encode($base_url_with_params);
      // pageUrl 走 JS 端 window.location.href，浏览器真实 URL（含 SPA 路由/query/hash）。
      // referrer=document.referrer（AI/搜索/社交平台跳转来源，供 traffic-report 分类；像素自身
      // 的 Referer 头是本站页面，拿不到外部来源）；utm_source 从当前 URL query 提取透传，
      // 让邮件/AI 等 utm 渠道在 referrer 丢失时仍可归类。
      echo '<script>(function(){try{'
          . 'var us=(new URLSearchParams(window.location.search)).get("utm_source")||"";'
          . '(new Image()).src=' . $base_url_json
          . '+"&pageUrl="+encodeURIComponent(window.location.href)'
          . '+"&referrer="+encodeURIComponent(document.referrer||"")'
          . '+"&utm_source="+encodeURIComponent(us)'
          . '+"&_="+Date.now();}catch(e){}})();</script>' . "\n";
  }

  public function getContextData()
  {
    return [];
  }

  public static function loadCss($name, $path)
  {
      add_action('wp_enqueue_scripts', function() use ($name, $path) {
          wp_enqueue_style(
              $name,
              LOFTY_IDX_URL . $path,
              [],
              LOFTY_IDX_VERSION,
              'all'
          );
      });
  }

  public function render()
  {
      $ctx_data = $this->getContextData();
      if (LoftyIDXBlockTheme::should_use_template_parts()) {
          $this->renderWithBlockTheme($ctx_data);
          return;
      }
      get_header();
      LoftyIDXFacades::view($this->template, $ctx_data);
      get_footer();
  }

  /**
   * block theme 下输出整页，结构与 core 的 template-canvas.php 保持一致
   */
  private function renderWithBlockTheme($ctx_data)
  {
      // 必须先于 wp_head() 渲染，区块样式和脚本才能进入 <head>
      $header = LoftyIDXBlockTheme::render_template_part('header');
      $footer = LoftyIDXBlockTheme::render_template_part('footer');
      ?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo('charset'); ?>" />
  <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="wp-site-blocks">
<?php
      echo $header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- do_blocks() 输出
      echo '<main>';
      LoftyIDXFacades::view($this->template, $ctx_data);
      echo '</main>';
      echo $footer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- do_blocks() 输出
?>
</div>
<?php wp_footer(); ?>
</body>
</html>
<?php
  }

  public function renderShortCode()
  {
      ob_start();
      $output = LoftyIDXFacades::view($this->template, $this->getContextData(), true);
      ob_end_clean();
      return $output;
  }

  public function changePageTitle()
  {
      if ($this->title !== null) {
          // WordPress prints a pre_get_document_title result as is, so escape it here.
          // esc_html() leaves existing entities alone, titles that already carry &amp; stay
          // the same. See VRP-1746.
          add_filter('pre_get_document_title', function () {
              return esc_html($this->title);
          });
          add_filter('wp_title', function () {
              return esc_html($this->title);
          }, 10, 2);

      }
  }
  
  /**
   * prevent duplicate meta tag injection across multiple page instances
   */
  protected function preventDuplicateMetaInjection($instanceKey = '')
  {
      $key = get_class($this) . $instanceKey;
      if (isset(self::$injectedMetaTags[$key])) {
          return false; // already injected
      }
      self::$injectedMetaTags[$key] = true;
      return true; // first time injection
  }
  
  /**
   * generic meta tag injection method with duplicate prevention
   */
  public function injectMetaTags()
  {
      if (!$this->preventDuplicateMetaInjection()) {
          return; // skip if already injected
      }
      
      if (property_exists($this, 'metaTags') && !empty($this->metaTags)) {
          echo wp_kses($this->metaTags, $this->allowedTags);
      }
  }

  public function handleCustomization()
  {
    if(is_admin()){
      return;
    }
    // only apply to all frontend pages
    $data = LoftyIDXCustomizationHelper::getCustomData();

    // inject custom css/js
    add_action('wp_head', function () use ($data){
      $this->customizationHelper->injectCustomCss($data);
      $this->customizationHelper->injectCustomHead($data);
    }, 500);

    add_action('wp_footer', function () use ($data){
          $this->customizationHelper->injectCustomJs($data);
    }, 500);

  }

}