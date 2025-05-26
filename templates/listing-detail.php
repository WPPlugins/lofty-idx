<?php

namespace LoftyIDX\templates;

use LoftyIDX\includes\pages\LoftyIDXListingDetailPage;

defined('ABSPATH') || exit;

$page = new LoftyIDXListingDetailPage('module/md_listing_detail/index');
$page->render();
