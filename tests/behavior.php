<?php
define('ABSPATH', __DIR__);
define('ASQGFR_COOKIE_NAME', 'as_qs_gf_relay');
define('ASQGFR_HISTORY_COOKIE_NAME', 'as_qs_gf_relay_history');
define('DAY_IN_SECONDS', 86400);
define('ASQGFR_COOKIE_TTL', 90 * 86400);
function sanitize_text_field($value) { return trim(strip_tags($value)); }
function sanitize_key($value) { return strtolower(preg_replace('/[^a-z0-9_\-]/i', '', $value)); }
function wp_unslash($value) { return stripslashes($value); }
function wp_json_encode($value) { return json_encode($value); }
function wp_parse_args($value, $defaults) { return array_merge($defaults, $value); }
function get_option($name, $default) { return $GLOBALS['test_options'] ?? $default; }
function __($value, $domain) { return $value; }
function is_admin() { return $GLOBALS['test_is_admin'] ?? false; }
function is_preview() { return $GLOBALS['test_is_preview'] ?? false; }
function is_singular() { return $GLOBALS['test_is_singular'] ?? false; }
function get_queried_object_id() { return $GLOBALS['test_page_id'] ?? 0; }
function get_post($id) { return (object) array('post_name' => 'page-' . $id, 'post_type' => 'page'); }
function is_ssl() { return true; }
function wp_parse_url($url, $part) { return parse_url($url, $part); }
function admin_url() { return 'https://example.test/wp-admin/'; }

$base = __DIR__ . '/../as-qs-gf-relay/functions/';
require $base . 'setup.php';
require $base . 'helpers.php';
require $base . 'capture.php';
require $base . 'gravity-forms.php';
require $base . 'admin.php';
require $base . 'diagnostics.php';

function check($condition, $message) {
    if (!$condition) { throw new RuntimeException($message); }
}

$GLOBALS['test_options'] = asqgfr_default_options();
$GLOBALS['test_is_singular'] = true;
$GLOBALS['test_page_id'] = 123;
$_SERVER['QUERY_STRING'] = 'value=first&value=second&another=x';
$_SERVER['HTTP_REFERER'] = 'https://example.org/start';
asqgfr_capture_request();
$payload = asqgfr_read_payload();
check(count($payload['observations']) === 4, 'Repeated query keys and referrer captured');
check(asqgfr_find_value($payload, 'qs', 'value', true) === 'first', 'First query value');
check(asqgfr_find_value($payload, 'qs', 'value', false) === 'second', 'Latest query value');
check(asqgfr_find_value($payload, 'server', 'HTTP_REFERER', true) === 'https://example.org/start', 'Referrer');
$history = asqgfr_read_history();
check(count($history['visits']) === 1 && $history['visits'][0]['id'] === 123 && $history['visits'][0]['name'] === 'page-123', 'First page visit captured in history cookie');
$rows = asqgfr_diagnostic_rows($payload);
check($rows[0]['first_label'] === 'qs_value_1' && $rows[0]['latest_label'] === 'qs_value_0', 'Copyable query labels');
check($rows[0]['first_value'] === 'first' && $rows[0]['latest_value'] === 'second', 'Readable first/latest values');

$field = (object) array('allowsPrepopulate' => true, 'inputName' => 'relay_value', 'adminLabel' => 'qs_value_1');
check(asqgfr_populate_field('fallback', $field, 'anything') === 'first', 'Gravity Forms first');
$field->adminLabel = 'qs_value_0';
check(asqgfr_populate_field('fallback', $field, 'anything') === 'second', 'Gravity Forms latest');
$field->adminLabel = 'server_http_referer_0';
check(asqgfr_populate_field('fallback', $field, 'anything') === 'https://example.org/start', 'Gravity Forms server');
$field->allowsPrepopulate = false;
check(asqgfr_populate_field('fallback', $field, 'anything') === 'fallback', 'Disabled population');
$field->allowsPrepopulate = true;
$field->inputName = '';
check(asqgfr_populate_field('fallback', $field, 'anything') === 'https://example.org/start', 'Existing input-level population remains supported');

$_SERVER['QUERY_STRING'] = 'value=third';
$_SERVER['HTTP_REFERER'] = 'https://example.test/wp-admin/site-editor.php?p=pattern';
asqgfr_capture_request();
$payload = asqgfr_read_payload();
check(asqgfr_find_value($payload, 'qs', 'value', false) === 'third', 'Frontend query still captured');
check(asqgfr_find_value($payload, 'server', 'HTTP_REFERER', false) === 'https://example.org/start', 'Internal admin referrer excluded');
check(count(asqgfr_read_history()['visits']) === 2, 'Repeated page visit captured');

