<?php

namespace LoftyIDX\templates;

use LoftyIDX\includes\pages\LoftyIDXMarketReportPage;

defined('ABSPATH') || exit;

$page = new LoftyIDXMarketReportPage('module/md_market_report/index');

$page->render();
