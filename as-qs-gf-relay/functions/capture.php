<?php

if (!defined('ABSPATH')) {
    exit;
}

function asqgfr_query_attributes(): array
{
    $query = isset($_SERVER['QUERY_STRING']) && is_string($_SERVER['QUERY_STRING'])
        ? wp_unslash($_SERVER['QUERY_STRING']) : '';
    if ($query === '') {
        return array();
    }

    $attributes = array();
    foreach (explode('&', $query) as $part) {
        if ($part === '') {
            continue;
        }
        $pair = explode('=', $part, 2);
        $key = asqgfr_clean_key(rawurldecode(str_replace('+', ' ', $pair[0])));
        if ($key === '') {
            continue;
        }
        $value = rawurldecode(str_replace('+', ' ', $pair[1] ?? ''));
        $attributes[] = array('key' => $key, 'value' => asqgfr_clean_value($value));
    }
    return $attributes;
}

function asqgfr_capture_request(): void
{
    if (is_admin() || (function_exists('wp_doing_ajax') && wp_doing_ajax()) ||
        (defined('REST_REQUEST') && REST_REQUEST)) {
        return;
    }

    $options = asqgfr_options();
    $payload = asqgfr_read_payload();
    $changed = false;

    if (!empty($options['capture_qs'])) {
        foreach (asqgfr_query_attributes() as $attribute) {
            $payload = asqgfr_add_observation($payload, 'qs', $attribute['key'], $attribute['value']);
            $changed = true;
        }
    }

    $allowed = asqgfr_server_fields();
    foreach ((array) ($options['server_keys'] ?? array()) as $key) {
        if (!isset($allowed[$key]) || !isset($_SERVER[$key]) || !is_scalar($_SERVER[$key])) {
            continue;
        }
        $value = asqgfr_clean_value(wp_unslash((string) $_SERVER[$key]));
        if ($value === '') {
            continue;
        }
        $payload = asqgfr_add_observation($payload, 'server', $key, $value);
        $changed = true;
    }

    if (!$changed) {
        return;
    }

    $payload = asqgfr_fit_payload($payload);
    $GLOBALS['asqgfr_payload'] = $payload;
    if (headers_sent()) {
        return;
    }

    $json = wp_json_encode($payload);
    if (!is_string($json)) {
        return;
    }
    setcookie(ASQGFR_COOKIE_NAME, $json, array(
        'expires' => time() + ASQGFR_COOKIE_TTL,
        'path' => '/',
        'secure' => is_ssl(),
        'httponly' => true,
        'samesite' => 'Lax',
    ));
    $_COOKIE[ASQGFR_COOKIE_NAME] = $json;
}