$count = count($payload['observations']);
$GLOBALS['test_is_admin'] = true;
asqgfr_capture_request();
check(count(asqgfr_read_payload()['observations']) === $count, 'Admin request excluded');
check(count(asqgfr_read_history()['visits']) === 2, 'Admin visit excluded');
$GLOBALS['test_is_admin'] = false;
$GLOBALS['test_is_preview'] = true;
asqgfr_capture_request();
check(count(asqgfr_read_payload()['observations']) === $count, 'Editor preview excluded');
check(count(asqgfr_read_history()['visits']) === 2, 'Preview visit excluded');
$GLOBALS['test_is_preview'] = false;

$payload = asqgfr_empty_payload();
for ($i = 0; $i < 100; $i++) {
    $payload = asqgfr_add_observation($payload, 'qs', 'value', (string) $i);
}
$payload = asqgfr_fit_payload($payload);
check(count($payload['observations']) <= 40, 'Timeline bounded');
check(asqgfr_find_value($payload, 'qs', 'value', true) === '0', 'First value survives trimming');
check(asqgfr_find_value($payload, 'qs', 'value', false) === '99', 'Latest value survives trimming');
$history = asqgfr_empty_history();
for ($i = 0; $i < 25; $i++) {
    $history['visits'][] = asqgfr_history_visit($i + 1, time());
}
$history = asqgfr_fit_history($history);
check(count($history['visits']) === 20 && $history['visits'][0]['id'] === 6, 'Page visit history bounded');

$options = asqgfr_sanitize_options(array('server_keys' => array('REMOTE_ADDR', 'HTTP_AUTHORIZATION', array('bad'))));
check($options['server_keys'] === array('REMOTE_ADDR'), 'Server allowlist');
check($options['capture_qs'] === 0, 'Unchecked query capture');
check($options['public_debug'] === 0, 'Public viewer disabled unless selected');

unset($GLOBALS['asqgfr_payload']);
$_COOKIE[ASQGFR_COOKIE_NAME] = json_encode(array('version' => 1, 'observations' => array(array('s' => 'qs', 'k' => 'context', 'v' => 'edit', 't' => time()))));
$_SERVER['QUERY_STRING'] = '';
unset($_SERVER['HTTP_REFERER']);
asqgfr_capture_request();
$payload = asqgfr_read_payload();
check($payload['version'] === 3 && $payload['observations'] === array(), 'Old mixed-history cookie reset');
unset($GLOBALS['asqgfr_payload']);
$_COOKIE[ASQGFR_COOKIE_NAME] = json_encode(array('version' => 2, 'observations' => array(array('s' => 'qs', 'k' => 'campaign', 'v' => 'old', 't' => 1))));
$payload = asqgfr_read_payload();
check($payload['version'] === 3 && $payload['visits'] === array() && asqgfr_find_value($payload, 'qs', 'campaign', true) === 'old', 'Version 2 cookie history preserved');
unset($GLOBALS['asqgfr_payload']);
$_COOKIE[ASQGFR_COOKIE_NAME] = json_encode(asqgfr_empty_payload());
$_SERVER['QUERY_STRING'] = '';
$GLOBALS['test_options'] = array('capture_qs' => 0, 'server_keys' => array(), 'public_debug' => 0);
$GLOBALS['test_page_id'] = 456;
asqgfr_capture_request();
$payload = asqgfr_read_payload();
$history = asqgfr_read_history();
check($payload['observations'] === array() && $history['visits'][count($history['visits']) - 1]['id'] === 456, 'Page visit captured without query or server attributes');
check(asqgfr_clear_all_cookies() && !isset($_COOKIE[ASQGFR_COOKIE_NAME], $_COOKIE[ASQGFR_HISTORY_COOKIE_NAME]) && asqgfr_read_payload()['observations'] === array(), 'Viewer clear action removes both cookies');

