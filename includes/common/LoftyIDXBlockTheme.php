<?php

namespace LoftyIDX\includes\common;

defined('ABSPATH') || exit;

/**
 * 插件整页渲染（LoftyIDXPage::render）对 block theme 的支持（WT-1243 / AM-646752）。
 *
 * block theme 没有 header.php / footer.php，get_header() / get_footer() 会回退到
 * wp-includes/theme-compat 里的老式头尾，因此这里改为输出主题自己的 header / footer template part。
 */
class LoftyIDXBlockTheme
{
    /**
     * 是否需要用 template part 输出头尾。
     * 主题自带 header.php 和 footer.php 时（经典主题，或客户用子主题自行补过）沿用 get_header() / get_footer()。
     */
    public static function should_use_template_parts()
    {
        // wp_is_block_theme、get_block_template 均为 WP 5.9+ 可用，插件最低支持 5.0
        if (!function_exists('wp_is_block_theme') || !function_exists('get_block_template') || !wp_is_block_theme()) {
            return false;
        }

        return !file_exists(get_theme_file_path('header.php')) || !file_exists(get_theme_file_path('footer.php'));
    }

    /**
     * 渲染 header / footer template part，返回 HTML。
     * 必须在 wp_head() 之前调用，区块的样式和脚本才能进入 <head>（与 core template-canvas.php 一致）。
     *
     * @param string $area header 或 footer
     * @return string
     */
    public static function render_template_part($area)
    {
        $block = self::find_template_part($area);
        if ($block === null) {
            // 页面模板没有直接引用时，使用主题约定的同名 template part
            if (!get_block_template(get_stylesheet() . '//' . $area, 'wp_template_part')) {
                return '';
            }
            $block = [
                'blockName' => 'core/template-part',
                'attrs' => ['slug' => $area, 'theme' => get_stylesheet(), 'tagName' => $area],
                'innerBlocks' => [],
                'innerHTML' => '',
                'innerContent' => [],
            ];
        }

        return do_blocks(serialize_block($block));
    }

    /**
     * 从主题的页面模板里找头尾实际引用的 template part，
     * 客户在 Site Editor 里换成其他名称的头尾时也能取对。
     */
    private static function find_template_part($area)
    {
        foreach (['page', 'index'] as $slug) {
            $template = get_block_template(get_stylesheet() . '//' . $slug, 'wp_template');
            if (!$template || empty($template->content)) {
                continue;
            }
            $block = self::search_blocks(parse_blocks($template->content), $area);
            if ($block !== null) {
                return $block;
            }
        }

        return null;
    }

    private static function search_blocks($blocks, $area)
    {
        foreach ($blocks as $block) {
            if ($block['blockName'] === 'core/template-part') {
                if (self::get_template_part_area($block['attrs']) === $area) {
                    return $block;
                }
                continue;
            }
            $found = self::search_blocks($block['innerBlocks'], $area);
            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }

    private static function get_template_part_area($attrs)
    {
        if (empty($attrs['slug'])) {
            return '';
        }
        $theme = !empty($attrs['theme']) ? $attrs['theme'] : get_stylesheet();
        $part = get_block_template($theme . '//' . $attrs['slug'], 'wp_template_part');

        return $part ? $part->area : '';
    }
}
