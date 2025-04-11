<?php

namespace LoftyIDX\includes\pages;

use LoftyIDX\includes\LoftyIDX;
use LoftyIDX\includes\common\LoftyIDXListingHelper;

defined('ABSPATH') || exit;

class LoftyIDXMarketReportPage extends LoftyIDXPage
{
    protected $proxy = null;

    public function __construct($template = '', $options = []) {
        parent::__construct($template, $options);
        $this->options = array_merge([
            'enable_header' => true,
            'enable_footer' => true
        ], $options);
        $this->proxy = LoftyIDX::get_instance()->services['proxy'];
        add_action('wp_head', [$this, 'injectMetaTags']);
    }

    public function getContextData()
    {
        $shortcode_config = $this->options['shortcode_config'] ?? [];
        return [
            'moduleId' => $this->moduleId,
            'config' => $shortcode_config,
            'data' => wp_json_encode($shortcode_config)
        ];
    }

    public function injectMetaTags()
    {
        $resp=$this->proxy->get_data('/wp-plugin/seo/original-param');
        $common_values=[];

        if($resp !== false){
            $seo_params=$resp['data'];
            $common_values=$seo_params['commonNonPageParamMap'] ?? [];
        }
        // extract all param names, replace
        $config=$this->options['shortcode_config'];
        $title=$config['title'] ?? '';
        $location=$config['location'] ?? '';
        $meta=$config['meta'] ?? '';
        $valueMap=array_merge($common_values, [
            "Market Report Title"=> $title,
            "Market Report Location"=> $location
        ]);
        $result = preg_replace_callback('/\{([^}]+)}/', function($matches) use ($valueMap) {
            return $valueMap[$matches[1]] ?? $matches[0];
        }, $meta);
        $meta_tags = implode(PHP_EOL, LoftyIDXListingHelper::filterMetaTags($result));
        parent:: removeSiteTitle();
        echo wp_kses($meta_tags, [
            'meta'=> ['name'=> [], 'content'=> [], 'itemprop'=>[], 'property'=>[]],
            'title'=> [],
            'link'=> ['rel'=>[], 'type'=>[], 'href'=>[]]
        ]);
    }
}
