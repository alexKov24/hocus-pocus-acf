<?php

namespace HocusPocus;

/**
 * Manages the acf-json directory in the active theme and registers ACF's
 * local JSON save/load point to it.
 */
class AcfSync
{
    /** @var string|null Resolved acf-json directory path (null = not resolved yet, '' = resolved but unavailable) */
    private static ?string $jsonDir = null;

    // -------------------------------------------------------------------------
    // Public API
    // -------------------------------------------------------------------------

    /**
     * Register ACF save/load JSON hooks.
     * Called on 'init' (or earlier if hooked before ACF bootstraps).
     */
    public function init(): void
    {
        $dir = self::resolveJsonDir();

        if (!$dir) {
            return;
        }

        // Tell ACF where to save JSON
        add_filter('acf/settings/save_json', static function () use ($dir): string {
            return $dir;
        });

        // Tell ACF where to load JSON from (array filter — add our dir)
        add_filter('acf/settings/load_json', static function (array $paths) use ($dir): array {
            $paths[] = $dir;
            return $paths;
        });
    }

    /**
     * Called on plugin activation.
     * Ensures the acf-json directory exists and is writable.
     */
    public function activate(): void
    {
        $dir = self::resolveJsonDir();

        if ($dir && !is_dir($dir)) {
            wp_mkdir_p($dir);
        }
    }

    /**
     * Return the resolved acf-json directory path, or null if unavailable.
     * Result is cached for the request lifetime.
     */
    public static function getJsonDir(): ?string
    {
        if (self::$jsonDir === null) {
            // Use empty string as sentinel for "resolved but unavailable"
            self::$jsonDir = self::resolveJsonDir() ?? '';
        }

        return self::$jsonDir !== '' ? self::$jsonDir : null;
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    /**
     * Build the path to `acf-json/` inside the active (child) theme directory.
     * Falls back to the parent theme if the child theme is not active.
     * Returns null when get_stylesheet_directory() is not yet available.
     */
    private static function resolveJsonDir(): ?string
    {
        if (!function_exists('get_stylesheet_directory')) {
            return null;
        }

        $themeDir = get_stylesheet_directory();
        $jsonDir  = $themeDir . '/acf-json';

        // Create directory if it doesn't exist yet
        if (!is_dir($jsonDir)) {
            @mkdir($jsonDir, 0755, true);
        }

        return is_dir($jsonDir) ? $jsonDir : null;
    }
}
