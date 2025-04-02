<?php

namespace LoftyIDX\templates;

use LoftyIDX\includes\pages\LoftyIDXListingPage;

defined('ABSPATH') || exit;

$page = new LoftyIDXListingPage('module/md_result_listing/index', ['is_sold_page'=> true]);

$page->render();
