<?php

namespace LoftyIDX\templates;

use LoftyIDX\includes\pages\LoftyIDXHomeValuationPage;

defined('ABSPATH') || exit;

$page = new LoftyIDXHomeValuationPage('module/md_home_valuation/index');

$page->render();
