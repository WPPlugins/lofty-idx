<?php

namespace LoftyIDX\includes\common;

use LoftyIDX\includes\LoftyIDX;
use LoftyIDX\includes\common\LoftyIDXHouseHelper;
use LoftyIDX\includes\LoftyIDXHelpers;
use LoftyIDX\includes\LoftyIDXFacades;

defined('ABSPATH') || exit;

class LoftyIDXListingHelper
{
    public static function mergeSearchOptions($options, $params)
    {
        $options = array_merge($options, $params);
        if (isset($params["condition"])) {
            $options["condition"] = urlencode(stripslashes($params["condition"]));
        }
        if (isset($params["timeline"]) && $params["timeline"] === true) {
            $options["timeline"] = true;
        }

        if (isset($params["uiConfig"])) {
            $options["uiConfig"] =  urlencode(stripslashes($params["uiConfig"]));
        }

        if (isset($params['mlsOrgId']) && $params['complianceCheck'] === true) {
            $options['mlsOrgId'] = $params['mlsOrgId'];
            $options['complianceCheck'] = $params['complianceCheck'];
        }

        return $options;
    }

    public static function getActiveListing($params = null, $extra_params=null)
    {
        $forwarder = LoftyIDX::get_instance()->services['proxy'];
        $options = [];
        if (empty($params)) {
            $params = LoftyIDXHelpers::get_request_param();
        }
        // append extra params, e.g shortcodes params
        if(!empty($extra_params)){
            $options=array_merge($options, $extra_params);
        }
        $options = self::mergeSearchOptions($options, $params);
        $listing = $forwarder->get_data(
            'search/realTimeListings',
            $options
        );
        return $listing;
    }

    public static function getSoldListing($params = null, $extra_params=null)
    {
        $forwarder = LoftyIDX::get_instance()->services['proxy'];

        if (empty($params)) {
            $params = LoftyIDXHelpers::get_request_param();
        }
        $options = [
            'listingType' => 'sold-listing',
        ];
        if(!empty($extra_params)){
            $options=array_merge($options, $extra_params);
        }
        $options = self::mergeSearchOptions($options, $params);
        $listing = $forwarder->get_data(
            'search/realTimeListings',
            $options
        );
        return $listing;
    }

    public static function getSaveSearchTags($params = null, $extra_params=null)
    {
        $forwarder = LoftyIDX::get_instance()->services['proxy'];

        if (empty($params)) {
            $params = LoftyIDXHelpers::get_request_param();
        }
        $options = [];
        if(!empty($extra_params)){
            $options=array_merge($options, $extra_params);
        }
        $options = self::mergeSearchOptions($options, $params);
        $result = $forwarder->get_data(
            'save-search/tags',
            $options
        );
        return $result;
    }

    public static function render_listing_empty()
    {
        return LoftyIDXFacades::view('module/empty-listing', [], true);
    }

    public static function render_listing_list($listing, $mls_list, $sold_listing = false)
    {
        $html  = '';
        if (isset($listing['listings']) && count($listing['listings']) > 0) {
            foreach ($listing["listings"] as $item) {
                LoftyIDXHouseHelper::format_house_card($item, $mls_list);
                $html .= LoftyIDXFacades::view('module/md_house_card/index.html', ['house'=> $item], true);
            }
            return $html;
        }
        return self::render_listing_empty();
    }

    public static function getBaseUrl($url)
    {
        $parts = explode("/", $url);
        return array_pop($parts);
    }

    public static function get_is_mls_compliance()
    {
        $params = LoftyIDXHelpers::get_request_param();
        return isset($params['complianceCheck']) && $params['complianceCheck'] === true && isset($params['mlsOrgId']);
    }

    public static function get_mls_info($complianceCheck = false)
    {
        $mlsId = '';
        if ($complianceCheck) {
            $params = LoftyIDXHelpers::get_request_param();
            if ($params['complianceCheck'] === true && isset($params['mlsOrgId'])) {
                $mlsId = $params['mlsOrgId'];
            }
        }
        $forwarder = LoftyIDX::get_instance()->services['proxy'];
        if (empty($mlsId)) {
            $mls = $forwarder->get_data(
                'listing/mls-info',
                []
            );
            return empty($mls['data']) ? [] : $mls['data'];
        }

        $mls = $forwarder->get_data(
            'listing/mls-info/' . $mlsId,
            []
        );
        return empty($mls['data']) ? [] : [$mls['data']];
    }

    public static function getSiteConfig($is_sold=false)
    {
        $proxy = LoftyIDX::get_instance()->services['proxy'];
        if($is_sold){
            $site_config=$proxy->get_data('/wp-plugin/admin/sold-listing/init-info');
        } else {
            $site_config=$proxy->get_data('/wp-plugin/admin/listing-search/searchCondition/init-info');
        }
        if($site_config === false){
            return [];
        }
        return $site_config;
    }

    public static function getUserVowStatus()
    {
        $proxy = LoftyIDX::get_instance()->services['proxy'];
        $data = $proxy->get_data('/wp-plugin/save-data/common-info');
        if(isset($data['data']['leadUser'])) {
            return $data['data']['leadUser']['vowListingStatus'];
        } else {
            return false;
        }
    }

    public static function getSiteConfigFeatureListing()
    {
        $proxy = LoftyIDX::get_instance()->services['proxy'];
        $site_config = $proxy->get_data('/wp-plugin/admin/featured-listing/init-info');

        if($site_config === false){
            return [];
        }
        return $site_config;
    }

    public static function filterMetaTags($tags = '')
    {
        $strippedTags = strip_tags($tags, '<title><meta><link>');
        $pattern = '/<(title)>([^<]*)<\/title>|<(meta)\s+([^>]+)(\s*\/)?>|<(link)\s+([^>]+)(\s*\/)?>/is';
        // Perform regex matching
        preg_match_all($pattern, $strippedTags, $matches, PREG_SET_ORDER);
        // $extractedTags = [];
        $finalTags = [];
        foreach ($matches as $match) {
            if (!empty($match[1]) && !empty($match[2]) && in_array("title", $match)) {
                // Title tag
                $titleTag = '<title>' . trim($match[2]) . '</title>';
                $finalTags[] = $titleTag;
            } elseif (!empty($match[3]) && in_array("meta", $match)) {
                // Meta tag - parse attributes
                // Parse attributes within the meta tag
                preg_match_all('/(\w+)=[\'"]([^\'"]*)[\'"]/', $match[4], $attrMatches, PREG_SET_ORDER);
                $attributePairs = [];
                foreach ($attrMatches as $attr) {
                    $attributePairs[] = sprintf('%s="%s"', $attr[1], htmlspecialchars($attr[2]));
                }
                // Construct full meta tag
                $metaTag = '<meta ' . implode(' ', $attributePairs) . ' />';
                $finalTags[] = $metaTag;
            } elseif (in_array("link", $match)) {
                $linkTag = $match[0];
                $finalTags[] = $linkTag;
            }
        }

        return $finalTags;
    }
}
