<?php

if (!defined('ABSPATH')) {
    exit;
}

function asqgfr_diagnostic_rows(array $payload): array
{
    $rows = array();
    foreach ($payload['observations'] as $item) {
        $identity = $item['s'] . "\0" . $item['k'];
        if (!isset($rows[$identity])) {
            $prefix = $item['s'] === 'server' ? 'server_' . strtolower($item['k']) : 'qs_' . $item['k'];
            $rows[$identity] = array(
                'source' => $item['s'],
                'key' => $item['k'],
                'first_label' => $prefix . '_1',
                'first_value' => $item['v'],
                'latest_label' => $prefix . '_0',
                'latest_value' => $item['v'],
            );
        }
        $rows[$identity]['latest_value'] = $item['v'];
    }
    return array_values($rows);
}

function asqgfr_render_diagnostics(): void
{
    if (empty(asqgfr_options()['public_debug'])) {
        wp_die(
            esc_html__('Cookie viewer is disabled. An administrator can enable it under Settings → AS QS GF Relay.', 'as-qs-gf-relay'),
            esc_html__('AS QS GF Relay', 'as-qs-gf-relay'),
            array('response' => 403)
        );
    }

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['asqgfr_clear'])) {
        check_ajax_referer('asqgfr_clear_cookie', 'asqgfr_nonce');
        if (!asqgfr_clear_cookie()) {
            wp_die(
                esc_html__('The cookie could not be cleared. Please try again.', 'as-qs-gf-relay'),
                esc_html__('AS QS GF Relay', 'as-qs-gf-relay'),
                array('response' => 500)
            );
        }
        wp_safe_redirect(admin_url('admin-ajax.php?action=asqgfr_view&cleared=1'));
        exit;
    }

    $options = asqgfr_options();
    $payload = asqgfr_read_payload();
    $rows = array('qs' => array(), 'server' => array());
    foreach (asqgfr_diagnostic_rows($payload) as $row) {
        $rows[$row['source']][] = $row;
    }
    $json = wp_json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    nocache_headers();
    header('Content-Type: text/html; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    ?>
    <!doctype html>
    <html <?php language_attributes(); ?>>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?php esc_html_e('AS QS GF Relay cookie viewer', 'as-qs-gf-relay'); ?></title>
        <style>
            body { max-width: 64rem; margin: 2rem auto; padding: 0 1rem; font-family: system-ui, sans-serif; line-height: 1.5; }
            table { width: 100%; min-width: 44rem; border-collapse: collapse; }
            th, td { padding: .5rem; border: .0625rem solid #ccc; text-align: left; vertical-align: top; overflow-wrap: anywhere; }
            code, pre { overflow-wrap: anywhere; white-space: pre-wrap; }
            pre { padding: 1rem; background: #f5f5f5; }
            .asqgfr-scroll { overflow-x: auto; }
        </style>
    </head>
    <body>
        <h1><?php esc_html_e('AS QS GF Relay cookie viewer', 'as-qs-gf-relay'); ?></h1>
        <p><?php esc_html_e('This page shows only the cookie sent by this browser. Visit frontend pages to collect values, then refresh this page. Admin pages, REST requests, and editor previews are not tracked.', 'as-qs-gf-relay'); ?></p>
        <p><?php esc_html_e('The viewer URL uses WordPress admin-ajax.php so it works without a login and avoids page caching. Opening this viewer does not add an observation.', 'as-qs-gf-relay'); ?></p>
        <p><?php esc_html_e('In Gravity Forms, enable “Allow field to be populated dynamically” and enter a Parameter Name. Copy a label below into the field’s Admin Field Label. The _1 label uses the first value; _0 uses the latest.', 'as-qs-gf-relay'); ?></p>
        <?php if (isset($_GET['cleared']) && is_scalar($_GET['cleared']) && (string) wp_unslash($_GET['cleared']) === '1') : ?>
            <p role="status"><?php esc_html_e('This browser’s relay cookie was cleared.', 'as-qs-gf-relay'); ?></p>
        <?php endif; ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-ajax.php?action=asqgfr_view')); ?>" onsubmit="return confirm('<?php echo esc_js(__('Clear this browser’s relay cookie and its first and latest values?', 'as-qs-gf-relay')); ?>');">
            <?php wp_nonce_field('asqgfr_clear_cookie', 'asqgfr_nonce'); ?>
            <button type="submit" name="asqgfr_clear" value="1"><?php esc_html_e('Clear this browser’s cookie', 'as-qs-gf-relay'); ?></button>
        </form>
        <?php foreach ($rows as $source => $section_rows) : ?>
            <h2><?php echo esc_html($source === 'server' ? __('Server attributes', 'as-qs-gf-relay') : __('Query-string attributes', 'as-qs-gf-relay')); ?></h2>
            <?php if (!$section_rows) : ?>
                <?php if ($source === 'server' && empty($options['server_keys'])) : ?>
                    <p><?php esc_html_e('No server attributes are selected under Settings → AS QS GF Relay.', 'as-qs-gf-relay'); ?></p>
                <?php elseif ($source === 'server') : ?>
                    <p><?php esc_html_e('No selected server values have been recorded for this browser. A referrer is present only when the browser sends HTTP_REFERER. Visit a frontend page after following a link, then refresh this viewer.', 'as-qs-gf-relay'); ?></p>
                <?php else : ?>
                    <p><?php esc_html_e('No query-string values have been recorded for this browser. Visit a frontend URL with a query string, then refresh this viewer.', 'as-qs-gf-relay'); ?></p>
                <?php endif; ?>
            <?php else : ?>
                <div class="asqgfr-scroll">
                    <table>
                        <caption><?php echo esc_html($source === 'server' ? __('Server values for Gravity Forms', 'as-qs-gf-relay') : __('Query-string values for Gravity Forms', 'as-qs-gf-relay')); ?></caption>
                        <thead><tr>
                            <th scope="col"><?php esc_html_e('First (_1) key', 'as-qs-gf-relay'); ?></th>
                            <th scope="col"><?php esc_html_e('First (_1) value', 'as-qs-gf-relay'); ?></th>
                            <th scope="col"><?php esc_html_e('Latest (_0) key', 'as-qs-gf-relay'); ?></th>
                            <th scope="col"><?php esc_html_e('Latest (_0) value', 'as-qs-gf-relay'); ?></th>
                        </tr></thead>
                        <tbody>
                            <?php foreach ($section_rows as $row) : ?>
                                <tr>
                                    <th scope="row"><code><?php echo esc_html($row['first_label']); ?></code></th>
                                    <td><?php echo esc_html($row['first_value']); ?></td>
                                    <td><code><?php echo esc_html($row['latest_label']); ?></code></td>
                                    <td><?php echo esc_html($row['latest_value']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
        <h2><?php esc_html_e('Pages visited', 'as-qs-gf-relay'); ?></h2>
        <?php if (!$payload['visits']) : ?>
            <p><?php esc_html_e('No page visits are stored for this browser yet. Visit a frontend page or post with an ID, then refresh this viewer.', 'as-qs-gf-relay'); ?></p>
        <?php else : ?>
            <table>
                <thead><tr>
                    <th scope="col"><?php esc_html_e('Page ID', 'as-qs-gf-relay'); ?></th>
                    <th scope="col"><?php esc_html_e('Date visited', 'as-qs-gf-relay'); ?></th>
                </tr></thead>
                <tbody>
                    <?php foreach ($payload['visits'] as $visit) : ?>
                        <tr>
                            <th scope="row"><?php echo esc_html((string) $visit['page_id']); ?></th>
                            <td><?php echo esc_html(wp_date('Y-m-d H:i:s T', $visit['visited_at'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        <h2><?php esc_html_e('Decoded JSON', 'as-qs-gf-relay'); ?></h2>
        <pre><?php echo esc_html(is_string($json) ? $json : '{}'); ?></pre>
    </body>
    </html>
    <?php
    exit;
}
