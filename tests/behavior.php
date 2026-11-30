<?php
define('ABSPATH', __DIR__);
define('ASQGFR_COOKIE_NAME', 'as_qs_gf_relay');
define('ASQGFR_COOKIE_TTL', 90 * 86400);
function sanitize_text_field($value) { return trim(strip_tags($value)); }
function sanitize_key($value) { return strtolower(preg_replace('/[^a-z0-9_\-]/i', '', $value)); }
function wp_unslash($value) { return stripslashes($value); }
function wp_json_encode($value) { return json_encode($value); }
function wp_parse_args($value, $defaults) { return array_merge($defaults, $value); }
function get_option($name, $default) { return $GLOBALS['test_options'] ?? $default; }
function __($value, $domain) { return $value; }
function is_admin() { return false; }
function is_ssl() { return true; }

$base = __DIR__ . '/../as-qs-gf-relay/functions/';
require $base . 'setup.php';
require $base . 'helpers.php';
require $base . 'capture.php';
require $base . 'gravity-forms.php';
require $base . 'admin.php';

function check($condition, $message) {
    if (!$condition) { throw new RuntimeException($message); }
}

$GLOBALS['test_options'] = asqgfr_default_options();
$_SERVER['QUERY_STRING'] = 'value=first&value=second&another=x';
$_SERVER['HTTP_REFERER'] = 'https://example.org/start';
asqgfr_capture_request();
$payload = asqgfr_read_payload();
check(count($payload['observations']) === 4, 'Repeated query keys and referrer captured');
check(asqgfr_find_value($payload, 'qs', 'value', true) === 'first', 'First query value');
check(asqgfr_find_value($payload, 'qs', 'value', false) === 'second', 'Latest query value');
check(asqgfr_find_value($payload, 'server', 'HTTP_REFERER', true) === 'https://example.org/start', 'Referrer');

$field = (object) array('allowsPrepopulate' => true, 'adminLabel' => 'qs_value_1');
check(asqgfr_populate_field('fallback', $field, 'anything') === 'first', 'Gravity Forms first');
$field->adminLabel = 'qs_value_0';
check(asqgfr_populate_field('fallback', $field, 'anything') === 'second', 'Gravity Forms latest');
$field->adminLabel = 'server_http_referer_0';
check(asqgfr_populate_field('fallback', $field, 'anything') === 'https://example.org/start', 'Gravity Forms server');
$field->allowsPrepopulate = false;
check(asqgfr_populate_field('fallback', $field, 'anything') === 'fallback', 'Disabled population');

$payload = asqgfr_empty_payload();
for ($i = 0; $i < 100; $i++) {
    $payload = asqgfr_add_observation($payload, 'qs', 'value', (string) $i);
}
$payload = asqgfr_fit_payload($payload);
check(count($payload['observations']) <= 40, 'Timeline bounded');
check(asqgfr_find_value($payload, 'qs', 'value', true) === '0', 'First value survives trimming');
check(asqgfr_find_value($payload, 'qs', 'value', false) === '99', 'Latest value survives trimming');

$options = asqgfr_sanitize_options(array('server_keys' => array('REMOTE_ADDR', 'HTTP_AUTHORIZATION', array('bad'))));
check($options['server_keys'] === array('REMOTE_ADDR'), 'Server allowlist');
check($options['capture_qs'] === 0, 'Unchecked query capture');

echo "All relay behaviour checks passed.\n";
