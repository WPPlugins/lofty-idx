<?php

namespace LoftyIDX\templates;

use LoftyIDX\includes\pages\LoftyIDXFeatureListingPage;

defined('ABSPATH') || exit;

$page = new LoftyIDXFeatureListingPage('module/md_feature_listing/index');

// hook: inject meta tags to page header
add_action('wp_head', [$page, 'injectMetaTags']);

$page->render();
