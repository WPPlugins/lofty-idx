<?php

namespace LoftyIDX\includes\common;

use LoftyIDX\includes\LoftyIDXHelpers;

defined('ABSPATH') || exit;

class LoftyIDXListingDetailHelper
{
    const INTERCEPT_MLS = array(
      'listingId' => array(128, 383, 588, 439, 441),
      'soldDate' => array(588),
      'soldPrice' => array(588),
      'hiddenUpdateTime' => array(588, 383),
      // WT-610 NWMLS(585)：Days Active = CumulativeDaysOnMarket 口径，禁止 "Days on Market" 文案。
      // 目前只有 NWMLS 一家这么要求，先写死；再有第二家 MLS 提同样要求时，
      // 不要往这里加 id，改成 CMS 超管 MLS Compliance 页的配置项（MlsOrgInfo 加字段透传到 info），这里改读 $info。
      'cumulativeDaysActive' => array(585)
    );

    const DAYS_ACTIVE_ACCRUING_STATUS = array('Active', 'Contingent');

    /**
     * WT-610 NWMLS Days Active 口径：
     * - Active / Active Contingent：CumulativeDaysOnMarket + (今天 − ModificationTimestamp) 日历天数
     * - First Look：不展示
     * - 其他状态：直接用 CumulativeDaysOnMarket
     * $info['chimeDaysOnMarket'] 即 CumulativeDaysOnMarket；$info['mlsUpdateTime'] 为 ModificationTimestamp 的 UTC 毫秒。
     * 不能用 updateTimeLong：它源自 mlsUpdateTimeL，etl 多转了一次 MLS 时区，偏 8 小时。
     */
    public static function cumulativeDaysActiveText($info)
    {
        if (!isset($info['chimeDaysOnMarket']) || !is_numeric($info['chimeDaysOnMarket'])) {
            return '';
        }
        $status = isset($info['listingStatus']) ? $info['listingStatus'] : '';
        if ($status === 'First Look') {
            return '';
        }
        $day = (int)$info['chimeDaysOnMarket'];
        if ($day < 0) {
            return '';
        }
        if (in_array($status, self::DAYS_ACTIVE_ACCRUING_STATUS, true)
            && isset($info['mlsUpdateTime']) && is_numeric($info['mlsUpdateTime'])) {
            $modified = (new \DateTime('@' . (int)floor($info['mlsUpdateTime'] / 1000)))->setTime(0, 0, 0);
            $today = (new \DateTime('now', new \DateTimeZone('UTC')))->setTime(0, 0, 0);
            $elapsed = (int)$modified->diff($today)->format('%r%a');
            $day += max(0, $elapsed);
        }
        return 'DAYS ACTIVE: ' . $day;
    }

    public static function createTime($info, $mls_list)
    {
        
        if (!is_array($info) || !is_array($mls_list)) {
            return '';
        }
        
        $targetMls = array_filter($mls_list, function($item) use($info) {
            return isset($info['mlsOrg']['id']) && $item['id'] === $info['mlsOrg']['id'];
        });
        // array_filter 没匹配到任何 MLS 时 reset() 返回 false，此处在取值源头归一化，
        // 不要留给下游各自加 guard。
        $targetMls = reset($targetMls);
        $targetMls = is_array($targetMls) ? $targetMls : [];
        $is_sold = isset($info["listingStatus"]) && $info["listingStatus"] === 'Sold';
        $days_on_market = $targetMls["daysOnMarket"] ?? null;
        // daysOnMarket is 1 means hide
        if ($is_sold || $days_on_market) {
            return '';
        }
        $mls_id = isset($info['mlsOrg']['id']) ? (int)$info['mlsOrg']['id'] : 0;
        if (in_array($mls_id, self::INTERCEPT_MLS['cumulativeDaysActive'], true)) {
            return self::cumulativeDaysActiveText($info);
        }
        if (isset($info['createTimeLong']) || isset($info['chimeFirstInserted'])) {
            if (isset($info['createTimeLong'])) {
                $date = (int)$info['createTimeLong'];
                $label = 'ON MARKET';
                $ms = 'market';
            } else {
                $date = (int)$info['chimeFirstInserted'];
                $label = 'ON SITE';
                $ms = 'site';
            }
            $today = time();
            $marketDate = $date;
            $day = floor(($today - $marketDate / 1000) / 86400); //  Divide the number of seconds by the number of seconds in a day to get the number of days
            $dateOffset = 10;
            if (isset($info['daysOnSite'])) {
                $dateOffset = (int)$info['daysOnSite'];
            }
            if ($day >= 0) {
                if ($day > $dateOffset) {
                    $timeago = $day . ' days on ' . $ms;
                } elseif ($day == 0) {
                    $timeago = ' New on ' . $ms . ' today';
                } elseif ($day == 1) {
                    $timeago = ' New on ' . $ms . ' 1 day ago';
                } else {
                    $timeago = ' New on ' . $ms . ' ' .  $day . ' days ago ' . $day . ' ' . $ms;
                }
                return $label . ': ' . $timeago;
            }
        }
        return '';
    }

