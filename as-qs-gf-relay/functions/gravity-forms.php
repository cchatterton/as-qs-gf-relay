<?php

if (!defined('ABSPATH')) {
    exit;
}

function asqgfr_cookie_value_for_field($field, array $payload): ?string
{
    if (!is_object($field) || empty($field->allowsPrepopulate)) {
        return null;
    }

    $label = isset($field->adminLabel) ? trim((string) $field->adminLabel) : '';
    if (!preg_match('/^(qs|server)_(.+)_([01])$/', $label, $matches)) {
        return null;
    }

    $source = $matches[1];
    $key = $matches[2];
    if ($source === 'server') {
        $key = strtoupper($key);
        if (!array_key_exists($key, asqgfr_server_fields())) {
            return null;
        }
    }

    return asqgfr_find_value($payload, $source, $key, $matches[3] === '1');
}

function asqgfr_field_has_parameter($field): bool
{
    if (!is_object($field)) {
        return false;
    }
    if (!empty($field->inputName)) {
        return true;
    }
    foreach ((array) ($field->inputs ?? array()) as $input) {
        if (is_array($input) && !empty($input['name'])) {
            return true;
        }
    }
    return false;
}

function asqgfr_populate_field($value, $field, $name)
{
    $found = asqgfr_cookie_value_for_field($field, asqgfr_read_payload());
    return $found === null ? $value : $found;
}

function asqgfr_clear_after_submission($entry, $form): void
{
    if (!is_array($entry) || ($entry['status'] ?? '') === 'spam' || !is_array($form) ||
        !is_array($form['fields'] ?? null) || !isset($_COOKIE[ASQGFR_COOKIE_NAME])) {
        return;
    }

    $payload = $GLOBALS['asqgfr_request_cookie_payload'] ?? asqgfr_read_payload();
    foreach ($form['fields'] as $field) {
        if (!asqgfr_field_has_parameter($field)) {
            continue;
        }
        $found = asqgfr_cookie_value_for_field($field, $payload);
        if ($found !== null && $found !== '') {
            $history = asqgfr_read_history();
            if ($history['visits'] && !asqgfr_write_history($history)) {
                return;
            }
            if (asqgfr_clear_cookie()) {
                $GLOBALS['asqgfr_cookie_cleared_after_submission'] = true;
            }
            return;
        }
    }
}
