<?php

namespace LoftyIDX\templates;

use LoftyIDX\includes\pages\LoftyIDXHomeValuationPage;

defined('ABSPATH') || exit;

$page = new LoftyIDXHomeValuationPage('module/md_home_valuation/index');

add_action('wp_head', [$page, 'injectMetaTags']);

$page->render();
