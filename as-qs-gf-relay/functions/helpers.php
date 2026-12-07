<?php

if (!defined('ABSPATH')) {
    exit;
}

function asqgfr_empty_payload(): array
{
    return array('version' => 3, 'observations' => array(), 'visits' => array());
}

function asqgfr_cookie_options(int $expires): array
{
    return array(
        'expires' => $expires,
        'path' => '/',
        'secure' => is_ssl(),
        'httponly' => true,
        'samesite' => 'Lax',
    );
}

function asqgfr_clear_cookie(): bool
{
    if (headers_sent() || !setcookie(ASQGFR_COOKIE_NAME, '', asqgfr_cookie_options(time() - DAY_IN_SECONDS))) {
        return false;
    }
    unset($_COOKIE[ASQGFR_COOKIE_NAME], $GLOBALS['asqgfr_payload'], $GLOBALS['asqgfr_cookie_needs_reset'], $GLOBALS['asqgfr_request_cookie_payload']);
    return true;
}

function asqgfr_empty_history(): array
{
    return array('version' => 1, 'visits' => array());
}

function asqgfr_history_visit(int $post_id, int $visited_at): array
{
    $post = get_post($post_id);
    return array(
        'id' => $post_id,
        'type' => is_object($post) ? sanitize_key((string) ($post->post_type ?? '')) : '',
        'name' => is_object($post) ? asqgfr_clean_value((string) ($post->post_name ?? '')) : '',
        't' => $visited_at,
    );
}

function asqgfr_read_history(): array
{
    if (isset($GLOBALS['asqgfr_history'])) {
        return $GLOBALS['asqgfr_history'];
    }

    $raw = isset($_COOKIE[ASQGFR_HISTORY_COOKIE_NAME]) && is_string($_COOKIE[ASQGFR_HISTORY_COOKIE_NAME])
        ? wp_unslash($_COOKIE[ASQGFR_HISTORY_COOKIE_NAME]) : '';
    $decoded = $raw !== '' ? json_decode($raw, true) : null;
    $history = asqgfr_empty_history();
    if (is_array($decoded) && ($decoded['version'] ?? null) === 1 && is_array($decoded['visits'] ?? null)) {
        foreach (array_slice($decoded['visits'], -20) as $visit) {
            if (!is_array($visit) || !is_numeric($visit['id'] ?? null) || !is_numeric($visit['t'] ?? null)) {
                continue;
            }
            $id = (int) $visit['id'];
            $time = (int) $visit['t'];
            if ($id > 0 && $time > 0) {
                $history['visits'][] = array(
                    'id' => $id,
                    'type' => sanitize_key((string) ($visit['type'] ?? '')),
                    'name' => asqgfr_clean_value((string) ($visit['name'] ?? '')),
                    't' => $time,
                );
            }
        }
        return $GLOBALS['asqgfr_history'] = $history;
    }

    // Earlier releases kept page IDs and dates in the relay cookie.
    foreach (asqgfr_read_payload()['visits'] as $visit) {
        $history['visits'][] = asqgfr_history_visit($visit['page_id'], $visit['visited_at']);
    }
    return $GLOBALS['asqgfr_history'] = $history;
}

function asqgfr_fit_history(array $history): array
{
    $history['visits'] = array_slice($history['visits'], -20);
    while ($history['visits'] && asqgfr_encoded_size($history) > 3500) {
        array_shift($history['visits']);
    }
    return $history;
}

function asqgfr_write_history(array $history): bool
{
    if (headers_sent()) {
        return false;
    }
    $history = asqgfr_fit_history($history);
    $json = wp_json_encode($history);
    if (!is_string($json) || !setcookie(ASQGFR_HISTORY_COOKIE_NAME, $json, asqgfr_cookie_options(time() + ASQGFR_COOKIE_TTL))) {
        return false;
    }
    $GLOBALS['asqgfr_history'] = $history;
    $_COOKIE[ASQGFR_HISTORY_COOKIE_NAME] = $json;
    return true;
}

function asqgfr_clear_all_cookies(): bool
{
    if (headers_sent()) {
        return false;
    }
    $relay_cleared = asqgfr_clear_cookie();
    $history_cleared = setcookie(ASQGFR_HISTORY_COOKIE_NAME, '', asqgfr_cookie_options(time() - DAY_IN_SECONDS));
    if ($history_cleared) {
        unset($_COOKIE[ASQGFR_HISTORY_COOKIE_NAME], $GLOBALS['asqgfr_history']);
    }
    return $relay_cleared && $history_cleared;
}