    public static function first_group($listing_detail)
    {
        $firstGroup = null;
        $info = !empty($listing_detail["info"]) ? $listing_detail["info"] : array();
        $mlsOrg = isset($info['mlsOrg']) ? $info['mlsOrg'] : [];
        $listingGroups = isset($listing_detail["listingGroups"]) ? $listing_detail["listingGroups"] : [];
        if (!empty($listingGroups)) {
            $customFields = array(
              'mls listing id' => array(
                'mls' => self::INTERCEPT_MLS['listingId'],
                'value' => "MLS® Listing ID"
              )
            );
            $firstGroup = $listingGroups[0];
            if (isset($mlsOrg['showPurchaseType']) && $mlsOrg['showPurchaseType'] == 0) {
                $firstGroup["fields"] = array_filter(
                    $firstGroup["fields"],
                    function ($field) {
                        return $field["name"] != 'Purchase Type';
                    }
                );
            }
            foreach ($firstGroup["fields"] as $field) {

                $name = strtolower($field["name"]);
                if ($name == 'sold date' || $name == 'leased date') {
                    // date_create('@') on a missing value returns false and date_format(false)
                    // throws a TypeError on PHP 8, which broke the whole detail page.
                    if (isset($field["value"]) && is_numeric($field["value"])) {
                        $field["value"] = date_format(
                            date_create('@' . $field["value"]),
                            'm/d/Y'
                        );
                    }
                }
                if ($name == 'sold price') {
                    if (!isset($info["listingStatus"]) || $info["listingStatus"] != 'Sold') {
                        $field["value"] = '-';
                        continue;
                    }
                    if (isset($info["nodisclosureDes"])) {
                        $note = $info["nodisclosureDes"];
                        $field["value"] = '$ &#xfe61;&#xfe61;&#xfe61;&#xfe61;&#xfe61; (' . $note . ')';
                    } else {
                        $field["value"] = LoftyIDXHelpers::numeral(isset($info["soldPrice"]) ? $info["soldPrice"] : 0, 0);
                    }
                }
                foreach ($customFields as $key => $customField) {
                    if ($key === $name && in_array(LoftyIDXHelpers::get_value_by_path($info, 'mlsOrg.id', 0), $customField['mls'])) {
                        $field["name"] = $customField['value'];
                    }
                }
            }
            if (!isset($info["listingStatus"]) || $info["listingStatus"] != 'Sold') {
                $firstGroup["fields"] = array_filter(
                    $firstGroup["fields"],
                    function ($field) {
                        return strtolower($field["name"]) != 'sold price';
                    }
                );
            }
            if (isset($info["pricePerSqft"]) && $info["pricePerSqft"]) {
                $firstGroup["fields"] = array_filter(
                    $firstGroup["fields"],
                    function ($field) {
                        return $field["name"] != 'Price per Sqft';
                    }
                );
            }
        }
        return $firstGroup;
    }
}
