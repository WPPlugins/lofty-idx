<?php
namespace LoftyIDX\includes\pages;

use LoftyIDX\includes\LoftyIDXFacades;
use LoftyIDX\includes\common\LoftyIDXCustomizationHelper;

defined('ABSPATH') || exit;

abstract class LoftyIDXPage
{
  protected $isLogin = false;

  protected $template = ''; // entry template path

  protected $moduleId = ''; // module id to inject frontend components
  protected $options = [];  // page options
  protected $customizationHelper = null;
  protected $allowedTags = [
      'meta'=> ['name'=> [], 'content'=> [], 'itemprop'=>[], 'property'=>[]],
      'title' => [],
      'link'=> ['rel'=>[], 'type'=>[], 'href'=>[]]
  ];

  public function __construct($template='', $options=[])
  {
    $this->isLogin = isset($_COOKIE['lofty_idx_lead_id']);
    $this->template = $template;
    $this->moduleId = 'module'.random_int(1, 99999);
    $this->options = $options;
    $this->customizationHelper = new LoftyIDXCustomizationHelper();
    $this->injectCommonCss();
    $this->handleCustomization();
  }

  public function getContextData()
  {
    return [];
  }

  public function injectCommonCss()
  {
     // 确保只在非管理员页面加载
     if (is_admin()) return;

     add_action('wp_enqueue_scripts', function() {
        $this->loadCssFile([
          'css_path' => LOFTY_IDX_PATH . 'templates/style/common.css',
          'css_url' => LOFTY_IDX_URL . 'templates/style/common.css',
          'css_handle' => 'lofty-common'
        ]);

        $this->loadCssFile([
          'css_path' => LOFTY_IDX_PATH . 'templates/style/iconfont.css',
          'css_url' => LOFTY_IDX_URL . 'templates/style/iconfont.css',
          'css_handle' => 'lofty-iconfont'
        ]);
     });
  }

  public function loadCssFile(array $css_info)
  {
    $css_path = $css_info['css_path'];
    $css_url = $css_info['css_url'];
    $css_handle = $css_info['css_handle'];
    // CSS 文件路径验证
    if (!file_exists($css_path)) {
        error_log('Common CSS file not found: ' . $css_path);
        return;
    }

    // 生成版本号（开发环境用时间戳，生产环境用文件修改时间）
    $version = defined('LOFTY_DEBUG') && LOFTY_DEBUG ? 
              time() : 
              filemtime($css_path);

    // 注册并排队样式
    wp_register_style(
        $css_handle,                // 唯一句柄
        $css_url, // 文件 URL
        [],                                 // 无依赖
        $version,                           // 版本控制
        'all'                               // 媒体类型
    );
    
    wp_enqueue_style($css_handle);
  }

  public function render()
  {
      $ctx_data = $this->getContextData();
      get_header();
      LoftyIDXFacades::view($this->template, $ctx_data);
      get_footer();
  }

  public function renderShortCode()
  {
      ob_start();
      $output = LoftyIDXFacades::view($this->template, $this->getContextData(), true);
      ob_end_clean();
      return $output;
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

    // inject custom html, move to functions.php
    // $this->customizationHelper->injectCustomHtml($data);
  }

  public function removeSiteTitle()
  {
      echo '<script type="text/javascript">
                 const titles = document.querySelectorAll("title");
                    Array.from(titles).forEach(titleTag => {
                    if (titleTag && titleTag.textContent.trim() === "") {
                        titleTag.remove();
                    }
                })
            </script>';
        }
}