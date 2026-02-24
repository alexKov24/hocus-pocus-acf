<?php

use HocusPocus\FieldRegistry;
use HocusPocus\TypeInference;
use HocusPocus\Placeholders;

// =============================================================================
// Dev-mode detection
// =============================================================================

if (!function_exists('hp_is_dev_mode')) {
    /**
     * Returns true when Hocus Pocus dev mode is active.
     * Activated by WP_DEBUG or the HOCUS_POCUS_DEV constant.
     */
    function hp_is_dev_mode(): bool
    {
        return (defined('HOCUS_POCUS_DEV') && HOCUS_POCUS_DEV)
            || (defined('WP_DEBUG') && WP_DEBUG);
    }
}

// =============================================================================
// ff() — Fetch Field
// =============================================================================

if (!function_exists('ff')) {
    /**
     * Fetch an ACF field value. Returns a dev-mode placeholder when the field
     * is empty/missing and dev mode is active. Returns null in production.
     *
     * @param string      $key  ACF field name (e.g. "hero_title")
     * @param string|null $type Override inferred ACF type (e.g. "image")
     * @return mixed
     */
    function ff(string $key, ?string $type = null): mixed
    {
        // Infer type if not explicitly given
        $type = $type ?? TypeInference::infer($key);

        // Register in FieldRegistry (always — needed for acf-json generation)
        FieldRegistry::register($key, $type);

        // Attempt to get value from ACF
        if (function_exists('get_field')) {
            $value = get_field($key);

            // get_field returns false when there is no field/value; treat as empty
            if ($value !== null && $value !== false && $value !== '') {
                return $value;
            }
        }

        // Fall back to placeholder in dev mode
        if (hp_is_dev_mode()) {
            return Placeholders::get($type, $key);
        }

        return null;
    }
}

// =============================================================================
// ef() — Echo Field
// =============================================================================

if (!function_exists('ef')) {
    /**
     * Echo an ACF field value with context-aware escaping/markup.
     *
     * @param string      $key  ACF field name
     * @param string|null $type Override inferred ACF type
     */
    function ef(string $key, ?string $type = null): void
    {
        $type  = $type ?? TypeInference::infer($key);
        $value = ff($key, $type);

        if ($value === null || $value === false || $value === '') {
            return;
        }

        switch ($type) {
            // ---- Image -------------------------------------------------------
            case 'image':
                $src = '';
                $alt = '';

                if (is_array($value)) {
                    // ACF returns an array when return_format = 'array'
                    $src = $value['url'] ?? $value['src'] ?? '';
                    $alt = $value['alt'] ?? '';
                } elseif (is_numeric($value)) {
                    // ACF returns attachment ID when return_format = 'id'
                    $src = function_exists('wp_get_attachment_url')
                        ? wp_get_attachment_url((int) $value)
                        : '';
                    $alt = function_exists('get_post_meta')
                        ? get_post_meta((int) $value, '_wp_attachment_image_alt', true)
                        : '';
                } else {
                    // Assume URL string
                    $src = (string) $value;
                }

                if ($src) {
                    $escapedSrc = function_exists('esc_url') ? esc_url($src) : htmlspecialchars($src, ENT_QUOTES);
                    $escapedAlt = function_exists('esc_attr') ? esc_attr($alt) : htmlspecialchars($alt, ENT_QUOTES);
                    echo "<img src=\"{$escapedSrc}\" alt=\"{$escapedAlt}\">";
                }
                break;

            // ---- Gallery -----------------------------------------------------
            case 'gallery':
                if (is_array($value)) {
                    foreach ($value as $img) {
                        ef_render_image_value($img);
                    }
                }
                break;

            // ---- Link --------------------------------------------------------
            case 'link':
                $url    = '';
                $title  = '';
                $target = '';

                if (is_array($value)) {
                    $url    = $value['url']    ?? '#';
                    $title  = $value['title']  ?? $url;
                    $target = $value['target'] ?? '';
                } else {
                    $url   = (string) $value;
                    $title = $url;
                }

                $escapedUrl    = function_exists('esc_url') ? esc_url($url) : htmlspecialchars($url, ENT_QUOTES);
                $escapedTitle  = function_exists('esc_html') ? esc_html($title) : htmlspecialchars($title, ENT_QUOTES);
                $targetAttr    = $target ? ' target="' . htmlspecialchars($target, ENT_QUOTES) . '"' : '';
                echo "<a href=\"{$escapedUrl}\"{$targetAttr}>{$escapedTitle}</a>";
                break;

            // ---- Rich text ---------------------------------------------------
            case 'wysiwyg':
                echo function_exists('wp_kses_post') ? wp_kses_post($value) : $value;
                break;

            // ---- Textarea ----------------------------------------------------
            case 'textarea':
                $escaped = function_exists('esc_html') ? esc_html($value) : htmlspecialchars($value, ENT_QUOTES);
                echo nl2br($escaped);
                break;

            // ---- Boolean (true/false) — silent --------------------------------
            case 'true_false':
                // ef() is not meaningful for boolean; use ff() in @if
                break;

            // ---- Default: escape as text ----------------------------------------
            default:
                echo function_exists('esc_html') ? esc_html($value) : htmlspecialchars((string) $value, ENT_QUOTES);
                break;
        }
    }
}

