<?php

namespace LoftyIDX\templates;

use LoftyIDX\includes\pages\LoftyIDXListingDetailPage;

defined('ABSPATH') || exit;

$page = new LoftyIDXListingDetailPage('module/md_listing_detail/index', ['is_sold_page'=> true]);
$page->render();
