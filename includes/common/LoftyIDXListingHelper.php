<?php

namespace LoftyIDX\includes\common;

use LoftyIDX\includes\LoftyIDX;
use LoftyIDX\includes\LoftyIDXRouter;
use LoftyIDX\includes\common\LoftyIDXHouseHelper;
use LoftyIDX\includes\LoftyIDXHelpers;

defined('ABSPATH') || exit;

class LoftyIDXListingHelper
{
    const CDN_LISTING_EMPTY_IMG = LOFTY_IDX_URL . 'public/img/empty-listing-alpha.png';

    const CDN_EMPTY_HOUSE_CARD_IMG = LOFTY_IDX_URL . 'public/img/empty-listing.png';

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

    public static function render_listing_empty()
    {
        return  '<div class="lofty-empty-status">
        <i class="lofty_iconfont icon-house_02 no-listing-icon"></i>
        <p class="lofty-empty-status-text">No Listing Found</p>
      </div>';
    }

    public static function render_listing_list($listing, $mls_list, $sold_listing = false)
    {
        $html  = '';
        if (isset($listing['listings']) && count($listing['listings']) > 0) {
            foreach ($listing["listings"] as $item) {
                $html =  $html  . self::render_house_card($item, $sold_listing, $mls_list);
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

    public static function render_house_card($item, $sold_listing = false, $mls_list = [])
    {
        $info = LoftyIDXHouseHelper::format_house($item, $mls_list);
        extract($info);
        $preview = LoftyIDXHouseHelper::modify_img_src($preview);
        $previewImg = function () use ($preview, $address) {
            if ($preview) {
                // check if image is from wp media library
                $attachment_id = attachment_url_to_postid($preview);
                if($attachment_id){
                    return wp_get_attachment_image($attachment_id, 'medium', false, [
                        'alt' => esc_attr($address),
                        'loading' => 'lazy'
                    ]);
                } else {
                    return sprintf(
                        '<img src="%s" loading="lazy" alt="%s" />',
                        esc_url($preview),
                        esc_attr($address)
                    );
                }
            } else {
                return sprintf(
                    '<img src="%s" loading="lazy" alt="%s" />',
                    esc_url(self::CDN_EMPTY_HOUSE_CARD_IMG),
                    esc_attr($address)
                );
            }
        };
        $houseTag = function () use ($item) {
            $tags = "";
            foreach ($item['listingTags'] ?? [] as $tag) {
                $tags .= '<div class="lofty-status-tag ' . $tag['style']['className'] . '">' . $tag['value'] . '</div>';
            }
            return $tags;
        };
        $mlsAlt = isset($item['mlsOrg']['name']) ? $item['mlsOrg']['name'] : $mlsid;
        $price_html = function () use ($initialPrice, $soldPrice, $trend, $trendUp, $price) {
            if (isset($soldPrice) && $soldPrice) {
                $trend_rate = '';
                if ($trend) {
                    $icon_name = 'icon-arrow_04_down';
                    $class_name = 'lofty-down-color';
                    if ($trendUp) {
                        $icon_name = ' icon-arrow_03_up';
                        $class_name = 'lofty-up-color';
                    }
                    $trend_rate = "<span class='lofty-trend-rate $class_name'><i class='lofty_iconfont $icon_name'></i>$trend</span>";
                }
                $initial_price = '<span class="lofty-house-initial-price lofty-line-through">' . $initialPrice . '</span>';
                $sold_price =  '<p class="lofty-item-price"><span class="sold-price">' . $soldPrice . '</span><span class="sold-info">' . $initial_price . $trend_rate . '</span></p>';
               
                return $sold_price;
            } else {
                return '<p class="lofty-item-price">' . $price . '</p>';
            }
        };

        $url = isset($item["detailUrl"]) ? $item["detailUrl"] : '';

        $detailUrl = LoftyIDXRouter::generate_url([
            "name" =>  $sold_listing ? 'sold-listing-detail' : 'listing-detail',
            "params" => [
                'lofty_listing_id' => $item["id"],
                'lofty_listing_address' => self::getBaseUrl($url)
            ],
        ]);
        $id = $item["id"];
        $html = '<div class="lofty-house-item" house-id="' . $id . '">
                <div class="lofty-house-img">
                    <a area-label="' . $address . '" target="_blank" href="' . $detailUrl . '">' .  $previewImg() . '</a>
                    ' . $houseTag() . '
                    ' . ($picturesNum > 1 ? '<div class="lofty-img-counts">
                    <i class="lofty_iconfont icon-pic"></i>
                    <span class="lofty-count-number">' . $picturesNum . '</span>
                </div>' : '') . '
                </div>
               ' . $price_html() . '
                <p class="lofty-item-detail">' . LoftyIDXHouseHelper::get_bed_bath_sqft_text($item) . '</p>
                <p class="lofty-item-address"><a area-label="' . $address . '" target="_blank" href="' . $detailUrl . '">' . $address . '</a></p>
                <div class="lofty-mls-info">
                    <div class="lofty-text">
                        <p class="lofty-house-tag">' . $provided . '</p>
                    </div>
                    ' . ($mlsLogo ? '<div class="lofty-mls-logo"> <img src="' . $mlsLogo . '" alt="' . $mlsAlt . '" /></div>' : '') . '
                </div>
            </div>';
        return $html;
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
            $site_config=$proxy->get_data('/wp-plugin/admin/listing-search/sold-listing/init-info');
        } else {
            $site_config=$proxy->get_data('/wp-plugin/admin/listing-search/searchCondition/init-info');
        }
        
        if($site_config === false){
            return [];
        }
        return $site_config;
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
        $strippedTags = strip_tags($tags, '<title><meta>');

        $pattern = '/<(title)>([^<]*)<\/title>|<(meta)\s+([^>]+)(\s*\/)?>/is';

        // Perform regex matching
        preg_match_all($pattern, $strippedTags, $matches, PREG_SET_ORDER);

        // $extractedTags = [];
        $finalTags = [];

        foreach ($matches as $match) {
            if (!empty($match[1]) && !empty($match[2])) {
                // Title tag
                $titleTag = '<title>' . trim($match[2]) . '</title>';
                $finalTags[] = $titleTag;
            } elseif (!empty($match[3])) {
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
            }
        }

        return $finalTags;
    }
}
