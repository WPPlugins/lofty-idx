<?php
/*
Template Name: Include Lofty Listing Page
Template Post Type: page
*/
use LoftyIDX\includes\pages\LoftyIDXListingPage;
defined('ABSPATH') || exit;
$page = new LoftyIDXListingPage('module/md_result_listing/index');
get_header();
?>

<div class="page-content">
    <div class="wordpress-page-content">
        <?php
        // 输出当前页面的 WordPress 内容
        if (have_posts()) {
            while (have_posts()) {
                the_post();
                the_content();
            }
        }
        ?>
    </div>

    <div class="lofty-idx-plugin-content lofty-not-page-key">
        <?php
        $page->render();
        ?>
    </div>
</div>

<?php
get_footer();  // 加载 WordPress 页脚
?>
