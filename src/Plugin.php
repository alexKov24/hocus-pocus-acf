<?php

namespace HocusPocus;

/**
 * Main plugin orchestrator. Wires up all components and registers WP hooks.
 */
class Plugin
{
    private Engine   $engine;
    private AcfSync  $acfSync;

    // -------------------------------------------------------------------------
    // Boot
    // -------------------------------------------------------------------------

    public function __construct()
    {
        $this->acfSync = new AcfSync();
    }

    /**
     * Register all hooks. Called from the main plugin file on 'plugins_loaded'.
     */
    public function init(): void
    {
        // ACF JSON save/load hooks
        add_action('init', [$this->acfSync, 'init'], 1);

        // Boot the template engine once the theme is known
        add_action('after_setup_theme', [$this, 'bootEngine']);

        // Template routing: intercept .blade.php counterparts
        add_filter('template_include', [$this, 'interceptTemplate'], 99);

        // Dev mode: write acf-json on shutdown + show admin bar badge
        if (hp_is_dev_mode()) {
            add_action('shutdown', [FieldRegistry::class, 'shutdown'], 99);
            add_action('admin_bar_menu', [$this, 'adminBarNode'], 999);
        }
    }

    /**
     * Called on plugin activation (via register_activation_hook in main file).
     */
    public function activate(): void
    {
        $this->acfSync->activate();
    }

    // -------------------------------------------------------------------------
    // Engine initialisation
    // -------------------------------------------------------------------------

    /**
     * Build the BladeOne engine once we know the theme directory.
     * Hooked to 'after_setup_theme'.
     */
    public function bootEngine(): void
    {
        $themeDir  = get_stylesheet_directory();
        $cacheDir  = $this->resolveCacheDir();

        // Ensure cache dir exists
        if (!is_dir($cacheDir)) {
            wp_mkdir_p($cacheDir);
        }

        // Views: look in the theme root and a 'views' subdirectory if present
        $viewsPaths = array_filter(
            [$themeDir, $themeDir . '/views', $themeDir . '/templates'],
            'is_dir'
        );

        $this->engine = new Engine(array_values($viewsPaths), $cacheDir);
    }

    // -------------------------------------------------------------------------
    // Template interception
    // -------------------------------------------------------------------------

    /**
     * Intercept the WordPress template loading flow.
     * If a .blade.php counterpart exists for the resolved template, hand off to
     * our blade-runner.php trampoline.
     *
     * @param string $template Resolved WP template path (e.g. .../page-about.php)
     * @return string          Path to blade-runner.php (or original $template)
     */
    public function interceptTemplate(string $template): string
    {
        if (!isset($this->engine)) {
            return $template;
        }

        $bladePath = $this->findBladeTemplate($template);

        if (!$bladePath) {
            return $template;
        }

        // Derive a dot-notation template name relative to the BladeOne views path
        $templateName = $this->pathToTemplateName($bladePath);

        if (!$templateName) {
            return $template;
        }

        // Expose data for blade-runner.php
        $GLOBALS['_hp_engine']        = $this->engine;
        $GLOBALS['_hp_template_name'] = $templateName;

        return HOCUS_POCUS_DIR . '/blade-runner.php';
    }

    // -------------------------------------------------------------------------
    // Admin bar badge (dev mode only)
    // -------------------------------------------------------------------------

    /**
     * Adds a small "Hocus Pocus: Dev" node to the admin bar.
     *
     * @param \WP_Admin_Bar $adminBar
     */
    public function adminBarNode(\WP_Admin_Bar $adminBar): void
    {
        $fields = FieldRegistry::getAll();
        $count  = array_sum(array_map('count', $fields));

        $adminBar->add_node([
            'id'    => 'hocus-pocus-dev',
            'title' => '🪄 Hocus Pocus: Dev' . ($count > 0 ? " — {$count} field" . ($count !== 1 ? 's' : '') : ''),
            'href'  => admin_url('edit.php?post_type=acf-field-group'),
            'meta'  => ['title' => 'Hocus Pocus ACF — dev mode active'],
        ]);
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    /**
     * Given a PHP template path, look for a .blade.php counterpart.
     *
     * Search order:
     *   1. Same directory as the PHP template (swap .php → .blade.php)
     *   2. Theme root  (in case WP resolved to a parent fallback like page.php)
     *   3. Theme root /views/
     *   4. Theme root /templates/
     *
     * @param string $phpTemplate Absolute path to the resolved WP template
     * @return string|null Absolute path to the .blade.php file, or null
     */
    private function findBladeTemplate(string $phpTemplate): ?string
    {
        $filename    = basename($phpTemplate, '.php') . '.blade.php';
        $themeDir    = get_stylesheet_directory();

        $candidates = [
            // 1. Exact same-directory counterpart
            preg_replace('/\.php$/', '.blade.php', $phpTemplate),
            // 2. Theme root
            $themeDir . '/' . $filename,
            // 3. Theme views subdirectory
            $themeDir . '/views/' . $filename,
            // 4. Theme templates subdirectory
            $themeDir . '/templates/' . $filename,
        ];

        foreach ($candidates as $path) {
            if ($path && file_exists($path)) {
                return $path;
            }
        }

        return null;
    }

    /**
     * Convert an absolute .blade.php path to a BladeOne dot-notation name.
     *
     * E.g.: /theme/page-about.blade.php → "page-about"
     *       /theme/partials/hero.blade.php → "partials.hero"
     *
     * @param string $bladePath Absolute path to the .blade.php file
     * @return string|null Template name or null if we can't resolve it
     */
    private function pathToTemplateName(string $bladePath): ?string
    {
        $themeDir = get_stylesheet_directory();
        $relative = str_replace([$themeDir . '/views/', $themeDir . '/templates/', $themeDir . '/'], '', $bladePath);

        // Remove .blade.php extension
        $name = preg_replace('/\.blade\.php$/', '', $relative);

        // Convert directory separators to dots
        $name = str_replace(['/', DIRECTORY_SEPARATOR], '.', $name);

        return $name ?: null;
    }

    /**
     * Resolve the compiled-template cache directory.
     * Prefers WP's uploads dir so it's guaranteed writable; falls back to the
     * plugin's own cache/ directory.
     */
    private function resolveCacheDir(): string
    {
        if (function_exists('wp_upload_dir')) {
            $uploads = wp_upload_dir();
            if (empty($uploads['error'])) {
                return $uploads['basedir'] . '/hocus-pocus-cache';
            }
        }

        return HOCUS_POCUS_DIR . '/cache';
    }
}
