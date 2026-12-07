<?php
/**
 * Plugin Name: AS QS GF Relay
 * Description: Captures selected request attributes and populates Gravity Forms fields from first or latest values.
 * Version: 0.1.11
 * Requires at least: 7.0
 * Requires PHP: 7.4
 * Update URI: https://github.com/cchatterton/as-qs-gf-relay
 * Author: AlphaSys
 * Author URI: https://alphasys.com.au
 * AlphaSys Controller API: 1
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: as-qs-gf-relay
 */

if (!defined('ABSPATH')) {
    exit;
}

define('ASQGFR_VERSION', '0.1.11');
define('ASQGFR_COOKIE_NAME', 'as_qs_gf_relay');
define('ASQGFR_HISTORY_COOKIE_NAME', 'as_qs_gf_relay_history');
define('ASQGFR_COOKIE_TTL', 90 * DAY_IN_SECONDS);
define('ASQGFR_PLUGIN_FILE', __FILE__);
define('ASQGFR_PLUGIN_DIR', plugin_dir_path(__FILE__));

require_once ASQGFR_PLUGIN_DIR . 'functions/helpers.php';
require_once ASQGFR_PLUGIN_DIR . 'functions/setup.php';
require_once ASQGFR_PLUGIN_DIR . 'functions/capture.php';
require_once ASQGFR_PLUGIN_DIR . 'functions/admin.php';
require_once ASQGFR_PLUGIN_DIR . 'functions/gravity-forms.php';
require_once ASQGFR_PLUGIN_DIR . 'functions/diagnostics.php';
require_once ASQGFR_PLUGIN_DIR . 'functions/controller-client.php';

register_activation_hook(__FILE__, 'asqgfr_activate');
add_action('template_redirect', 'asqgfr_capture_request', 1);
add_action('wp_ajax_asqgfr_view', 'asqgfr_render_diagnostics');
add_action('wp_ajax_nopriv_asqgfr_view', 'asqgfr_render_diagnostics');
add_filter('gform_field_value', 'asqgfr_populate_field', 10, 3);
add_action('gform_after_submission', 'asqgfr_clear_after_submission', 10, 2);
add_action('admin_init', 'asqgfr_register_settings');
add_action('admin_menu', 'asqgfr_add_settings_page');

asuc_client_register(__FILE__, 'as-qs-gf-relay');
