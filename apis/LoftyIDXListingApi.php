<?php

namespace LoftyIDX\apis;

use LoftyIDX\includes\LoftyIDXHelpers;
use LoftyIDX\includes\common\LoftyIDXListingHelper;

class LoftyIDXListingApi
{
    public static $mlsList = null;
    public static function index()
    {
        $params = LoftyIDXHelpers::get_request_param();

        $result = [
            'status' => [
                'code' => 0,
                'msg' => 'success'
            ],
        ];
        $path = $params['path'] ?? '';
        // condition and uiConfig are JSON strings (the pages send JSON.stringify(...)). An array
        // such as condition[]=1 used to reach stripslashes() and end in an uncaught TypeError,
        // so anyone could make this public action answer 500. See VRP-1745.
        foreach (['condition', 'uiConfig'] as $key) {
            if (isset($params[$key]) && !is_string($params[$key])) {
                wp_send_json([
                    'status' => [
                        'code' => 400,
                        'msg' => 'invalid parameter',
                    ],
                ], 400);
                wp_die();
                return;
            }
        }
        if ($path === urldecode('/search/realTimeListings')) {
            try {
                $data = [];
                $isSoldListing = isset($params['listingType']) && $params['listingType'] === 'sold-listing';

                if ($isSoldListing) {
                    $data = LoftyIDXListingHelper::getSoldListing($params);
                } else {
                    $data = LoftyIDXListingHelper::getActiveListing($params);
                }
                if (isset($params['format']) && $params['format'] == 'json') {
                    wp_send_json($data);
                    wp_die();
                    return;
                }
                if (is_null(self::$mlsList)) {
                    self::$mlsList = LoftyIDXListingHelper::get_mls_info();
                }
                $data["listings"] = $data["listings"]??[];
                $data["currentCount"] = count($data["listings"]??[]);
                $data["html"] = LoftyIDXListingHelper::render_listing_list($data, self::$mlsList, $isSoldListing);

                $result['data'] = $data;
            } catch (\Throwable $e) {
                // \Throwable: PHP errors such as TypeError do not extend \Exception.
                error_log('[lofty-idx] listing api failed: ' . $e->getMessage());
                $result["status"] = [
                    'code' => 500,
                    'msg' => 'request failed',
                ];
            }
        }
        elseif ($path === urldecode('/save-search/tags')) {
            try {
                $result['data'] = LoftyIDXListingHelper::getSaveSearchTags($params);
            } catch (\Throwable $e) {
                error_log('[lofty-idx] save search tags failed: ' . $e->getMessage());
                $result["status"] = [
                    'code' => 500,
                    'msg' => 'request failed',
                ];
            }
        }

        wp_send_json($result);
        wp_die();
    }
}
