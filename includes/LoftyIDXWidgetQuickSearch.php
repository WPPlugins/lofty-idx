<?php

use LoftyIDX\includes\LoftyIDXFacades;
use LoftyIDX\includes\LoftyIDXHelpers;

class LoftyIDXWidgetQuickSearch extends WP_Widget {
    // 1. 构造函数：定义 Widget 名称、描述等
    public function __construct() {
        parent::__construct(
            'lofty_widget_quick_search', // Widget ID
            'LoftyQuickSearch', // Widget 名称
            array('description' => 'Create multiple styles of Listing Quick Search.')
        );
    }

    // 2. 显示 Widget 内容
    public function widget($args, $instance) {
        $labels = [];
        $layout = '';
        if(isset($instance['config'])) {
            $layout = $instance['config']->layout;
            $labels = array_map(function($item) {
                return $item->label;
            }, $instance['config']->quick_listing_filters);
        }
        LoftyIDXFacades::view('module/md_widget_quick_search/index',
            ['moduleId'=>$this->id,
             'data'=>json_encode($instance['config']),
             'layout'=> $layout,
             'labels'=> $labels]
        );
    }

    // 3. Widget 后台表单（用于设置 Widget 选项）
    public function form($instance) {
        $config = isset($instance['config']) ? $instance['config'] : [];
        LoftyIDXFacades::view('admin/widget/quick-search/index', ['moduleId'=>$this->id, 'data'=>json_encode($config)]);
    }

    // 4. 保存 Widget 设置
    public function update($new_instance, $old_instance) {
    }

}

// 注册 Widget
function register_lofty_widget() {
    register_widget('LoftyIDXWidgetQuickSearch');
}
function lofty_save_widget_callback() {
    $params = LoftyIDXHelpers::get_request_param();
    $path = ltrim($params['path'], '/');
    $method = strtolower(sanitize_key(isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET'));

    if ($method === 'post' && $path === 'widget/save/quickSearch') {
        $widget_id = $params['widget_id'];
        $config = $params['config'];
        $all_instances = get_option('widget_lofty_widget_quick_search', array());
        if (!isset($all_instances[$widget_id])) {
            $all_instances[$widget_id] = [];
        }
        $all_instances[$widget_id]['config'] = $config;
        update_option('widget_lofty_widget_quick_search', $all_instances);
        return respond(200, 'success', true);
    }
}

function respond($code, $message, $data = null)
{
        wp_send_json([
          'status' => [
            'code' => $code,
            'message' => $message,
          ],
          'data' => $data
        ]);
        wp_die();
}
add_action('widgets_init', 'register_lofty_widget');
add_action('wp_ajax_lofty_widget_save', 'lofty_save_widget_callback');
?>
