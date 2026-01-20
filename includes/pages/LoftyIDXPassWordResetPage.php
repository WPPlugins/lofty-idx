<?php

namespace LoftyIDX\includes\pages;
use LoftyIDX\includes\common\LoftyIDXListingHelper;
use LoftyIDX\includes\LoftyIDX;

defined('ABSPATH') || exit;

class LoftyIDXPassWordResetPage extends LoftyIDXPage
{
    protected $metaTags = '';
    public function __construct($template='', $options=[])
    {
        parent::__construct($template, $options);
        $this->getMetaTags();
        $this->changePageTitle();
        add_action('wp_head', [$this, 'injectMetaTags']);
        
    }
    public function getContextData() {
        return [
            
        ];
    }

    public function getSiteConfig()
    {
        $proxy = LoftyIDX::get_instance()->services['proxy'];
        $site_config = $proxy->get_data('/wp-plugin/admin/pwreset/init-info');
        if($site_config === false){
            return [];
        }
        return $site_config;
    }
    public function getMetaTags()
    {
        $siteConfig = $this->getSiteConfig();;
        if(isset($siteConfig['data']['pluginPage'])) {
            $tags = $siteConfig['data']['pluginPage']['metaTag'] ?? '';
            $seo_params = $siteConfig['data']['seoParamMap'] ?? [];
            $result = preg_replace_callback('/\{([^}]+)}/', function ($matches) use ($seo_params) {
                return $seo_params[$matches[1]] ?? $matches[0];
            }, $tags);
            $this->metaTags = implode(PHP_EOL, LoftyIDXListingHelper::filterMetaTags($result));
            $this->title = LoftyIDXListingHelper::filterTitle($result);
        }
    }
    public function injectMetaTags()
    {
        echo wp_kses($this->metaTags, $this->allowedTags);
    }
}