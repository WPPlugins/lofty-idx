<?php

namespace LoftyIDX\includes\common;

use DateTime;
use DateTimeZone;
use Exception;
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
            $options = array_merge($options, $extra_params);
        }
        $options = self::mergeSearchOptions($options, $params);
        return $forwarder->get_data(
            'search/realTimeListings',
            $options
        );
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
        return $forwarder->get_data(
            'search/realTimeListings',
            $options
        );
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
        return $forwarder->get_data(
            'save-search/tags',
            $options
        );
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

    /**
     * shortcode 保存形态的 sort(如 SOLD_PRICE_DESC)转成前端排序下拉框 / listingSort
     * 请求参数的 UI 形态(如 PRICE_DESC)。不在下拉框选项里的值返回 null,
     * 此时前端保持 Default,排序仍由后端按 featureListingName 保存的 sorts 生效。
     */
    public static function toUiListingSort($sort, $is_sold)
    {
        if (empty($sort) || $sort === 'RELEVANCE') {
            return null;
        }
        if ($is_sold) {
            $map = [
                'SOLD_DATE_DESC' => 'MLS_LIST_DATE_L_DESC',
                'SOLD_PRICE_DESC' => 'PRICE_DESC',
                'SOLD_PRICE_ASC' => 'PRICE_ASC',
            ];
            $allowed = ['MLS_LIST_DATE_L_DESC', 'PRICE_DESC', 'PRICE_ASC',
                'BEDROOMS_DESC', 'BATHS_DESC', 'BUILT_YEAR_DESC'];
        } else {
            $map = [];
            $allowed = ['MLS_LIST_DATE_L_DESC', 'PRICE_DESC', 'PRICE_ASC',
                'BEDROOMS_DESC', 'BATHS_DESC', 'BUILT_YEAR_DESC', 'SQFT_DESC'];
        }
        $ui_sort = $map[$sort] ?? $sort;
        return in_array($ui_sort, $allowed, true) ? $ui_sort : null;
    }

    public static function getFeaturedListingName($info)
    {
        $forwarder = LoftyIDX::get_instance()->services['proxy'];
        $params = [];
        // The values come from the shortcode JSON, so check the types before using them (VRP-1747).
        $conditions = is_array($info['condition'] ?? null) ? $info['condition'] : [];
        $timezone = is_string($info['timezone'] ?? null) ? $info['timezone'] : null;
        $sort = $info['sort'] ?? null;
        foreach ($conditions as $item) {  // 遍历数组
            $data = [];
            if (!is_array($item) && !is_object($item)) {
                continue; // Skip if $item is not iterable
            }
            foreach ($item as $key => $value) { // 遍历对象
                $key = $key ?? '';
                if(strpos($key, "date_") === 0) {
                    $value = is_string($value) ? $value : '';
                    $date_array = explode(",", $value);
                    $timestamp_array = array_map(function($date) use ($timezone) {
                        $date = trim($date ?? '');
                        if (empty($date)) {
                            return '';
                        }
                        // Use default timezone if $timezone is null or empty
                        try {
                            $tz = $timezone ? new DateTimeZone($timezone) : new DateTimeZone('UTC');
                        } catch (Exception $e) {
                            // If timezone is invalid, fall back to UTC
                            $tz = new DateTimeZone('UTC');
                        }
                        $datetime = DateTime::createFromFormat("Y/m/d", $date, $tz);
                        if ($datetime) {
                            $datetime->setTime(0, 0, 0);  // 设置时间为 00:00:00
                            return $datetime->getTimestamp() * 1000; // 转换为毫秒
                        }
                        return '';
                    }, $date_array);
                    $data[str_replace('date_', '', $key)] = implode(",", $timestamp_array);
                } else if ($key === 'mapPath' && is_array($value)) {
                    // backward-compat: old shortcodes store mapPath elements as JSON strings;
                    // new shortcodes store them as arrays (decoded objects). Normalize to arrays.
                    $normalized = array_map(function($point) {
                        if (is_string($point)) {
                            $decoded = json_decode($point, true);
                            return (json_last_error() === JSON_ERROR_NONE) ? $decoded : null;
                        }
                        return $point;
                    }, $value);
                    $data[$key] = array_values(array_filter($normalized, function($p) { return $p !== null; }));
                } else {
                    $data[$key] = $value;
                }
            }
            $params[] = ['data' => (object)$data];
        }
        // 这个调用在 5 个 shortcode 的渲染回调里同步执行，访客页会等它（AM-633411）。
        // 同一组条件后端返回同一个名称，按请求体缓存，渲染时绝大多数直接命中。
        $path = 'admin/listing-search/short-code/saveOrUpdate';
        $body = [
            'values' => $params,
            'sort' => $sort
        ];
        $cached = LoftyIDXApiCache::getApiCacheData($path, 'POST', $body);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }
        // 访客页渲染路径，用和读接口一致的 3s 超时，不沿用写接口的 10s
        $resp = $forwarder->post_data($path, $body, 3);
        $name = $resp['data'] ?? null;
        // 只缓存拿到的名称；失败不缓存，下次渲染重试
        if (is_string($name) && $name !== '') {
            LoftyIDXApiCache::setApiCacheData($path, $name, 'POST', $body, 43200);
        }
        return $name;
    }
    public static function get_mls_info()
    {
        $forwarder = LoftyIDX::get_instance()->services['proxy'];
        $mls = $forwarder->get_data(
            'listing/mls-info',
            []
        );
        return empty($mls['data']) ? [] : $mls['data'];
    }

    // 合规审核页(URL 带 mlsOrgId + complianceCheck=true)专用的 disclaimer 列表。
    // 被审核的 MLS 此时 apply_status 还不是 Active,不在 listing/mls-info 的返回里
    // (homethy WebsiteMlsOrgMapper 的 SQL 死写 apply_status=1),底部就会漏掉它的
    // logo 和 disclaimer 而被 MLS 退回(AM-631061)。按 id 单独取回补进去——
    // listing/mls-info/{id} 走的是 MLS 字典,不过 apply_status 门禁。
    // 单独返回一份,不污染 $mls_list:后者还被 format_house_card 取 showSoldPrice、
    // 被 array_column 取 id 进 lofty-data 当前端翻页/地图的搜索参数。
    public static function get_disclaimer_mls_info($mls_list)
    {
        $mlsOrgId = isset($_GET['mlsOrgId']) ? (int) $_GET['mlsOrgId'] : 0;
        $complianceCheck = isset($_GET['complianceCheck'])
            ? sanitize_text_field(wp_unslash($_GET['complianceCheck'])) : '';
        // 22000 是 manual listing,内部数据,跳过(与 src/common/mls-compliance.js 同口径)。
        // 这里不判 pageKey:客户提交审核的 URL 用的是大写 SEARCH,而 proxy 里比的是小写,
        // 判了反而会漏;mlsOrgId + complianceCheck 这对参数只在合规审核时出现,足够作门禁。
        if ($mlsOrgId <= 0 || $complianceCheck !== 'true' || $mlsOrgId === 22000) {
            return $mls_list;
        }
        foreach ($mls_list as $item) {
            if ((int) ($item['id'] ?? 0) === $mlsOrgId) {
                return $mls_list;
            }
        }
        $forwarder = LoftyIDX::get_instance()->services['proxy'];
        $mls = $forwarder->get_data('listing/mls-info/' . $mlsOrgId, []);
        if (empty($mls['data'])) {
            return $mls_list;
        }
        array_unshift($mls_list, $mls['data']);
        return $mls_list;
    }

    public static function getUserVowStatus()
    {
        $proxy = LoftyIDX::get_instance()->services['proxy'];
        $data = $proxy->get_data('/wp-plugin/common-info');
        if(isset($data['data']['leadUser'])) {
            return $data['data']['leadUser']['vowListingStatus'];
        } else {
            return false;
        }
    }
    public static function filterMetaTags($tags = '')
    {
        $strippedTags = strip_tags($tags, '<title><meta><link>');
        $pattern = '/<(title)>([^<]*)<\/title>|<(meta)\s+([^>]+)(\s*\/)?>|<(link)\s+([^>]+)(\s*\/)?>/is';
        preg_match_all($pattern, $strippedTags, $matches, PREG_SET_ORDER);
        $finalTags = [];
        foreach ($matches as $match) {
            $finalTags[] = $match[0];
        }
        foreach ($finalTags as $n => $tag) {
            $finalTags[$n] = html_entity_decode(do_shortcode(htmlentities($tag)));
        }
        return $finalTags;
    }
    public static function filterTitle($tags = '')
    {
        $strippedTags = strip_tags($tags, '<title>');
        $pattern = '/<(title)>([^<]*)<\/title>/i';
        preg_match_all($pattern, $strippedTags, $matches, PREG_SET_ORDER);
        foreach ($matches as &$match) {
            if(is_array($match)) {
                foreach ($match as $i => $m) {
                    $match[$i] = html_entity_decode(do_shortcode(htmlentities($m)));
                }
            }
        }
        unset($match);
        if(isset($matches[0])) {
            return $matches[0][2];
        }
        return null;
    }

}
