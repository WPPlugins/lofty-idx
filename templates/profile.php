<?php

namespace LoftyIDX\templates;

use LoftyIDX\includes\pages\LoftyIDXProfilePage;

defined('ABSPATH') || exit;

$page = new LoftyIDXProfilePage('module/md_profile_page/index');
$page->render();
