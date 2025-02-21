<?php

namespace LoftyIDX\includes;

use LoftyIDX\includes\LoftyIDX;

defined('ABSPATH') || exit;

class LoftyIDXRouter
{
    const listingPageKeys = ['search', 'featured_listing', 'sold_listing'];

    const defaultRoutes = [
        'listing' => [
            'url' => '/listing',
            'pattern' => '^listing$',
            'match' => 'index.php?lofty_page=listing',
            'template' => 'listing.php',
            'pageKey' => 'search'    // fixed category value
        ],
        'feature-listing' => [
            'url' => '/feature-listing',
            'pattern' => '^feature-listing$',
            'match' => 'index.php?lofty_page=feature-listing',
            'template' => 'feature-listing.php',
            'pageKey' => 'featured_listing'
        ],
        'listing-detail' => [
            'url' => '/listing-detail/:lofty_listing_id/:lofty_listing_address',
            'pattern' => '^listing-detail/([^/]+)/([^/]+)/?$',
            'match' => 'index.php?lofty_page=listing-detail&lofty_listing_id=$matches[1]&lofty_listing_address=$matches[2]',
            'template' => 'listing-detail.php',
            'pageKey' => 'listing_detail'
        ],
        'market-report' => [
            'url' => '/market-report',
            'pattern' => '^market-report$',
            'match' => 'index.php?lofty_page=market-report',
            'template' => 'market-report.php'
        ],
        'sold-listing' => [
            'url' => '/sold-listing',
            'pattern' => '^sold-listing$',
            'match' => 'index.php?lofty_page=sold-listing',
            'template' => 'sold-listing.php',
            'pageKey' => 'sold_listing'
        ],
        'sold-listing-detail' => [
            'url' => '/sold-listing/detail/:lofty_listing_id/:lofty_listing_address',
            'pattern' => '^sold-listing/detail/([^/]+)/([^/]+)/?$',
            'match' => 'index.php?lofty_page=sold-listing-detail&lofty_listing_id=$matches[1]&lofty_listing_address=$matches[2]',
            'template' => 'sold-listing-detail.php',
            'pageKey' => 'sold_listing_detail'
        ],
        'profile' => [
            'url' => '/profile',
            'pattern' => '^profile',
            'match' => 'index.php?lofty_page=profile',
            'template' => 'profile.php',
            'pageKey' => 'profile'
        ],
    ];

    public static function is_plain_permalink()
    {
        return get_option('permalink_structure') === '';
    }

    public  static function getRoutes($from_api = true)
    {
        if (!$from_api) {
            return self::defaultRoutes;
        }

        $proxy = LoftyIDX::get_instance()->services['proxy'];
        $resp = $proxy->get_data('/admin/common/page/router');

        if ($resp === false) {
            // api error
            return self::defaultRoutes;
        }

        $routes = $resp['data'];
        $routes_map = [];
        foreach ($routes as $route) {
            $routes_map[$route['pageKey']] = $route['uri'];
        }

        $new_routes = array_merge_recursive([], self::defaultRoutes);
        foreach ($new_routes as $k => &$item) {
            if (isset($item['pageKey']) && array_key_exists($item['pageKey'], $routes_map)) {
                $uri = $routes_map[$item['pageKey']];
                $item['url'] = $uri;
                if (in_array($item['pageKey'], self::listingPageKeys)) {
                    $item['pattern'] = '^' . $uri . '$';
                }
            }
        }

        return $new_routes;
    }

    public static function parseAllParams()
    {
        $all_keys = [];
        $routes = self::getRoutes(false);
        foreach ($routes as $route) {
            if (isset($route['match'])) {
                $match = $route['match'];
                $params = explode('&', wp_parse_url($match, PHP_URL_QUERY));
                foreach ($params as $param) {
                    list($key, $value) = explode('=', $param);
                    $all_keys[] = $key;
                }
            }
        }
        return array_unique($all_keys);
    }

    public static function encode_params($value = '')
    {
        if (!isset($value)) {
            return  '';
        }
        $value = str_replace(' ', '_', $value);
    }

    public static function generate_url($options = array())
    {
        if (!isset($options['name'])) {
            return '';
        }
        $name = $options["name"];
        $params = isset($options["params"]) ? $options["params"] : [];
        $query = isset($options["query"]) ? $options["query"] : [];
        $routes = LoftyIDXRouter::getRoutes();
        if (array_key_exists($name, $routes)) {
            $route_config = $routes[$name];
            if (! isset($route_config["url"])) {
                return '';
            }

            $url =  $route_config["url"];
            if (LoftyIDXRouter::is_plain_permalink()) {
                $url = "/";
                $query = array_merge($query, $params);
                $query["lofty_page"] = $name;
            } else {
                foreach ($params as $key => $value) {
                    $url = str_replace(":$key", $value, $url);
                }
            }

            $qs = [];
            foreach ($query as $key => $value) {
                $qs[] = urlencode($key) . '=' . urlencode($value);
            }

            if (count($qs) > 0) {
                $url .= '?' . implode('&', $qs);
            }

            return $url;
        }
    }
}
