<?php
/**
 * Blade Runner — Hocus Pocus ACF
 *
 * This file is the trampoline returned by the 'template_include' filter when a
 * .blade.php counterpart is found for the current WordPress template.
 *
 * WordPress includes this file instead of the original .php template.
 * We pull the engine and template name out of globals (set by Plugin::interceptTemplate)
 * and render the Blade template, echoing the result.
 *
 * @package HocusPocus
 */

/** @var \HocusPocus\Engine $engine */
$engine = $GLOBALS['_hp_engine'] ?? null;

/** @var string $templateName */
$templateName = $GLOBALS['_hp_template_name'] ?? null;

if (!$engine || !$templateName) {
    // Safety: if something went wrong, bail out gracefully
    return;
}

try {
    // Allow themes/plugins to inject variables into every Blade template
    // (e.g. $post, $wp_query, custom helper instances)
    $data = apply_filters('hocus_pocus_template_data', []);

    // Engine::run() handles FieldRegistry context (set + clear) internally
    echo $engine->run($templateName, $data);

} catch (\Throwable $e) {
    if (hp_is_dev_mode()) {
        echo '<pre style="background:#1e1e1e;color:#f8f8f8;padding:1em;margin:1em;">';
        echo '<strong>Hocus Pocus ACF — Blade render error</strong>' . PHP_EOL . PHP_EOL;
        echo esc_html($e->getMessage()) . PHP_EOL . PHP_EOL;
        echo esc_html($e->getTraceAsString());
        echo '</pre>';
    } else {
        // Log silently in production
        error_log('[Hocus Pocus ACF] Blade render error in "' . $templateName . '": ' . $e->getMessage());
    }
}
