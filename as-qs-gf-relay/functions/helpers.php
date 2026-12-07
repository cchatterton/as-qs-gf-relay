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

function asqgfr_add_visit(array $payload, int $page_id): array
{
    $payload['visits'][] = array('page_id' => $page_id, 'visited_at' => time());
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
