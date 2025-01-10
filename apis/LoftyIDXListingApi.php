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
                if ($params['listingType'] === 'sold-listing') {
                    $data = LoftyIDXListingHelper::getSoldListing($params);
                } else {
                    $data = LoftyIDXListingHelper::getActiveListing($params);
                }
                if ($params['format'] == 'json') {
                    echo  wp_json_encode($data);
                    wp_die();
                    return;
                }

                $mls_list = isset($params['mls_list_id']) ? json_decode($params['mls_list_id'], true) : [];
                $result["data"] =  $data;
                $result["data"]["currentCount"] = count($result["data"]["listings"]);
                $result["data"]["html"] = LoftyIDXListingHelper::render_listing_list($data, $mls_list, $params['listingType'] === 'sold-listing');
            } catch (\Exception $e) {
                $result["status"] = [
                    'code' => 500,
                    'msg' => $e->getMessage(),
                ];
            }

            echo  wp_json_encode($result);
            wp_die();
            return;
        }
        echo  wp_json_encode($result);
        wp_die();
    }
}
