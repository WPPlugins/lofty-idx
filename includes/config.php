<?php

defined('ABSPATH') || exit;

// The shared AES key that used to sign plugin requests is gone: requests are now signed with the
// site's own API key (VRP-1375). Kept as an empty config so LoftyIDX::$config still loads.
return [];