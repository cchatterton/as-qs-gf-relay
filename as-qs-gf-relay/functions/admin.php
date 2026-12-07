<?php

if (!defined('ABSPATH')) {
    exit;
}

function asqgfr_sanitize_options($input): array
{
    $input = is_array($input) ? $input : array();
    $allowed = array_keys(asqgfr_server_fields());
    $requested = array();
    if (isset($input['server_keys']) && is_array($input['server_keys'])) {
        foreach ($input['server_keys'] as $key) {
            if (is_string($key)) {
                $requested[] = strtoupper(sanitize_key($key));
            }
        }
    }
    $selected = array_values(array_intersect($allowed, $requested));

    return array(
        'capture_qs' => empty($input['capture_qs']) ? 0 : 1,
        'server_keys' => $selected,
        'public_debug' => empty($input['public_debug']) ? 0 : 1,
    );
}

function asqgfr_register_settings(): void
{
    register_setting('asqgfr_settings', 'asqgfr_options', array(
        'type' => 'array',
        'sanitize_callback' => 'asqgfr_sanitize_options',
        'default' => asqgfr_default_options(),
    ));
}

function asqgfr_add_settings_page(): void
{
    add_options_page(
        __('AS QS GF Relay', 'as-qs-gf-relay'),
        __('AS QS GF Relay', 'as-qs-gf-relay'),
        'manage_options',
        'as-qs-gf-relay',
        'asqgfr_render_settings_page'
    );
}

function asqgfr_render_settings_page(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }
    $options = asqgfr_options();
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('AS QS GF Relay', 'as-qs-gf-relay'); ?></h1>
        <p><?php esc_html_e('Choose which request attributes to keep in a visitor cookie for Gravity Forms population.', 'as-qs-gf-relay'); ?></p>
        <?php settings_errors(); ?>
        <form method="post" action="options.php">
            <?php settings_fields('asqgfr_settings'); ?>
            <h2><?php esc_html_e('Query string', 'as-qs-gf-relay'); ?></h2>
            <label>
                <input type="checkbox" name="asqgfr_options[capture_qs]" value="1" <?php checked(!empty($options['capture_qs'])); ?>>
                <?php esc_html_e('Track query-string attributes', 'as-qs-gf-relay'); ?>
            </label>
            <p class="description"><?php esc_html_e('Each name and value is recorded in arrival order, including repeated names.', 'as-qs-gf-relay'); ?></p>
            <h2><?php esc_html_e('Server attributes', 'as-qs-gf-relay'); ?></h2>
            <fieldset>
                <legend class="screen-reader-text"><?php esc_html_e('Server attributes to track', 'as-qs-gf-relay'); ?></legend>
                <?php foreach (asqgfr_server_fields() as $key => $label) : ?>
                    <p><label>
                        <input type="checkbox" name="asqgfr_options[server_keys][]" value="<?php echo esc_attr($key); ?>" <?php checked(in_array($key, (array) $options['server_keys'], true)); ?>>
                        <?php echo esc_html($label); ?>
                    </label></p>
                <?php endforeach; ?>
            </fieldset>
            <p class="description"><?php esc_html_e('Referrer is enabled initially. IP address and browser details can be personal data; enable only when needed.', 'as-qs-gf-relay'); ?></p>
            <h2><?php esc_html_e('Cookie viewer', 'as-qs-gf-relay'); ?></h2>
            <label>
                <input type="checkbox" name="asqgfr_options[public_debug]" value="1" <?php checked(!empty($options['public_debug'])); ?>>
                <?php esc_html_e('Allow visitors to view their own decoded cookie for testing', 'as-qs-gf-relay'); ?>
            </label>
            <p class="description"><?php esc_html_e('When enabled, the viewer works without a WordPress login. Each browser sees only its own relay and page-history cookies. Disable it after testing.', 'as-qs-gf-relay'); ?></p>
            <p><a href="<?php echo esc_url(admin_url('admin-ajax.php?action=asqgfr_view')); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Open cookie viewer', 'as-qs-gf-relay'); ?><span class="screen-reader-text"> <?php esc_html_e('(opens in a new tab)', 'as-qs-gf-relay'); ?></span></a></p>
            <h2><?php esc_html_e('Gravity Forms labels', 'as-qs-gf-relay'); ?></h2>
            <p><?php esc_html_e('Enable “Allow field to be populated dynamically” and set a Parameter Name. Set the Admin Field Label to qs_value_1 for the first ?value=, or qs_value_0 for the latest. For the referrer, use server_http_referer_1 or server_http_referer_0.', 'as-qs-gf-relay'); ?></p>
            <p><?php esc_html_e('A successful non-spam submission clears the relay cookie when the submitted form uses a stored relay value. Page history stays in its separate cookie.', 'as-qs-gf-relay'); ?></p>
            <p><?php esc_html_e('Both cookies last 90 days after their latest captured activity. The relay cookie keeps first and latest attribute values; the history cookie keeps up to 20 frontend post IDs, types, names, and visit times. Exclude cached form pages so Gravity Forms can read the relay cookie on each visit.', 'as-qs-gf-relay'); ?></p>
            <?php submit_button(__('Save settings', 'as-qs-gf-relay')); ?>
        </form>
    </div>
    <?php
}
