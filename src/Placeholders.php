<?php

namespace HocusPocus;

/**
 * Generates realistic-looking placeholder values for dev mode.
 */
class Placeholders
{
    private static array $titles = [
        'Lorem Ipsum Dolor Sit',
        'Amet Consectetur Adipiscing',
        'Sed Do Eiusmod Tempor',
        'Ut Labore Et Dolore',
        'Magna Aliqua Enim',
    ];

    private static array $subtitles = [
        'Consectetur adipiscing elit',
        'Sed do eiusmod tempor incididunt',
        'Ut labore et dolore magna aliqua',
        'Quis nostrud exercitation ullamco',
    ];

    private static array $sentences = [
        'Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.',
        'Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat.',
        'Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur.',
        'Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum.',
    ];

    /**
     * Return a placeholder value for the given ACF type and field key.
     *
     * @param string $type ACF field type
     * @param string $key  Field key (used as image seed for consistent images)
     * @return mixed
     */
    public static function get(string $type, string $key = ''
    ): mixed {
        $seed = preg_replace('/[^a-z0-9]/i', '', $key) ?: 'placeholder';

        return match ($type) {
            'text'         => self::getText($key),
            'textarea'     => implode(' ', array_slice(self::$sentences, 0, 2)),
            'wysiwyg'      => '<p>' . implode('</p><p>', self::$sentences) . '</p>',
            'image'        => self::getImage($key, $seed),
            'gallery'      => self::getGallery($seed),
            'link'         => ['url' => '#', 'title' => 'Click Here', 'target' => ''],
            'email'        => 'hello@example.com',
            'date_picker'  => date('Ymd'),
            'number'       => 42,
            'oembed'       => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'file'         => ['url' => '#', 'filename' => 'document.pdf', 'title' => 'Sample Document'],
            'true_false'   => 1,
            'color_picker' => '#3B82F6',
            'select'       => 'Option A',
            default        => 'Sample text',
        };
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    private static function getText(string $key): string
    {
        $key = strtolower($key);

        if (preg_match('/\b(phone|tel|mobile)\b/', $key)) {
            return '+1 (555) 123-4567';
        }

        if (preg_match('/\b(subtitle|tagline|caption)\b/', $key)) {
            return self::$subtitles[array_rand(self::$subtitles)];
        }

        return self::$titles[array_rand(self::$titles)];
    }

    /**
     * Returns an ACF-style image array.
     * Uses picsum.photos with a seed derived from the field key for consistency.
     */
    private static function getImage(string $key, string $seed): array
    {
        $isBackground = (bool) preg_match('/\b(bg|background)\b/i', $key);
        [$w, $h]      = $isBackground ? [1920, 1080] : [800, 600];

        $url = "https://picsum.photos/seed/{$seed}/{$w}/{$h}";

        return [
            'ID'          => 0,
            'id'          => 0,
            'url'         => $url,
            'src'         => $url,
            'width'       => $w,
            'height'      => $h,
            'alt'         => ucwords(str_replace('_', ' ', $key)),
            'caption'     => '',
            'description' => '',
            'mime_type'   => 'image/jpeg',
            'sizes'       => [
                'thumbnail'        => $url,
                'medium'           => $url,
                'large'            => $url,
                'full'             => $url,
                'thumbnail-width'  => 150,
                'thumbnail-height' => 150,
                'medium-width'     => 300,
                'medium-height'    => 225,
                'large-width'      => 800,
                'large-height'     => 600,
            ],
        ];
    }

    /**
     * Returns an array of 3 ACF-style image arrays for gallery fields.
     */
    private static function getGallery(string $seed): array
    {
        $images = [];
        for ($i = 1; $i <= 3; $i++) {
            $images[] = self::getImage('gallery', "{$seed}{$i}");
        }
        return $images;
    }
}
