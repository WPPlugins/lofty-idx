<?php

namespace LoftyIDX\includes\pages;

use LoftyIDX\includes\common\LoftyIDXListingHelper;
use LoftyIDX\includes\common\LoftyIDXHouseHelper;;

use LoftyIDX\includes\LoftyIDXHelpers;

defined('ABSPATH') || exit;

class LoftyIDXFeatureListingPage extends LoftyIDXPage
{
    protected $siteConfig = []; // raw site config from api
    protected $metaTags = '';
    protected $siteInfo = [];
    protected $configInfo = [];
    protected $featureListingName = '';

    protected $layout = 'grid';

    public function __construct($template = '', $options = [])
    {
        parent::__construct($template, $options);
        $this->options = array_merge([
            'enable_header' => true,
            'enable_footer' => true
        ], $options);
        $this->parseSiteConfig();
    }

    public function parseSiteConfig()
    {
        $this->siteConfig = LoftyIDXListingHelper::getSiteConfigFeatureListing();
        if (!empty($this->siteConfig) && isset($this->siteConfig['data']) && isset($this->siteConfig['data']['pluginPage'])) {
            $this->siteInfo = $this->siteConfig['data']['pluginPage'];
            $this->configInfo = $this->siteConfig['data']['pageConfigMap'];
            // featureListingName use encoded listing filter params name, or fixed name
            $this->featureListingName = $this->options['shortcode_config']['listing_filters_name'] ?? $this->siteConfig['data']['featureListingName'] ?? '';
            $this->metaTags = implode(PHP_EOL, LoftyIDXListingHelper::filterMetaTags($this->siteInfo['metaTag'] ?? ''));
        }
    }

    public function getContextData()
    {
        $is_compliance = LoftyIDXListingHelper::get_is_mls_compliance();
        $mls_list = LoftyIDXListingHelper::get_mls_info($is_compliance);
        $shortcode_config = $this->options['shortcode_config'] ?? [];

        $params = [
            'listingType' => 'featured-listing',
            'featureListingName' => $this->featureListingName,
            'page' => 1,
            'pageSize' => 10,
        ];

        $listingResult = LoftyIDXListingHelper::getActiveListing($params);
        if (isset($listingResult['listings']) && !empty($listingResult['listings'])) {
            foreach ($listingResult['listings'] as &$item) {
                LoftyIDXHouseHelper::format_house_card($item);
            }
        }

        $data = wp_json_encode([
            'mls_list' => array_column($mls_list, 'id'),
            'layout' => $shortcode_config['layout'] ?? $this->configInfo['featuredListingStyle'],
            'layoutConfig' => $shortcode_config['layout_config'] ?? $this->configInfo[$this->configInfo['featuredListingStyle']],
            'featureListingName' => $this->featureListingName,
            // 'shortcode_config'=> $shortcode_config
        ]);

        return [
            'moduleId' => $this->moduleId,
            'list' => $listingResult['listings'],
            'data' => $data
        ];
    }

    public function injectMetaTags()
    {
        echo wp_kses($this->metaTags, ['meta' => ['name' => [], 'content' => []], 'title' => []]);
    }
}
