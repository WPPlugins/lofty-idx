<?php

namespace LoftyIDX\templates;

use LoftyIDX\includes\pages\LoftyIDXFeatureListingPage;

defined('ABSPATH') || exit;

$page = new LoftyIDXFeatureListingPage('module/md_feature_listing/index');

$page->render();
