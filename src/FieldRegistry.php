<?php

namespace HocusPocus;

/**
 * Tracks every ff()/ef() call during the request and, in dev mode,
 * writes ACF field group JSON files on shutdown.
 */
class FieldRegistry
{
    /** @var array<string, array<string, string>>  [templateKey => [fieldKey => type]] */
    private static array $fields = [];

    /** @var string|null  The template currently being rendered */
    private static ?string $currentTemplate = null;

    /** @var string  Fallback group name when no template context is known */
    private static string $defaultGroup = 'hocus-pocus-ungrouped';

    // -------------------------------------------------------------------------
    // Template context
    // -------------------------------------------------------------------------

    /**
     * Set the currently-rendering template.
     * Called by Engine before it renders a Blade template.
     *
     * @param string $name Human-readable name derived from the template filename,
     *                     e.g. "page-about" from "page-about.blade.php"
     */
    public static function setCurrentTemplate(string $name): void
    {
        self::$currentTemplate = self::sanitiseKey($name);
    }

    /** Clear template context after rendering. */
    public static function clearCurrentTemplate(): void
    {
        self::$currentTemplate = null;
    }

    // -------------------------------------------------------------------------
    // Field registration
    // -------------------------------------------------------------------------

    /**
     * Register a field key+type under the current template group.
     * No-op if the key was already registered under this group.
     */
    public static function register(string $key, string $type): void
    {
        $group = self::$currentTemplate ?? self::$defaultGroup;

        if (!isset(self::$fields[$group][$key])) {
            self::$fields[$group][$key] = $type;
        }
    }

    /** Return all registered fields, grouped by template key. */
    public static function getAll(): array
    {
        return self::$fields;
    }

    // -------------------------------------------------------------------------
    // ACF JSON generation (called on 'shutdown' in dev mode)
    // -------------------------------------------------------------------------

    /**
     * Write one acf-json file per template group.
     * Skips write when file content hasn't changed (hash comparison).
     */
    public static function shutdown(): void
    {
        if (empty(self::$fields)) {
            return;
        }

        $saveDir = self::getAcfJsonDir();

        if (!$saveDir) {
            return;
        }

        foreach (self::$fields as $templateKey => $fieldMap) {
            if (empty($fieldMap)) {
                continue;
            }

            $groupKey  = 'group_hp_' . self::sanitiseKey($templateKey);
            $groupJson = self::buildGroupJson($groupKey, $templateKey, $fieldMap);
            $filePath  = $saveDir . '/' . $groupKey . '.json';
            $content   = wp_json_encode($groupJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

            // Skip if identical to what's on disk
            if (file_exists($filePath) && md5_file($filePath) === md5($content)) {
                continue;
            }

            file_put_contents($filePath, $content);
        }
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    /**
     * Locate the acf-json directory the plugin has configured.
     * Returns null if we can't determine a valid writable path.
     */
    private static function getAcfJsonDir(): ?string
    {
        $dir = AcfSync::getJsonDir();

        if (!$dir || !is_dir($dir) || !is_writable($dir)) {
            return null;
        }

        return $dir;
    }

    /**
     * Build an ACF field group array from a map of [fieldKey => type].
     *
     * @param string               $groupKey    Unique group key (e.g. "group_hp_page_about")
     * @param string               $templateKey Human label source (e.g. "page-about")
     * @param array<string,string> $fieldMap
     * @return array
     */
    private static function buildGroupJson(string $groupKey, string $templateKey, array $fieldMap): array
    {
        $label  = ucwords(str_replace(['-', '_'], ' ', $templateKey));
        $fields = [];
        $order  = 0;

        foreach ($fieldMap as $fieldKey => $fieldType) {
            $order++;
            $fieldLabel = ucwords(str_replace('_', ' ', $fieldKey));

            $field = [
                'key'               => 'field_hp_' . self::sanitiseKey($fieldKey),
                'label'             => $fieldLabel,
                'name'              => $fieldKey,
                'type'              => $fieldType,
                'instructions'      => '',
                'required'          => 0,
                'conditional_logic' => 0,
                'wrapper'           => ['width' => '', 'class' => '', 'id' => ''],
                'menu_order'        => $order,
            ];

            // Type-specific defaults
            $field = array_merge($field, self::fieldDefaults($fieldType));

            $fields[] = $field;
        }

        return [
            'key'                   => $groupKey,
            'title'                 => 'HP: ' . $label,
            'fields'                => $fields,
            'location'              => [
                [
                    [
                        'param'    => 'post_type',
                        'operator' => '==',
                        'value'    => 'post',
                    ],
                ],
            ],
            'menu_order'            => 0,
            'position'              => 'normal',
            'style'                 => 'default',
            'label_placement'       => 'top',
            'instruction_placement' => 'label',
            'hide_on_screen'        => '',
            'active'                => true,
            'description'           => 'Auto-generated by Hocus Pocus ACF from template: ' . $templateKey,
            'show_in_rest'          => 0,
            'modified'              => time(),
        ];
    }

    /**
     * Type-specific ACF field default properties.
     */
    private static function fieldDefaults(string $type): array
    {
        return match ($type) {
            'image'        => ['return_format' => 'array', 'preview_size' => 'medium', 'library' => 'all'],
            'gallery'      => ['return_format' => 'array', 'preview_size' => 'medium', 'insert' => 'append', 'library' => 'all', 'min' => '', 'max' => '', 'min_width' => '', 'min_height' => '', 'min_size' => '', 'max_width' => '', 'max_height' => '', 'max_size' => '', 'mime_types' => ''],
            'wysiwyg'      => ['tabs' => 'all', 'toolbar' => 'full', 'media_upload' => 1, 'delay' => 0],
            'textarea'     => ['rows' => 4, 'new_lines' => 'wpautop', 'maxlength' => ''],
            'text'         => ['default_value' => '', 'placeholder' => '', 'prepend' => '', 'append' => '', 'maxlength' => ''],
            'number'       => ['default_value' => '', 'placeholder' => '', 'prepend' => '', 'append' => '', 'min' => '', 'max' => '', 'step' => ''],
            'email'        => ['default_value' => '', 'placeholder' => '', 'prepend' => '', 'append' => ''],
            'link'         => ['return_format' => 'array'],
            'date_picker'  => ['display_format' => 'd/m/Y', 'return_format' => 'Ymd', 'first_day' => 1],
            'true_false'   => ['message' => '', 'default_value' => 0, 'ui' => 1, 'ui_on_text' => '', 'ui_off_text' => ''],
            'color_picker' => ['default_value' => '', 'enable_opacity' => 0, 'return_format' => 'string'],
            'select'       => ['choices' => ['option_a' => 'Option A', 'option_b' => 'Option B', 'option_c' => 'Option C'], 'default_value' => [], 'return_format' => 'value', 'multiple' => 0, 'allow_null' => 0, 'ajax' => 0, 'placeholder' => ''],
            'oembed'       => ['width' => '', 'height' => ''],
            'file'         => ['return_format' => 'array', 'library' => 'all', 'min_size' => '', 'max_size' => '', 'mime_types' => ''],
            default        => [],
        };
    }

    /** Convert any string to a safe ACF key segment (lowercase, underscores). */
    private static function sanitiseKey(string $key): string
    {
        $key = strtolower($key);
        $key = preg_replace('/[^a-z0-9]+/', '_', $key);
        return trim($key, '_');
    }
}
