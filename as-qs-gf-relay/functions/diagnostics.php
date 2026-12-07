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

    $rows = asqgfr_diagnostic_rows(asqgfr_read_payload());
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
            body { max-width: 70rem; margin: 2rem auto; padding: 0 1rem; font-family: system-ui, sans-serif; line-height: 1.5; color: #1d2327; }
            form { margin: 1.5rem 0; }
            table { width: 100%; border-collapse: collapse; table-layout: fixed; }
            th, td { padding: .75rem; border: .0625rem solid #d3d8dc; text-align: left; vertical-align: top; }
            thead { background: #f1f4f6; }
            tbody:nth-of-type(even) { background: #f8fafb; }
            tbody + tbody tr:first-child th, tbody + tbody tr:first-child td { border-top-width: .15rem; }
            td { overflow-wrap: anywhere; }
            code { font-size: .9rem; overflow-wrap: anywhere; }
            .asqgfr-key { display: flex; flex-wrap: wrap; align-items: center; gap: .35rem .6rem; }
            .asqgfr-phase { font-size: .75rem; color: #50575e; text-transform: uppercase; letter-spacing: .04em; }
            .asqgfr-copy { cursor: pointer; padding: .15rem .5rem; }
            @media (max-width: 40rem) {
                table, tbody, tr, th, td { display: block; width: 100%; box-sizing: border-box; }
                colgroup, thead { display: none; }
                tbody { border: .0625rem solid #d3d8dc; margin-bottom: .75rem; }
                tbody + tbody tr:first-child th, tbody + tbody tr:first-child td { border-top-width: 0; }
                tbody tr + tr { border-top: .0625rem solid #d3d8dc; }
                th, td { border: 0; padding: .5rem .75rem; }
                th { padding-bottom: .15rem; }
                td { padding-top: .15rem; }
            }
        </style>
    </head>
    <body>
        <h1><?php esc_html_e('AS QS GF Relay cookie viewer', 'as-qs-gf-relay'); ?></h1>
        <p><?php esc_html_e('In Gravity Forms, enable “Allow field to be populated dynamically” and enter a Parameter Name. Copy a label below into the field’s Admin Field Label. The _1 label uses the first value; _0 uses the latest.', 'as-qs-gf-relay'); ?></p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-ajax.php?action=asqgfr_view')); ?>" onsubmit="return confirm('<?php echo esc_js(__('Clear this browser’s relay cookie and its first and latest values?', 'as-qs-gf-relay')); ?>');">
            <?php wp_nonce_field('asqgfr_clear_cookie', 'asqgfr_nonce'); ?>
            <button type="submit" name="asqgfr_clear" value="1"><?php esc_html_e('Clear this browser’s cookie', 'as-qs-gf-relay'); ?></button>
        </form>
        <table>
            <colgroup><col style="width: 35%"><col style="width: 65%"></colgroup>
            <thead><tr>
                <th scope="col"><?php esc_html_e('Gravity Forms key', 'as-qs-gf-relay'); ?></th>
                <th scope="col"><?php esc_html_e('Cookie value', 'as-qs-gf-relay'); ?></th>
            </tr></thead>
            <?php foreach ($rows as $row) : ?>
                <tbody>
                    <tr>
                        <th scope="row"><span class="asqgfr-key"><span class="asqgfr-phase"><?php esc_html_e('First', 'as-qs-gf-relay'); ?></span><code><?php echo esc_html($row['first_label']); ?></code><button class="asqgfr-copy" type="button" data-copy="<?php echo esc_attr($row['first_label']); ?>"><?php esc_html_e('Copy', 'as-qs-gf-relay'); ?></button></span></th>
                        <td><?php echo esc_html($row['first_value']); ?></td>
                    </tr>
                    <tr>
                        <th scope="row"><span class="asqgfr-key"><span class="asqgfr-phase"><?php esc_html_e('Latest', 'as-qs-gf-relay'); ?></span><code><?php echo esc_html($row['latest_label']); ?></code><button class="asqgfr-copy" type="button" data-copy="<?php echo esc_attr($row['latest_label']); ?>"><?php esc_html_e('Copy', 'as-qs-gf-relay'); ?></button></span></th>
                        <td><?php echo esc_html($row['latest_value']); ?></td>
                    </tr>
                </tbody>
            <?php endforeach; ?>
            <?php if (!$rows) : ?>
                <tbody>
                        <tr>
                            <td colspan="2"><?php esc_html_e('No tracked values in this browser’s cookie.', 'as-qs-gf-relay'); ?></td>
                        </tr>
                </tbody>
            <?php endif; ?>
        </table>
        <script>
            document.querySelectorAll('.asqgfr-copy').forEach(function (button) {
                button.addEventListener('click', async function () {
                    try {
                        await navigator.clipboard.writeText(button.dataset.copy);
                        button.textContent = '<?php echo esc_js(__('Copied', 'as-qs-gf-relay')); ?>';
                        window.setTimeout(function () { button.textContent = '<?php echo esc_js(__('Copy', 'as-qs-gf-relay')); ?>'; }, 1500);
                    } catch (error) {
                        var range = document.createRange();
                        range.selectNodeContents(button.parentElement.querySelector('code'));
                        window.getSelection().removeAllRanges();
                        window.getSelection().addRange(range);
                    }
                });
            });
        </script>
    </body>
    </html>
    <?php
    exit;
}
