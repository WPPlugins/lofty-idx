<?php
namespace LoftyIDX\includes\pages;

use LoftyIDX\includes\LoftyIDXFacades;

defined('ABSPATH') || exit;

abstract class LoftyIDXPage
{
  protected $template = ''; // entry template path

  protected $moduleId = ''; // module id to inject vue components

  protected $options=[];  // page options

  public function __construct($template='', $options=[])
  {
    $this->template=$template;
    // $this->moduleId=$moduleId ?: 'module'.random_int(1, 99999);
    $this->moduleId='module'.random_int(1, 99999);
    $this->options=$options;
  }

  public function getContextData()
  {
    return [];
  }

  public function render($return_output=false)
  {
    if(!$return_output){
      if(method_exists($this, 'beforeRender')){
        call_user_func([$this, 'beforeRender'], []);
      }

      if (isset($this->options['enable_header']) && $this->options['enable_header'] === true) {
        // render wp built-in header
        get_header();
        // trigger wp_head action, custom styles/scripts can be insert into page
        wp_head();
      }
  
      LoftyIDXFacades::view($this->template, $this->getContextData());
  
      if(isset($this->options['enable_footer']) && $this->options['enable_footer'] === true){
        // render wp built-in footer
        get_footer();
      }
  
      if(method_exists($this, 'afterRender')){
        call_user_func([$this, 'afterRender'], []);
      }
    } else {
      // when return output, should enable output buffer, which used in shortcode
      ob_start();
      $output = LoftyIDXFacades::view($this->template, $this->getContextData(), true);

      ob_end_clean();
      return $output;
    }
  }
}