<?php

namespace LoftyIDX\includes\extensions;

// use Twig\Extension\GlobalsInterface;
// use Twig\Extension\AbstractExtension;
// use Twig\Source;
use Twig\Environment;
use Twig\TwigFunction;
use LoftyIDX\includes\LoftyIDXHelpers;

defined('ABSPATH') || exit;

class LoftyIDXTwigScriptExtension extends \Twig\Extension\AbstractExtension
{
  private $scripts = [];
  private $inline_scripts = [];
  private $handle_counter = 0;
  private $twig;

  public function __construct(Environment $twig)
  {
    $this->twig = $twig;

    // Remove WordPress's default scripts output
    remove_action('wp_head', 'wp_print_scripts');
  }

  public function getFunctions()
  {
    return [
      new TwigFunction('js', [$this, 'addScript'], ['needs_context' => true, 'needs_environment' => true]),
      new TwigFunction('vite_js', [$this, 'addViteScript'], ['needs_context' => true, 'needs_environment' => true]),
      new TwigFunction('inline_js', [$this, 'addInlineScript'], ['needs_context' => true, 'needs_environment' => true]),
      new TwigFunction('render_scripts', [$this, 'renderScripts']),
      new TwigFunction('get_tpl_path', [$this, 'getTemplatePath'], ['needs_context' => true, 'needs_environment' => true]),
    ];
  }

  public function get_vite_manifest()
  {
    static $manifest = null;

    if ($manifest === null) {
      $manifest_path = LOFTY_IDX_PATH . '/assets/.vite/manifest.json';

      global $wp_filesystem;
      if (empty($wp_filesystem)) {
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        WP_Filesystem();
      }

      if (!$wp_filesystem->exists($manifest_path)) {
        throw new \Exception('Vite manifest.json not found. Please run build first.');
      }

      $manifest_content=$wp_filesystem->get_contents($manifest_path);
      $manifest = json_decode($manifest_content, true);

      if ($manifest === null) {
        throw new \Exception('Vite manifest.json is invalid.');
      }
    }

    return $manifest;
  }

