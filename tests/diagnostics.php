<?php
/** Anonymous viewer output check without a WordPress installation. */
define('ABSPATH', __DIR__);
define('ASQGFR_COOKIE_NAME', 'as_qs_gf_relay');
function get_option($name, $default) { return array('capture_qs' => 1, 'server_keys' => array('HTTP_REFERER'), 'public_debug' => 1); }
function wp_parse_args($value, $defaults) { return array_merge($defaults, $value); }
function wp_unslash($value) { return stripslashes($value); }
function wp_json_encode($value, $flags = 0) { return json_encode($value, $flags); }
function sanitize_text_field($value) { return trim(strip_tags($value)); }
function __($value, $domain) { return $value; }
function esc_html__($value, $domain) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function esc_html_e($value, $domain) { echo esc_html__($value, $domain); }
function esc_html($value) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function esc_attr($value) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function esc_attr_e($value, $domain) { echo esc_attr($value); }
function esc_url($value) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function esc_js($value) { return addslashes($value); }
function admin_url($path) { return 'https://example.test/wp-admin/' . $path; }
function wp_nonce_field($action, $name) { echo '<input type="hidden" name="' . $name . '" value="test-nonce">'; }
function language_attributes() { echo 'lang="en"'; }
function nocache_headers() {}
function wp_date($format, $timestamp) { return gmdate('Y-m-d H:i:s', $timestamp) . ' UTC'; }
function wp_die($message) { throw new RuntimeException($message); }

$base = __DIR__ . '/../as-qs-gf-relay/functions/';
require $base . 'setup.php';
require $base . 'helpers.php';
require $base . 'diagnostics.php';
$_COOKIE[ASQGFR_COOKIE_NAME] = json_encode(array('version' => 3, 'observations' => array(
    array('s' => 'qs', 'k' => 'campaign', 'v' => 'First & Co', 't' => 1),
    array('s' => 'qs', 'k' => 'campaign', 'v' => 'Latest', 't' => 2),
    array('s' => 'server', 'k' => 'HTTP_REFERER', 'v' => 'https://first.example/path', 't' => 3),
    array('s' => 'server', 'k' => 'HTTP_REFERER', 'v' => 'https://latest.example/path', 't' => 4),
), 'visits' => array(array('page_id' => 123, 'visited_at' => 1796611727))));

ob_start();
register_shutdown_function(static function (): void {
    $html = ob_get_clean();
    if (substr_count($html, '<table>') !== 1 || substr_count($html, '<th scope="col">') !== 3 ||
        !preg_match('/<th scope="row">First<\/th>\s*<td><button[^>]*data-copy="qs_campaign_1"[^>]*>qs_campaign_1<\/button><\/td>\s*<td><button[^>]*data-copy="First &amp; Co"[^>]*>First &amp; Co<\/button>/s', $html) ||
        !preg_match('/<th scope="row">Latest<\/th>\s*<td><button[^>]*data-copy="qs_campaign_0"[^>]*>qs_campaign_0<\/button><\/td>\s*<td><button[^>]*data-copy="Latest"[^>]*>Latest<\/button>/s', $html) ||
        !preg_match('/data-copy="server_http_referer_1"[^>]*>server_http_referer_1<\/button>.*?data-copy="https:\/\/first\.example\/path"[^>]*>https:\/\/first\.example\/path<\/button>/s', $html) ||
        !preg_match('/data-copy="server_http_referer_0"[^>]*>server_http_referer_0<\/button>.*?data-copy="https:\/\/latest\.example\/path"[^>]*>https:\/\/latest\.example\/path<\/button>/s', $html) ||
        strpos($html, 'In Gravity Forms, enable') === false ||
        strpos($html, 'font: .875rem/1.5 system-ui') === false ||
        strpos($html, 'white-space: nowrap; overflow: hidden; text-overflow: ellipsis;') === false ||
        strpos($html, 'title="Click to copy: https://first.example/path"') === false ||
        strpos($html, 'Decoded JSON') !== false || strpos($html, 'Pages visited') !== false ||
        strpos($html, 'Clear this browser') === false || strpos($html, 'asqgfr_nonce') === false) {
        fwrite(STDERR, "Anonymous viewer output failed.\n");
        exit(1);
    }
    echo "Anonymous viewer renders First/Last, Key, Value with click-to-copy cells.\n";
});
asqgfr_render_diagnostics();
