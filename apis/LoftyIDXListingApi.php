<?php

namespace LoftyIDX\apis;

use LoftyIDX\includes\LoftyIDXHelpers;
use LoftyIDX\includes\common\LoftyIDXListingHelper;

class LoftyIDXListingApi
{
    public static function index()
    {
        $params = LoftyIDXHelpers::get_request_param();

        $result = [
            'status' => [
                'code' => 0,
                'msg' => 'success'
            ],
            //'path' => $params['path'],
            // 'params'=>$params,
        ];
        if ($params['path'] === urldecode('/search/realTimeListings')) {
            try {
                $data = [];
                if (isset($params['listingType']) && $params['listingType'] === 'sold-listing') {
                    $data = LoftyIDXListingHelper::getSoldListing($params);
                } else {
                    $data = LoftyIDXListingHelper::getActiveListing($params);
                }
                if (isset($params['format']) && $params['format'] == 'json') {
                    wp_send_json($data);
                    wp_die();
                    return;
                }

                $mls_list = isset($params['mls_list_id']) ? json_decode($params['mls_list_id'], true) : [];
                $data["currentCount"] = count($data["listings"]);
                $data["html"] = LoftyIDXListingHelper::render_listing_list($data, $mls_list, isset($params['listingType']) && $params['listingType'] === 'sold-listing');

                $result['data'] = $data;
            } catch (\Exception $e) {
                $result["status"] = [
                    'code' => 500,
                    'msg' => $e->getMessage(),
                ];
            }
        }
        elseif ($params['path'] === urldecode('/save-search/tags')) {
            $result['data'] = LoftyIDXListingHelper::getSaveSearchTags($params);
        }

        wp_send_json($result);
        wp_die();
    }
}