  // add type="module" script, for vite esm js
  public function addViteScript(Environment $env, $context, $path, $dependencies = [], $version = '', $args = ['strategy' => 'defer'])
  {
    $templateName = $context['current_template'] ?? '';
    $templatePath = $this->getTemplatePath($env, $templateName);
    // error_log('Current template path: ' . $templatePath); // For debugging

    // Generate a unique handle for the style
    $handle = 'twig-vite-' . ++$this->handle_counter;

    // check if dev mode
    $HTTP_HOST = isset($_SERVER['HTTP_HOST']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST'])) : "";
    $is_dev_mode = strpos($HTTP_HOST, '127.0.0.1') !== false || strpos($HTTP_HOST, 'localhost') !== false;

    if ($is_dev_mode) {
      // handle final url based on $path
      $url = esc_url(LoftyIDXHelpers::loftyVites($path));

      // Register the style with WordPress
      wp_register_script($handle, $url, $dependencies, $version, $args);
      wp_enqueue_script($handle);

      // vite js will auto inject related css/scss links

      add_filter('script_loader_tag',  function ($tag, $handle) {
        if (strpos($handle, 'vite') > -1) {  // The type="module" of the introduction of the VITE project need to be added
          return str_replace('<script', '<script type="module"', $tag);
        }
        return $tag;  // The original tag is returned, and other scripts are not modified
      }, 10, 2);

      // Store the handle for our custom output
      $this->scripts[] = $handle;
    } else {
      // production mode
      $manifest = $this->get_vite_manifest();
      // Get the manifest entry
      if (!isset($manifest[$path])) {
        throw new \Exception(esc_html("Entry {$path} not found in Vite manifest."));
      }
      // $manifest_data = $manifest[$path];

      $this->handleManifestPath($manifest, $path, $dependencies, $version, $args);
    }

    return '';
  }

  public function handleManifestPath($manifest=[], $path='', $dependencies = [], $version = '', $args = ['strategy' => 'defer'])
  {
    $manifest_data=$manifest[$path];

    $handle_prefix = 'twig-vite-';
    $handle=$handle_prefix . $manifest_data['file'];

    // import all chunk js files related chunk css files
    if(isset($manifest_data['imports']) && is_array($manifest_data['imports'])){
      // get chunk css files by imports js files
      foreach($manifest_data['imports'] as $chunk_js){
        if(isset($manifest[$chunk_js]) && isset($manifest[$chunk_js]['css']) 
        && is_array($manifest[$chunk_js]['css'])){
          $chunk_css=$manifest[$chunk_js]['css'];
          foreach($chunk_css as $css_file){
            wp_enqueue_style(
              $handle_prefix . $css_file,
              LOFTY_IDX_URL . 'assets/' . $css_file,
              [],
              $version
            );
          }
        }
      }
    }

    // Add CSS files from manifest
    if (isset($manifest_data['css']) && is_array($manifest_data['css'])) {
      foreach ($manifest_data['css'] as $css_file) {
        wp_enqueue_style(
          $handle_prefix . $css_file,
          LOFTY_IDX_URL . 'assets/' . $css_file,
          [],
          $version
        );
      }
    }

    // path entry js
    wp_register_script(
      $handle, 
      LOFTY_IDX_URL . 'assets/' . $manifest_data['file'],
      $dependencies, 
      $version, 
      $args
    );
    wp_enqueue_script($handle);

    add_filter('script_loader_tag',  function ($tag, $handle) {
      if (strpos($handle, 'vite') > -1) {
        return str_replace('<script', '<script type="module"', $tag);
      }
      return $tag;
    }, 10, 2);

    // handle dynamic imports
    if(isset($manifest_data['dynamicImports']) && is_array($manifest_data['dynamicImports'])){
      foreach($manifest_data['dynamicImports'] as $dynamic_path){
        $this->handleManifestPath($manifest, $dynamic_path, $dependencies, $version, $args);
      }
    }
  }

  public function addInlineScript(Environment $env, $context, $js)
  {
    $templateName = $context['current_template'] ?? '';
    $templatePath = $this->getTemplatePath($env, $templateName);
    // error_log('Current template path: ' . $templatePath); // For debugging

    // Generate a unique handle for the style
    $handle = 'twig-inline-script-' . ++$this->handle_counter;

    wp_add_inline_script($handle, $js);

    // wp_print_inline_script_tag($js);

    add_filter('script_loader_tag',  function ($tag, $handle) {
      if (strpos($handle, 'vite') > -1) {  // The type="module" of the introduction of the VITE project need to be added
        return str_replace('<script', '<script type="module" defer', $tag);
      }
      return $tag;  // The original tag is returned, and other scripts are not modified
    }, 100, 2);

    // Store the handle for our custom output
    $this->inline_scripts[$handle] = $js;

    return '';
  }

  public function addScript(Environment $env, $context, $path, $dependencies = [], $version = '', $args = ['strategy' => 'defer'])
  {
    $templateName = $context['current_template'] ?? '';
    $templatePath = $this->getTemplatePath($env, $templateName);
    // error_log('Current template path: ' . $templatePath); // For debugging

    // Generate a unique handle for the style
    $handle = 'twig-script-' . ++$this->handle_counter;

    // handle final url based on $path
    $url = '';
    if (str_starts_with($path, 'http')) {
      $url = $path;
    } else if (str_starts_with($path, '/')) {
      $url = LOFTY_IDX_URL . ltrim($path, '/');
    } else {
      // relative path, from current template file
      $full_path = realpath(dirname($templatePath) . '/' . ltrim($path, '/'));
      $basename = plugin_basename($full_path);
      $url = dirname(LOFTY_IDX_URL) . '/' . $basename;
    }

    // Register the style with WordPress
    wp_register_script($handle, $url, $dependencies, $version, $args);
    wp_enqueue_script($handle);

    // Store the handle for our custom output
    $this->scripts[] = $handle;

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
  public function renderScripts($all = false)
  {
    global $wp_scripts;

    // if ($all) {
    //   wp_head();
    //   // wp_footer();
    //   return;
    // }

    if (empty($this->scripts) && empty($this->inline_scripts)) {
      return;
    }

    $handles = array_filter($this->scripts, function ($handle) use ($wp_scripts) {
      return isset($wp_scripts->registered[$handle]);
    });

    wp_print_scripts($handles);

    // print inline scripts
    foreach ($this->inline_scripts as $handle => $js) {
      wp_print_inline_script_tag($js, ['defer'=> true]);
      // if(isset($wp_scripts->registered[$handle])){
      //   wp_print_inline_script_tag($js);
      // }
    }

    // Clear the scripts after rendering
    $this->scripts = [];
    $this->inline_scripts = [];
  }
}
