<?php

namespace LoftyIDX\templates;

use LoftyIDX\includes\pages\LoftyIDXListingDetailPage;

defined('ABSPATH') || exit;

$page = new LoftyIDXListingDetailPage('module/md_listing_detail/index', ['enable_header'=> true, 'enable_footer'=>true]);
add_action('wp_head', [$page, 'injectMetaTags']);
$page->render();