function asqgfr_clean_key($key): string
{
    if (!is_string($key)) {
        return '';
    }
    $key = sanitize_text_field($key);
    return $key !== '' && strlen($key) <= 80 ? $key : '';
}

function asqgfr_clean_value($value): string
{
    $characters = preg_split('//u', sanitize_text_field((string) $value), -1, PREG_SPLIT_NO_EMPTY);
    return is_array($characters) ? implode('', array_slice($characters, 0, 200)) : '';
}

function asqgfr_read_payload(): array
{
    if (isset($GLOBALS['asqgfr_payload'])) {
        return $GLOBALS['asqgfr_payload'];
    }

    $raw = isset($_COOKIE[ASQGFR_COOKIE_NAME]) && is_string($_COOKIE[ASQGFR_COOKIE_NAME])
        ? wp_unslash($_COOKIE[ASQGFR_COOKIE_NAME]) : '';
    $decoded = $raw !== '' ? json_decode($raw, true) : null;
    $payload = asqgfr_empty_payload();

    if (!is_array($decoded) || !in_array($decoded['version'] ?? null, array(2, 3), true) || !is_array($decoded['observations'] ?? null)) {
        if ($raw !== '') {
            $GLOBALS['asqgfr_cookie_needs_reset'] = true;
        }
        return $payload;
    }

    foreach (array_slice($decoded['observations'], -100) as $item) {
        if (!is_array($item) || !in_array($item['s'] ?? null, array('qs', 'server'), true)) {
            continue;
        }
        $key = asqgfr_clean_key($item['k'] ?? null);
        if ($key === '' || !is_scalar($item['v'] ?? null)) {
            continue;
        }
        $payload['observations'][] = array(
            's' => $item['s'],
            'k' => $key,
            'v' => asqgfr_clean_value($item['v']),
            't' => max(0, (int) ($item['t'] ?? 0)),
        );
    }
    if (is_array($decoded['visits'] ?? null)) {
        foreach (array_slice($decoded['visits'], -20) as $visit) {
            if (!is_array($visit) || !is_numeric($visit['page_id'] ?? null) || !is_numeric($visit['visited_at'] ?? null)) {
                continue;
            }
            $page_id = (int) $visit['page_id'];
            $visited_at = (int) $visit['visited_at'];
            if ($page_id > 0 && $visited_at > 0) {
                $payload['visits'][] = array('page_id' => $page_id, 'visited_at' => $visited_at);
            }
        }
    }
    return $payload;
}

function asqgfr_add_observation(array $payload, string $source, string $key, string $value): array
{
    $payload['observations'][] = array('s' => $source, 'k' => $key, 'v' => $value, 't' => time());
    return $payload;
}

function asqgfr_encoded_size(array $payload): int
{
    return strlen(rawurlencode((string) wp_json_encode($payload)));
}

function asqgfr_fit_payload(array $payload): array
{
    $payload['visits'] = array_slice($payload['visits'], -20);
    while (count($payload['observations']) > 40 || asqgfr_encoded_size($payload) > 3500) {
        if (asqgfr_encoded_size($payload) > 3500 && $payload['visits']) {
            array_shift($payload['visits']);
            continue;
        }
        if (!$payload['observations']) {
            break;
        }
        $items = $payload['observations'];
        $first = array();
        $last = array();
        foreach ($items as $index => $item) {
            $identity = $item['s'] . "\0" . $item['k'];
            if (!isset($first[$identity])) {
                $first[$identity] = $index;
            }
            $last[$identity] = $index;
        }

        $remove = null;
        foreach ($items as $index => $item) {
            $identity = $item['s'] . "\0" . $item['k'];
            if ($index !== $first[$identity] && $index !== $last[$identity]) {
                $remove = $index;
                break;
            }
        }

        if ($remove !== null) {
            array_splice($payload['observations'], $remove, 1);
            continue;
        }

        // The cookie cannot retain unlimited distinct keys. Drop the oldest key as a unit.
        $oldest = $items[0]['s'] . "\0" . $items[0]['k'];
        $payload['observations'] = array_values(array_filter($items, static function (array $item) use ($oldest): bool {
            return $item['s'] . "\0" . $item['k'] !== $oldest;
        }));
        if (empty($payload['observations'])) {
            break;
        }
    }
    return $payload;
}

function asqgfr_find_value(array $payload, string $source, string $key, bool $first): ?string
{
    $items = $payload['observations'];
    if (!$first) {
        $items = array_reverse($items);
    }
    foreach ($items as $item) {
        if ($item['s'] === $source && $item['k'] === $key) {
            return $item['v'];
        }
    }
    return null;
}