// =============================================================================
// Internal helper: render a single image value (for gallery loop)
// =============================================================================

if (!function_exists('ef_render_image_value')) {
    function ef_render_image_value(mixed $img): void
    {
        $src = '';
        $alt = '';

        if (is_array($img)) {
            $src = $img['url'] ?? $img['src'] ?? '';
            $alt = $img['alt'] ?? '';
        } elseif (is_string($img)) {
            $src = $img;
        }

        if ($src) {
            $escapedSrc = function_exists('esc_url') ? esc_url($src) : htmlspecialchars($src, ENT_QUOTES);
            $escapedAlt = function_exists('esc_attr') ? esc_attr($alt) : htmlspecialchars($alt, ENT_QUOTES);
            echo "<img src=\"{$escapedSrc}\" alt=\"{$escapedAlt}\">";
        }
    }
}

// =============================================================================
// repeater() / endrepeater()
// =============================================================================

if (!function_exists('repeater')) {
    /**
     * Use inside a while() loop to iterate over an ACF repeater or flexible
     * content field. In dev mode, simulates $devRows placeholder rows when
     * there is no real ACF data for the field.
     *
     * State machine per key:
     *   null  → not started; probe for real data
     *   'real'→ iterating real ACF rows
     *   'fake'→ iterating placeholder rows (dev mode, no real data)
     *
     * Example:
     *   while (repeater('slides')) {
     *       echo ff('slide_title');
     *   }
     *
     * @param string $key     Repeater field name
     * @param int    $devRows Number of fake rows to render in dev mode (default 2)
     * @return bool
     */
    function repeater(string $key, int $devRows = 2): bool
    {
        static $state    = [];   // [key => 'real'|'fake']
        static $counters = [];   // [key => int]  used for fake rows

        // ── First call for this key in this loop ──────────────────────────────
        if (!isset($state[$key])) {

            // Prefer real ACF data
            if (function_exists('have_rows') && have_rows($key)) {
                $state[$key] = 'real';
                the_row();
                return true;
            }

            // No real data → use placeholders in dev mode
            if (hp_is_dev_mode() && $devRows > 0) {
                $state[$key]    = 'fake';
                $counters[$key] = 1;
                return true;
            }

            return false;
        }

        // ── Subsequent calls: continuing a real-data loop ─────────────────────
        if ($state[$key] === 'real') {
            if (function_exists('have_rows') && have_rows($key)) {
                the_row();
                return true;
            }
            // Loop exhausted — clean up state for potential reuse
            unset($state[$key]);
            return false;
        }

        // ── Subsequent calls: continuing a placeholder loop ───────────────────
        if ($state[$key] === 'fake') {
            $counters[$key]++;
            if ($counters[$key] <= $devRows) {
                return true;
            }
            // Placeholder rows exhausted — clean up for reuse
            unset($state[$key], $counters[$key]);
            return false;
        }

        return false;
    }
}

if (!function_exists('endrepeater')) {
    /**
     * No-op — exists for symmetry with @endrepeater directive.
     * The while loop closes the repeater automatically.
     */
    function endrepeater(): void {}
}

// =============================================================================
// hp_group() / hp_endgroup() — ACF field group context
// =============================================================================

if (!function_exists('hp_group')) {
    /**
     * Enter an ACF group or clone field context.
     *
     * @param string $key Group field name
     */
    function hp_group(string $key): void
    {
        if (function_exists('get_row_layout')) {
            // Inside a flexible content loop — no explicit push needed
        }
        // No ACF equivalent for simple groups outside loops; this is a no-op
        // for plain get_field() usage, but we keep it for symmetry.
    }
}

if (!function_exists('hp_endgroup')) {
    /** Exit an ACF group context. No-op for plain fields. */
    function hp_endgroup(): void {}
}
