<?php

namespace LoftyIDX\includes\pages;

defined('ABSPATH') || exit;

class LoftyIDXMarketReportPage extends LoftyIDXPage
{
    public function __construct($template = '', $options = []) {
        parent::__construct($template, $options);
        $this->options = array_merge([
            'enable_header' => true,
            'enable_footer' => true
        ], $options);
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
}
