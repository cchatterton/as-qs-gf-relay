<?php

if (!defined('ABSPATH')) {
    exit;
}

function asqgfr_populate_field($value, $field, $name)
{
    if (!is_object($field) || empty($field->allowsPrepopulate)) {
        return $value;
    }

    $label = isset($field->adminLabel) ? trim((string) $field->adminLabel) : '';
    if (!preg_match('/^(qs|server)_(.+)_([01])$/', $label, $matches)) {
        return $value;
    }

    $source = $matches[1];
    $key = $matches[2];
    if ($source === 'server') {
        $key = strtoupper($key);
        if (!array_key_exists($key, asqgfr_server_fields())) {
            return $value;
        }
    }

    $found = asqgfr_find_value(asqgfr_read_payload(), $source, $key, $matches[3] === '1');
    return $found === null ? $value : $found;
}
