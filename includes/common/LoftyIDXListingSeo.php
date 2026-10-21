<?php

namespace LoftyIDX\includes\common;

defined('ABSPATH') || exit;

/**
 * 房源详情页（含 sold）对接第三方 SEO 插件的唯一入口。
 *
 * 一份 seoData 作为唯一数据源，按下方适配表接到 Yoast / Rank Math / AIOSEO。
 *
 * 必须在 wp 动作优先级 0 注册（见 LoftyIDXTemplateServiceProvider::register_listing_seo）：
 * SEO 插件可能在 template_include 之前就取值并缓存，例如 Rank Math 在 wp 优先级 25
 * 计算 canonical 后缓存，晚注册的 filter 永远不会被调用（AM-628094）。
 */
class LoftyIDXListingSeo
{
    /**
     * 值类 filter 适配表：seoData 字段 => 各 SEO 插件的 filter。
     * filter 只在 seoData 对应字段非空时覆盖，否则保持插件默认值。
     */
    const VALUE_FILTERS = [
        'title' => [
            'wpseo_title',
            'wpseo_opengraph_title',
            'rank_math/frontend/title',
            'rank_math/opengraph/facebook/og_title',
            'aioseo_title',
            'aioseo_facebook_title',
        ],
        'description' => [
            'wpseo_metadesc',
            'wpseo_opengraph_desc',
            'rank_math/frontend/description',
            'rank_math/opengraph/facebook/og_description',
            'aioseo_description',
            'aioseo_facebook_description',
        ],
        'canonical' => [
            'wpseo_canonical',
            'wpseo_opengraph_url',
            'rank_math/frontend/canonical',
            'rank_math/opengraph/facebook/og_url',
            'aioseo_canonical_url',
        ],
        'image' => [
            'wpseo_opengraph_image',
        ],
    ];

    /**
     * 图片类 action 适配表。
     * Rank Math 的 og_image filter 只在它已收集到图片时才调用，虚拟路由没有文章/特色图，
     * 图片列表为空，filter 永远不触发；必须通过 add_images 往列表里加图。
     */
    const IMAGE_ACTIONS = [
        'rank_math/opengraph/facebook/add_images',
        'rank_math/opengraph/twitter/add_images',
    ];

    /** @var LoftyIDXListingSeo|null 本请求已注册的实例，保证 filter 只挂一次 */
    private static $instance = null;

    /** @var array */
    private $seoData;

    private function __construct(array $seoData)
    {
        $this->seoData = $seoData;
    }

    /**
     * 由 listing/detail 接口的 data 组装 seoData。
     *
     * @param array $data 接口响应里的 data
     * @param bool $sold 是否 sold 详情页
     * @return array
     */
    public static function buildSeoData(array $data, $sold)
    {
        $page_info = $data['pluginPage'] ?? [];
        $seo_params = $data['seoParamMap'] ?? [];

        $defaultTitle = ($data['info']['streetAddress'] ?? '') . ' ' . ($data['info']['cityAddress'] ?? '');
        if (!$sold) {
            $defaultTitle = 'Homes for sale - ' . $defaultTitle;
        }

        return [
            'title' => $seo_params['og:title'] ?? $seo_params['title'] ?? $defaultTitle,
            'description' => $seo_params['og:description'] ?? $seo_params['description'] ?? '',
            'image' => $seo_params['og:image'] ?? '',
            'favicon' => $seo_params['favicon'] ?? '',
            // 后端 seoParamMap 目前不下发 canonical（word-press-plugin 全仓无该字段），
            // 因此在取值源头一次性兜底为自指向 URL；后端将来补下发时自动优先采用其值。
            'canonical' => !empty($seo_params['canonical'])
                ? $seo_params['canonical']
                : self::buildSelfCanonical(),
            'keywords' => $seo_params['keywords'] ?? '',
            'page_info' => $page_info, // Store full page info for additional meta extraction
            'seo_params' => $seo_params // Store all seo params
        ];
    }

    /**
     * 注册全部 SEO filter / action。同一请求内重复调用直接返回首次注册的实例。
     *
     * @param array $seoData buildSeoData() 的结果
     * @return LoftyIDXListingSeo
     */
    public static function register(array $seoData)
    {
        if (self::$instance !== null) {
            return self::$instance;
        }
        self::$instance = new self($seoData);
        self::$instance->addHooks();
        return self::$instance;
    }

    private function addHooks()
    {
        // WordPress core title filters
        add_filter('document_title_parts', function ($title_parts) {
            if (!empty($this->seoData['title'])) {
                $title_parts['title'] = $this->seoData['title'];
            }
            return $title_parts;
        }, 10, 1);
        add_filter('wp_title', function ($title, $sep = '') {
            return $this->valueOr('title', $title);
        }, 10, 2);

        foreach (self::VALUE_FILTERS as $field => $hooks) {
            foreach ($hooks as $hook) {
                add_filter($hook, function ($value) use ($field) {
                    return $this->valueOr($field, $value);
                }, 10, 1);
            }
        }

        foreach (self::IMAGE_ACTIONS as $hook) {
            add_action($hook, function ($image) {
                if (!empty($this->seoData['image']) && is_object($image) && method_exists($image, 'add_image_by_url')) {
                    $image->add_image_by_url($this->seoData['image']);
                }
            }, 10, 1);
        }
    }

    private function valueOr($field, $default)
    {
        return !empty($this->seoData[$field]) ? $this->seoData[$field] : $default;
    }

    /**
     * 当前请求的自指向 canonical URL。
     *
     * 只取 path 并丢弃 query / fragment：翻页、埋点参数等不应产生多个 canonical。
     *
     * 尾斜杠原样保留，不做增删。WordPress 会按 permalink 设置把非规范形式 301 到
     * 规范形式（实测 /listing-detail/x/y 301 到 /listing-detail/x/y/），所以能渲染出
     * 页面的请求，其 path 本身就已经是规范 URL；反过来若在这里 rtrim 掉尾斜杠，
     * canonical 会指向一个仍会 301 的地址，属 SEO 反模式。
     *
     * scheme + host 取自 home_url()，path 直接用请求原样的 path，不能写成
     * home_url($path)：WordPress 装在子目录时 home_url() 自带该子目录，而 REQUEST_URI
     * 的 path 里也已包含它，拼起来会变成 /sub/sub/listing-detail/...。
     *
     * @return string 绝对 URL；无法解析时返回空串（调用方会保持插件原有行为）
     */
    public static function buildSelfCanonical()
    {
        $request_uri = isset($_SERVER['REQUEST_URI']) ? sanitize_url(wp_unslash($_SERVER['REQUEST_URI'])) : '';
        if (empty($request_uri)) {
            return '';
        }

        $path = wp_parse_url($request_uri, PHP_URL_PATH);
        if (empty($path)) {
            return '';
        }

        $home = wp_parse_url(home_url());
        if (empty($home['scheme']) || empty($home['host'])) {
            return '';
        }

        $origin = $home['scheme'] . '://' . $home['host'];
        if (!empty($home['port'])) {
            $origin .= ':' . $home['port'];
        }

        return $origin . $path;
    }
}
