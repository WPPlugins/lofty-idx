<?php

namespace LoftyIDX\includes\extensions;

defined('ABSPATH') || exit;

// extend twig custom functions
class LoftyIDXTwigFunctionExtension extends \Twig\Extension\AbstractExtension
{
    public function getFunctions()
    {
        return [
            new \Twig\TwigFunction('get_header', [$this, 'getHeader']),
            new \Twig\TwigFunction('get_footer', [$this, 'getFooter']),
            new \Twig\TwigFunction('wp_head', [$this, 'renderHead']),
            new \Twig\TwigFunction('static', [$this, 'getStaticUrl']),
        ];
    }

    public function getHeader()
    {
        return get_header();
    }

    public function getFooter()
    {
        return get_footer();
    }

    public function renderHead($meta_tag = '')
    {
        // if(!empty($meta_tag)){
        //     add_action('wp_head', function () use ($meta_tag) {
        //         return $meta_tag;
        //     });
        // }
        wp_head();
    }

    public function getStaticUrl($path = '')
    {
        if(str_starts_with($path, 'http')){
          return $path;
        }
        // don't prefix with ./..
        return LOFTY_IDX_URL . ltrim($path, '/');
    }
}