<?php

namespace LoftyIDX\templates;

use LoftyIDX\includes\pages\LoftyIDXPassWordResetPage;

defined('ABSPATH') || exit;

$page = new LoftyIDXPassWordResetPage('module/md_password_reset/index');

$page->render();
