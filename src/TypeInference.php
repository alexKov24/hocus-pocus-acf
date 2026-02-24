<?php

namespace HocusPocus;

/**
 * Infers an ACF field type from a field key name via pattern matching.
 */
class TypeInference
{
    /**
     * Ordered pattern rules: [regex, acf_type]
     * More specific patterns must come before broader ones.
     */
    private static array $rules = [
        // Images
        ['/\b(bg|background)\b/i',                          'image'],
        ['/\b(img|image|photo|avatar|logo|thumbnail)\b/i',  'image'],
        ['/\bgallery\b/i',                                   'gallery'],

        // Rich content
        ['/\b(content|body)\b/i',                           'wysiwyg'],
        ['/\b(description|excerpt|summary|bio|about)\b/i',  'textarea'],
        ['/\b(subtitle|tagline|caption)\b/i',               'text'],
        ['/\b(title|heading|headline|name|label)\b/i',      'text'],

        // Links / URLs
        ['/\b(cta|call_to_action)\b/i',                     'link'],
        ['/\b(link|url|href)\b/i',                          'link'],

        // Contact
        ['/\bemail\b/i',                                    'email'],
        ['/\b(phone|tel|mobile|fax)\b/i',                   'text'],

        // Date/time
        ['/\bdate\b/i',                                     'date_picker'],

        // Numbers
        ['/\b(number|count|qty|quantity|price|amount|total|score|rating|order)\b/i', 'number'],

        // Media
        ['/\bvideo\b/i',                                    'oembed'],
        ['/\b(file|document|pdf|attachment|download)\b/i',  'file'],

        // Boolean
        ['/\b(toggle|enable|disabled|visible|show|hide|featured)\b/i', 'true_false'],
        ['/^(is_|has_|show_|hide_|enable_|disable_)/i',    'true_false'],

        // Color
        ['/\b(color|colour)\b/i',                           'color_picker'],

        // Select
        ['/\b(select|choice|type|category|status|mode|style|layout|variant|size)\b/i', 'select'],
    ];

    /**
     * Infer the ACF field type from a field key.
     *
     * @param string $key Field key, e.g. "hero_image", "post_title", "is_featured"
     * @return string     ACF field type slug
     */
    public static function infer(string $key): string
    {
        // Normalise: convert camelCase / PascalCase to snake_case for matching
        $normalised = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $key));

        foreach (self::$rules as [$pattern, $type]) {
            if (preg_match($pattern, $normalised)) {
                return $type;
            }
        }

        return 'text';
    }
}
