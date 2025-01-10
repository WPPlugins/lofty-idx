<?php

defined('ABSPATH') || exit;

if (isset($_GET['settings-updated'])) : ?>
  <div id="message" class="updated">
    <p><strong><?php esc_html('Settings saved.'); ?></strong></p>
  </div>
<?php endif; ?>
<div id="icon-options-general" class="icon32"></div>
<div class="wrap">
  <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
  <div id="poststuff" class="metabox-holder has-right-sidebar">
    <div id="post-body">
      <div id="post-body-content" class="has-sidebar-content">
        <form action="options.php" method="post">
          <?php
          // output security fields for the registered setting "wporg_options"
          settings_fields('lofty_idx_secret_key');
          $option = get_option('lofty_idx_secret_key');
          $defaults = array('lofty_idx_secret_key' => '');
          esc_html('<h4>Lofty IDX API Key</h4><p>For this plugin to be able to display properties, an API key is required.</p>');
          esc_html( '<p>API Key: <input name="lofty_idx_settings[lofty_idx_key]" id="lofty_idx_form" type="text" value="' . esc_attr( isset( $options['lofty_idx_key'] ) ? $options['lofty_idx_key'] : '' ) . '" size="40" /></p><hr>' );
          submit_button('Save Settings');
          ?>
        </form>
      </div>
    </div>
  </div>
</div>