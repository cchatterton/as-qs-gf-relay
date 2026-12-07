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
        if (!asqgfr_clear_all_cookies()) {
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
    $history = asqgfr_read_history();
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
            body { max-width: 70rem; margin: 2rem auto; padding: 0 1rem; font: .875rem/1.5 system-ui, sans-serif; color: #1d2327; }
            h1, h2, p, table, th, td, button { font: inherit; }
            h1 { margin: 0 0 1.5rem; font-weight: 700; }
            h2 { margin: 1.5rem 0 .75rem; font-weight: 700; }
            form { margin: 1.5rem 0; }
            table { width: 100%; border-collapse: collapse; table-layout: fixed; }
            th, td { padding: .75rem; border: .0625rem solid #d3d8dc; text-align: left; vertical-align: top; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
            thead { background: #f1f4f6; }
            thead th { font-weight: 700; }
            tbody:nth-of-type(even) { background: #f8fafb; }
            tbody + tbody tr:first-child th, tbody + tbody tr:first-child td { border-top-width: .15rem; }
            .asqgfr-copy { display: block; width: 100%; border: 0; background: transparent; color: inherit; padding: 0; text-align: left; cursor: copy; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
            .asqgfr-copy:hover { text-decoration: underline; }
            .asqgfr-copy:focus-visible { outline: .125rem solid #2271b1; outline-offset: .125rem; }
            .asqgfr-copy-status { display: none; position: fixed; right: 1rem; bottom: 1rem; padding: .5rem .75rem; background: #1d2327; color: #fff; }
            @media (max-width: 40rem) {
                table, tbody, tr, th, td { display: block; width: 100%; box-sizing: border-box; }
                colgroup, thead { display: none; }
                tbody { border: .0625rem solid #d3d8dc; margin-bottom: .75rem; }
                tbody + tbody tr:first-child th, tbody + tbody tr:first-child td { border-top-width: 0; }
                tbody tr + tr { border-top: .0625rem solid #d3d8dc; }
                th, td { border: 0; padding: .5rem .75rem; }
                th { padding-bottom: .15rem; }
                td { padding-top: .15rem; }
                .asqgfr-history td::before { content: attr(data-label) ": "; font-weight: 700; }
            }
        </style>
    </head>
    <body>
        <h1><?php esc_html_e('AS QS GF Relay cookie viewer', 'as-qs-gf-relay'); ?></h1>
        <p><?php esc_html_e('In Gravity Forms, enable “Allow field to be populated dynamically” and enter a Parameter Name. Copy a label below into the field’s Admin Field Label. The _1 label uses the first value; _0 uses the latest.', 'as-qs-gf-relay'); ?></p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-ajax.php?action=asqgfr_view')); ?>" onsubmit="return confirm('<?php echo esc_js(__('Clear this browser’s relay values and page history?', 'as-qs-gf-relay')); ?>');">
            <?php wp_nonce_field('asqgfr_clear_cookie', 'asqgfr_nonce'); ?>
            <button type="submit" name="asqgfr_clear" value="1"><?php esc_html_e('Clear this browser’s cookies', 'as-qs-gf-relay'); ?></button>
        </form>
        <table>
            <colgroup><col style="width: 14%"><col style="width: 32%"><col style="width: 54%"></colgroup>
            <thead><tr>
                <th scope="col"><?php esc_html_e('First / Last', 'as-qs-gf-relay'); ?></th>
                <th scope="col"><?php esc_html_e('Key', 'as-qs-gf-relay'); ?></th>
                <th scope="col"><?php esc_html_e('Value', 'as-qs-gf-relay'); ?></th>
            </tr></thead>
            <?php foreach ($rows as $row) : ?>
                <tbody>
                    <tr>
                        <th scope="row"><?php esc_html_e('First', 'as-qs-gf-relay'); ?></th>
                        <td><button class="asqgfr-copy" type="button" data-copy="<?php echo esc_attr($row['first_label']); ?>" data-kind="key" title="<?php echo esc_attr(sprintf(__('Click to copy: %s', 'as-qs-gf-relay'), $row['first_label'])); ?>"><?php echo esc_html($row['first_label']); ?></button></td>
                        <td><button class="asqgfr-copy" type="button" data-copy="<?php echo esc_attr($row['first_value']); ?>" data-kind="value" title="<?php echo esc_attr(sprintf(__('Click to copy: %s', 'as-qs-gf-relay'), $row['first_value'])); ?>"><?php echo esc_html($row['first_value']); ?></button></td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Latest', 'as-qs-gf-relay'); ?></th>
                        <td><button class="asqgfr-copy" type="button" data-copy="<?php echo esc_attr($row['latest_label']); ?>" data-kind="key" title="<?php echo esc_attr(sprintf(__('Click to copy: %s', 'as-qs-gf-relay'), $row['latest_label'])); ?>"><?php echo esc_html($row['latest_label']); ?></button></td>
                        <td><button class="asqgfr-copy" type="button" data-copy="<?php echo esc_attr($row['latest_value']); ?>" data-kind="value" title="<?php echo esc_attr(sprintf(__('Click to copy: %s', 'as-qs-gf-relay'), $row['latest_value'])); ?>"><?php echo esc_html($row['latest_value']); ?></button></td>
                    </tr>
                </tbody>
            <?php endforeach; ?>
            <?php if (!$rows) : ?>
                <tbody>
                        <tr>
                            <td colspan="3"><?php esc_html_e('No tracked values in this browser’s cookie.', 'as-qs-gf-relay'); ?></td>
                        </tr>
                </tbody>
            <?php endif; ?>
        </table>
        <h2><?php esc_html_e('Page history', 'as-qs-gf-relay'); ?></h2>
        <table class="asqgfr-history">
            <colgroup><col style="width: 14%"><col style="width: 32%"><col style="width: 54%"></colgroup>
            <thead><tr>
                <th scope="col"><?php esc_html_e('Post ID', 'as-qs-gf-relay'); ?></th>
                <th scope="col"><?php esc_html_e('Post Type', 'as-qs-gf-relay'); ?></th>
                <th scope="col"><?php esc_html_e('Post Name', 'as-qs-gf-relay'); ?></th>
            </tr></thead>
            <tbody>
                <?php foreach (array_reverse($history['visits']) as $visit) : ?>
                    <tr>
                        <td data-label="<?php esc_attr_e('Post ID', 'as-qs-gf-relay'); ?>"><?php echo esc_html((string) $visit['id']); ?></td>
                        <td data-label="<?php esc_attr_e('Post Type', 'as-qs-gf-relay'); ?>" title="<?php echo esc_attr($visit['type']); ?>"><?php echo esc_html($visit['type']); ?></td>
                        <td data-label="<?php esc_attr_e('Post Name', 'as-qs-gf-relay'); ?>" title="<?php echo esc_attr($visit['name']); ?>"><?php echo esc_html($visit['name']); ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$history['visits']) : ?>
                    <tr><td colspan="3"><?php esc_html_e('No page visits recorded in this browser.', 'as-qs-gf-relay'); ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        <div class="asqgfr-copy-status" role="status" aria-live="polite"></div>
        <script>
            var copyStatus = document.querySelector('.asqgfr-copy-status');
            var copyStatusTimer;
            document.querySelectorAll('.asqgfr-copy').forEach(function (button) {
                button.addEventListener('click', async function () {
                    try {
                        await navigator.clipboard.writeText(button.dataset.copy);
                        copyStatus.textContent = button.dataset.kind === 'key' ? '<?php echo esc_js(__('Key copied', 'as-qs-gf-relay')); ?>' : '<?php echo esc_js(__('Value copied', 'as-qs-gf-relay')); ?>';
                    } catch (error) {
                        var range = document.createRange();
                        range.selectNodeContents(button);
                        window.getSelection().removeAllRanges();
                        window.getSelection().addRange(range);
                        copyStatus.textContent = '<?php echo esc_js(__('Text selected; copy it with your keyboard.', 'as-qs-gf-relay')); ?>';
                    }
                    copyStatus.style.display = 'block';
                    window.clearTimeout(copyStatusTimer);
                    copyStatusTimer = window.setTimeout(function () { copyStatus.style.display = 'none'; copyStatus.textContent = ''; }, 2000);
                });
            });
        </script>
    </body>
    </html>
    <?php
    exit;
}