$mapped_field = (object) array('allowsPrepopulate' => true, 'inputName' => 'campaign', 'adminLabel' => 'qs_campaign_0');
$form = array('fields' => array($mapped_field));
$history = asqgfr_empty_history();
$history['visits'][] = asqgfr_history_visit(777, time());
check(asqgfr_write_history($history), 'History cookie written before form submission');
$cookie_payload = asqgfr_empty_payload();
$cookie_payload = asqgfr_add_observation($cookie_payload, 'qs', 'campaign', 'old');
$_COOKIE[ASQGFR_COOKIE_NAME] = json_encode($cookie_payload);
unset($GLOBALS['asqgfr_payload'], $GLOBALS['asqgfr_request_cookie_payload']);
asqgfr_clear_after_submission(array('status' => 'spam'), $form);
check(isset($_COOKIE[ASQGFR_COOKIE_NAME]), 'Spam submission preserves cookie');
asqgfr_clear_after_submission(array('status' => 'active'), array('fields' => array((object) array('allowsPrepopulate' => true, 'inputName' => 'other', 'adminLabel' => 'qs_other_0'))));
check(isset($_COOKIE[ASQGFR_COOKIE_NAME]), 'Unrelated form preserves cookie');
$mapped_field->allowsPrepopulate = false;
asqgfr_clear_after_submission(array('status' => 'active'), $form);
check(isset($_COOKIE[ASQGFR_COOKIE_NAME]), 'Disabled dynamic population preserves cookie');
$mapped_field->allowsPrepopulate = true;
$mapped_field->inputName = '';
asqgfr_clear_after_submission(array('status' => 'active'), $form);
check(isset($_COOKIE[ASQGFR_COOKIE_NAME]), 'Missing parameter name preserves cookie');
$mapped_field->inputName = 'campaign';
asqgfr_clear_after_submission(array('status' => 'active'), $form);
check(!isset($_COOKIE[ASQGFR_COOKIE_NAME]), 'Successful mapped submission clears cookie');
check(isset($_COOKIE[ASQGFR_HISTORY_COOKIE_NAME]) && asqgfr_read_history()['visits'][0]['id'] === 777, 'Successful mapped submission preserves page history');
unset($GLOBALS['asqgfr_cookie_cleared_after_submission']);

$_COOKIE[ASQGFR_COOKIE_NAME] = json_encode($cookie_payload);
unset($GLOBALS['asqgfr_payload'], $GLOBALS['asqgfr_request_cookie_payload']);
$mapped_field->inputName = '';
$mapped_field->inputs = array(array('name' => 'campaign_part'));
asqgfr_clear_after_submission(array('status' => 'active'), $form);
check(!isset($_COOKIE[ASQGFR_COOKIE_NAME]), 'Input-level dynamic population clears cookie');
unset($GLOBALS['asqgfr_cookie_cleared_after_submission']);
$mapped_field->inputName = 'campaign';
unset($mapped_field->inputs);

$cookie_payload = asqgfr_empty_payload();
$cookie_payload = asqgfr_add_observation($cookie_payload, 'qs', 'unrelated', 'old');
$_COOKIE[ASQGFR_COOKIE_NAME] = json_encode($cookie_payload);
unset($GLOBALS['asqgfr_payload'], $GLOBALS['asqgfr_request_cookie_payload']);
$_SERVER['QUERY_STRING'] = 'campaign=new';
$GLOBALS['test_options'] = asqgfr_default_options();
asqgfr_capture_request();
asqgfr_clear_after_submission(array('status' => 'active'), $form);
check(isset($_COOKIE[ASQGFR_COOKIE_NAME]), 'Submission request query alone does not trigger clearing');

$cookie_payload = asqgfr_empty_payload();
$cookie_payload = asqgfr_add_observation($cookie_payload, 'qs', 'campaign', 'old');
$_COOKIE[ASQGFR_COOKIE_NAME] = json_encode($cookie_payload);
unset($GLOBALS['asqgfr_payload'], $GLOBALS['asqgfr_request_cookie_payload']);
asqgfr_capture_request();
asqgfr_clear_after_submission(array('status' => 'active'), $form);
check(!isset($_COOKIE[ASQGFR_COOKIE_NAME]), 'Successful mapped submission clears original cookie after request capture');
asqgfr_capture_request();
check(!isset($_COOKIE[ASQGFR_COOKIE_NAME]), 'Capture cannot recreate cookie after successful mapped submission');

unset($GLOBALS['asqgfr_cookie_cleared_after_submission'], $GLOBALS['asqgfr_history'], $GLOBALS['asqgfr_payload'], $GLOBALS['asqgfr_request_cookie_payload']);
unset($_COOKIE[ASQGFR_HISTORY_COOKIE_NAME]);
$legacy = asqgfr_empty_payload();
$legacy['visits'][] = array('page_id' => 321, 'visited_at' => time());
$legacy = asqgfr_add_observation($legacy, 'qs', 'campaign', 'old');
$_COOKIE[ASQGFR_COOKIE_NAME] = json_encode($legacy);
asqgfr_clear_after_submission(array('status' => 'active'), $form);
check(!isset($_COOKIE[ASQGFR_COOKIE_NAME]) && isset($_COOKIE[ASQGFR_HISTORY_COOKIE_NAME]) && asqgfr_read_history()['visits'][0]['id'] === 321, 'Legacy page history migrates before mapped submission clears relay cookie');

echo "All relay behaviour checks passed.\n";
