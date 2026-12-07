<?php

if (!defined('ABSPATH')) {
    exit;
}

function asqgfr_default_options(): array
{
    return array(
        'capture_qs' => 1,
        'server_keys' => array('HTTP_REFERER'),
        'public_debug' => 0,
    );
}

function asqgfr_activate(): void
{
    add_option('asqgfr_options', asqgfr_default_options());
}

function asqgfr_options(): array
{
    $saved = get_option('asqgfr_options', array());
    return wp_parse_args(is_array($saved) ? $saved : array(), asqgfr_default_options());
}

function asqgfr_server_fields(): array
{
    return array(
        'HTTP_REFERER' => __('Referrer URL (HTTP_REFERER)', 'as-qs-gf-relay'),
        'REQUEST_URI' => __('Request path and query (REQUEST_URI)', 'as-qs-gf-relay'),
        'HTTP_USER_AGENT' => __('Browser user agent (HTTP_USER_AGENT)', 'as-qs-gf-relay'),
        'HTTP_ACCEPT_LANGUAGE' => __('Browser languages (HTTP_ACCEPT_LANGUAGE)', 'as-qs-gf-relay'),
        'REMOTE_ADDR' => __('Visitor IP address (REMOTE_ADDR)', 'as-qs-gf-relay'),
    );
}
