<?php

namespace LoftyIDX\includes\pages;

use LoftyIDX\includes\common\LoftyIDXListingHelper;
use LoftyIDX\includes\common\LoftyIDXHouseHelper;;

defined('ABSPATH') || exit;

class LoftyIDXFeatureListingPage extends LoftyIDXPage
{
    protected $siteConfig = []; // raw site config from api
    protected $metaTags = '';
    protected $siteInfo = [];
    protected $configInfo = [];
    protected $featureListingName = '';
    protected $isShortCode = false;

    public function __construct($template = '', $options = [])
    {
        parent::__construct($template, $options);
        $this->options = array_merge([
            'enable_header' => true,
            'enable_footer' => true
        ], $options);
        $this->isShortCode = isset($this->options['shortcode_config']);
        $this->getMetaTags();
        add_action('wp_head', [$this, 'injectMetaTags']);
    }

    public function getMetaTags()
    {
        $this->siteConfig = LoftyIDXListingHelper::getSiteConfigFeatureListing();
        if (!empty($this->siteConfig) && isset($this->siteConfig['data']) && isset($this->siteConfig['data']['pluginPage'])) {
            $this->siteInfo = $this->siteConfig['data']['pluginPage'];
            $this->configInfo = $this->siteConfig['data']['pageConfigMap'];
            // featureListingName use encoded listing filter params name, or fixed name
            $this->featureListingName = $this->siteConfig['data']['featureListingName'] ?? '';
             // handle seo params
            $tags = $this->isShortCode ? $this->options['shortcode_config']['meta'] : $this->siteInfo['metaTag'];
            $seo_params = $this->siteConfig['data']['seoParamMap'] ?? [];
            $result = preg_replace_callback('/\{([^}]+)}/', function ($matches) use ($seo_params) {
                return $seo_params[$matches[1]] ?? $matches[0];
            }, $tags);
            $this->metaTags = implode(PHP_EOL, LoftyIDXListingHelper::filterMetaTags($result));
        }
    }

    public function getContextData()
    {
        $is_compliance = LoftyIDXListingHelper::get_is_mls_compliance();
        $mls_list = LoftyIDXListingHelper::get_mls_info($is_compliance);
        $shortcode_config = $this->options['shortcode_config'] ?? [];
        $shortcode_class = isset($shortcode_config['layout']) ? 'lofty-is-shortcode' : '';
        $params = [
            'listingType' => 'featured-listing',
            'featureListingName' => $this->featureListingName,
            'page' => 1,
            'pageSize' => 10,
        ];

        $listingResult = LoftyIDXListingHelper::getActiveListing($params);
        if (isset($listingResult['listings']) && !empty($listingResult['listings'])) {
            foreach ($listingResult['listings'] as &$item) {
                LoftyIDXHouseHelper::format_house_card($item, $mls_list);
            }
        }

        $data = wp_json_encode([
            'mls_list' => array_column($mls_list, 'id'),
            'layout' => $shortcode_config['layout'] ?? $this->configInfo['featuredListingStyle'],
            'layoutConfig' => $shortcode_config['layout_config'] ?? $this->configInfo[$this->configInfo['featuredListingStyle']],
            'featureListingName' => $this->featureListingName,
            'shortcode_config'=> $shortcode_config,
            'shortcode_class' => $shortcode_class,
        ]);

        return [
            'moduleId' => $this->moduleId,
            'list' => $listingResult['listings'],
            'layout' => $shortcode_config['layout'] ?? $this->configInfo['featuredListingStyle'],
            'shortcode_class' => $shortcode_class,
            'data' => $data
        ];
    }

    public function injectMetaTags()
    {
        parent:: removeSiteTitle();
        echo wp_kses($this->metaTags, [
            'meta'=> ['name'=> [], 'content'=> [], 'itemprop'=>[], 'property'=>[]],
            'title' => [],
            'link'=> ['rel'=>[], 'type'=>[], 'href'=>[]]
        ]);
    }
}
