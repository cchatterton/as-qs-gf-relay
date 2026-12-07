<?php
/** Clear-button request check without a WordPress installation. */
define('ABSPATH', __DIR__);
define('ASQGFR_COOKIE_NAME', 'as_qs_gf_relay');
define('ASQGFR_HISTORY_COOKIE_NAME', 'as_qs_gf_relay_history');
define('DAY_IN_SECONDS', 86400);
function get_option($name, $default) { return array('public_debug' => 1); }
function wp_parse_args($value, $defaults) { return array_merge($defaults, $value); }
function wp_unslash($value) { return stripslashes($value); }
function sanitize_text_field($value) { return trim(strip_tags($value)); }
function __($value, $domain) { return $value; }
function esc_html__($value, $domain) { return $value; }
function is_ssl() { return true; }
function admin_url($path) { return 'https://example.test/wp-admin/' . $path; }
function check_ajax_referer($action, $name) { $GLOBALS['checked_nonce'] = $action === 'asqgfr_clear_cookie' && $name === 'asqgfr_nonce'; }
function wp_safe_redirect($url) { $GLOBALS['redirect_url'] = $url; }
function wp_die($message) { throw new RuntimeException($message); }

$base = __DIR__ . '/../as-qs-gf-relay/functions/';
require $base . 'setup.php';
require $base . 'helpers.php';
require $base . 'diagnostics.php';

$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST['asqgfr_clear'] = '1';
$_COOKIE[ASQGFR_COOKIE_NAME] = '{"version":2,"observations":[]}';
$_COOKIE[ASQGFR_HISTORY_COOKIE_NAME] = '{"version":1,"visits":[]}';

register_shutdown_function(static function (): void {
    if (empty($GLOBALS['checked_nonce']) || isset($_COOKIE[ASQGFR_COOKIE_NAME]) || isset($_COOKIE[ASQGFR_HISTORY_COOKIE_NAME]) ||
        ($GLOBALS['redirect_url'] ?? '') !== 'https://example.test/wp-admin/admin-ajax.php?action=asqgfr_view&cleared=1') {
        fwrite(STDERR, "Clear-button request failed.\n");
        exit(1);
    }
    echo "Clear-button request checks nonce, deletes cookie, and redirects.\n";
});
asqgfr_render_diagnostics();
