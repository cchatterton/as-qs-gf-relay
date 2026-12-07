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

function asqgfr_is_internal_admin_referrer(string $url): bool
{
    $host = wp_parse_url($url, PHP_URL_HOST);
    $admin_host = wp_parse_url(admin_url(), PHP_URL_HOST);
    $path = wp_parse_url($url, PHP_URL_PATH);
    $admin_path = wp_parse_url(admin_url(), PHP_URL_PATH);

    if (!is_string($host) || !is_string($admin_host) || strcasecmp($host, $admin_host) !== 0 ||
        !is_string($path) || !is_string($admin_path)) {
        return false;
    }

    $admin_path = rtrim($admin_path, '/');
    return $path === $admin_path || strpos($path, $admin_path . '/') === 0;
}

function asqgfr_capture_request(): void
{
    if (!empty($GLOBALS['asqgfr_cookie_cleared_after_submission']) || is_admin() ||
        (function_exists('wp_doing_ajax') && wp_doing_ajax()) ||
        (defined('REST_REQUEST') && REST_REQUEST) || (function_exists('is_preview') && is_preview()) ||
        (function_exists('is_feed') && is_feed())) {
        return;
    }

    $options = asqgfr_options();
    $payload = asqgfr_read_payload();
    $GLOBALS['asqgfr_request_cookie_payload'] = $payload;
    $changed = !empty($GLOBALS['asqgfr_cookie_needs_reset']);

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
        if ($key === 'HTTP_REFERER' && asqgfr_is_internal_admin_referrer($value)) {
            continue;
        }
        $payload = asqgfr_add_observation($payload, 'server', $key, $value);
        $changed = true;
    }

    if (is_singular()) {
        $page_id = get_queried_object_id();
        if ($page_id > 0) {
            $history = asqgfr_read_history();
            $history['visits'][] = asqgfr_history_visit($page_id, time());
            if (asqgfr_write_history($history) && $payload['visits']) {
                $payload['visits'] = array();
                $changed = true;
            }
        }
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
    setcookie(ASQGFR_COOKIE_NAME, $json, asqgfr_cookie_options(time() + ASQGFR_COOKIE_TTL));
    $_COOKIE[ASQGFR_COOKIE_NAME] = $json;
}
