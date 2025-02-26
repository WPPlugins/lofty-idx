<?php

namespace LoftyIDX\includes\pages;

use LoftyIDX\includes\LoftyIDX;

defined('ABSPATH') || exit;

class LoftyIDXHomeValuationPage extends LoftyIDXPage
{
    protected $proxy = null;

    public function __construct($template = '', $options = []) {
        parent::__construct($template, $options);
        $this->options = array_merge([
            'enable_header' => true,
            'enable_footer' => true
        ], $options);
        $this->proxy = LoftyIDX::get_instance()->services['proxy'];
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

    public function injectMetaTags(){
    }
}
