<?php

namespace LoftyIDX\includes\extensions;

// use Twig\Extension\GlobalsInterface;
// use Twig\Extension\AbstractExtension;
// use Twig\Source;
use Twig\Environment;
use Twig\TwigFunction;

defined('ABSPATH') || exit;

class LoftyIDXTwigStyleExtension extends \Twig\Extension\AbstractExtension
{
  private $styles = [];
  private $handle_counter = 0;
  private $twig;

  public function __construct(Environment $twig)
  {
    $this->twig = $twig;

    // Remove WordPress's default style output
    remove_action('wp_head', 'wp_print_styles');

    // add_action('wp_head', [$this, 'renderStyles']);
  }

  public function getFunctions()
  {
    return [
      new TwigFunction('css', [$this, 'addStyle'], ['needs_context' => true, 'needs_environment' => true]),
      new TwigFunction('render_styles', [$this, 'renderStyles']),
      new TwigFunction('get_tpl_path', [$this, 'getTemplatePath'], ['needs_context' => true, 'needs_environment' => true]),
    ];
  }

  public function addStyle(Environment $env, $context, $path, $dependencies = [], $version = '', $media = 'all')
  {
    $templateName = $context['current_template'] ?? '';
    $templatePath = $this->getTemplatePath($env, $templateName);
    // error_log('Current template path: ' . $templatePath); // For debugging

    // Generate a unique handle for the style
    $handle = 'twig-style-' . ++$this->handle_counter;

    // handle final url based on $path
    $url='';
    if(str_starts_with($path, 'http')){
      $url=$path;
    } else if(str_starts_with($path, '/')){
      $url = LOFTY_IDX_URL . ltrim($path, '/');
    } else {
      // todo: not cover ../../page.css, use realpath to check
      $full_path = realpath(dirname($templatePath). '/' . ltrim($path, '/'));
      $basename=plugin_basename($full_path);
      $url= dirname(LOFTY_IDX_URL) . '/' . $basename;
    }

    // Register the style with WordPress
    wp_register_style($handle, $url, $dependencies, $version, $media);
    wp_enqueue_style($handle);

    // Store the handle for our custom output
    $this->styles[] = $handle;

    return '';
  }

  public function getTemplatePath(Environment $env, $templateName)
  {
    if (!empty($templateName)) {
      $sourceContext = $env->getLoader()->getSourceContext($templateName);
      return $sourceContext->getPath();
    }
    return '';
  }

  /**
   * @all whether output all styles
   */
  public function renderStyles($all = false)
  {
    global $wp_styles;

    // if ($all) {
    //   wp_head();
    //   // wp_footer();
    //   return;
    // }

    if (empty($this->styles)) {
      return;
    }

    $handles = array_filter($this->styles, function ($handle) use ($wp_styles) {
      return isset($wp_styles->registered[$handle]);
    });

    wp_print_styles($handles);

    // Clear the styles after rendering
    $this->styles = [];
  }
}
