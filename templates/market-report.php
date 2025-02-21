<?php

namespace LoftyIDX\templates;

use LoftyIDX\includes\pages\LoftyIDXMarketReportPage;

defined('ABSPATH') || exit;

$page = new LoftyIDXMarketReportPage('module/md_market_report/index');

add_action('wp_head', [$page, 'injectMetaTags']);

$page->render();
