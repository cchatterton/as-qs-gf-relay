<?php
/** Anonymous viewer output check without a WordPress installation. */
define('ABSPATH', __DIR__);
define('ASQGFR_COOKIE_NAME', 'as_qs_gf_relay');
function get_option($name, $default) { return array('capture_qs' => 1, 'server_keys' => array(), 'public_debug' => 1); }
function wp_parse_args($value, $defaults) { return array_merge($defaults, $value); }
function wp_unslash($value) { return stripslashes($value); }
function wp_json_encode($value, $flags = 0) { return json_encode($value, $flags); }
function sanitize_text_field($value) { return trim(strip_tags($value)); }
function __($value, $domain) { return $value; }
function esc_html__($value, $domain) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function esc_html_e($value, $domain) { echo esc_html__($value, $domain); }
function esc_html($value) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function esc_url($value) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function esc_js($value) { return addslashes($value); }
function admin_url($path) { return 'https://example.test/wp-admin/' . $path; }
function wp_nonce_field($action, $name) { echo '<input type="hidden" name="' . $name . '" value="test-nonce">'; }
function language_attributes() { echo 'lang="en"'; }
function nocache_headers() {}
function wp_die($message) { throw new RuntimeException($message); }

$base = __DIR__ . '/../as-qs-gf-relay/functions/';
require $base . 'setup.php';
require $base . 'helpers.php';
require $base . 'diagnostics.php';
$_COOKIE[ASQGFR_COOKIE_NAME] = json_encode(array('version' => 2, 'observations' => array(
    array('s' => 'qs', 'k' => 'campaign', 'v' => 'First & Co', 't' => 1),
    array('s' => 'qs', 'k' => 'campaign', 'v' => 'Latest', 't' => 2),
)));

ob_start();
register_shutdown_function(static function (): void {
    $html = ob_get_clean();
    if (substr_count($html, '<th scope="col">') !== 4 ||
        !preg_match('/<th scope="row"><code>qs_campaign_1<\/code><\/th>\s*<td>First &amp; Co<\/td>\s*<td><code>qs_campaign_0<\/code><\/td>\s*<td>Latest<\/td>/s', $html) ||
        strpos($html, 'enable') === false || strpos($html, '&quot;observations&quot;') === false ||
        strpos($html, 'Clear this browser') === false || strpos($html, 'asqgfr_nonce') === false) {
        fwrite(STDERR, "Anonymous viewer output failed.\n");
        exit(1);
    }
    echo "Anonymous viewer renders four columns, instructions, and decoded JSON.\n";
});
asqgfr_render_diagnostics();
