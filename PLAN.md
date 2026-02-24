# Hocus Pocus ACF — Implementation Plan (Refined)

## Context

ACF development workflow is painful: design → build fields in admin → write template code → realize fields are wrong → go back to admin → repeat. This plugin flips it to **code-first**: write templates with simple helper functions and Blade directives, and the plugin auto-registers ACF fields, syncs to acf-json, and shows placeholders during development.

## Tech Stack

- **Template Engine:** [BladeOne](https://github.com/EFTEC/BladeOne) `^4.11` (zero dependencies, single file, full Blade syntax)
- **WordPress:** Plugin architecture, hooks into template system
- **ACF:** Local JSON sync, programmatic field registration (ACF not required — plugin works without it, providing placeholders only)

## File Structure

```
hocus-pocus-acf/
├── hocus-pocus-acf.php              # Plugin bootstrap
├── composer.json                     # BladeOne dependency
├── blade-runner.php                  # Trampoline: included by WP to render blade output
├── src/
│   ├── Plugin.php                    # Main plugin class (init, hooks, lifecycle)
│   ├── Engine.php                    # BladeOne wrapper + custom directive registration
│   ├── FieldRegistry.php            # Collects ff/ef calls, maps to ACF field definitions
│   ├── TypeInference.php            # Key-name → ACF-field-type mapping logic
│   ├── Placeholders.php             # Dev-mode placeholder data generator
│   ├── AcfSync.php                  # acf-json directory management + auto-save groups
│   └── functions.php                # Global ff(), ef(), repeater(), endrepeater(), etc.
├── templates/                        # Example/starter templates
│   └── example-hero.blade.php
├── cache/                            # Compiled Blade templates (gitignored)
└── .gitignore
```

## Design Decisions

### Template Rendering (blade-runner.php trampoline)
`template_include` must return a file path. Instead of `exit()` hacks, we:
1. Detect a `.blade.php` counterpart to the resolved template
2. Store the blade template name + Engine instance in globals
3. Return `blade-runner.php` (our plugin file) from the filter
4. `blade-runner.php` calls `$engine->run($template, $vars)` and echoes output

### Template Context Tracking
`FieldRegistry` holds a `currentTemplate` string. `Engine.php` calls
`FieldRegistry::setCurrentTemplate($name)` before rendering and `::clearCurrentTemplate()`
after. All `ff()`/`ef()` calls during that render are bucketed under that template name,
which becomes the ACF field group label.

### repeater() in Dev Mode
Uses a `static $counters[]` array. Increments counter per key; returns `true` for 2
iterations then resets to `0` and returns `false`. In production, wraps `have_rows()` +
`the_row()`.

### ACF Independence
All functions check `function_exists('get_field')` before calling ACF. When ACF is
absent, dev-mode placeholders are always returned. No admin notices about missing ACF —
that's intentional (write templates first, add ACF later).

### acf-json Deduplication
Before writing a field group JSON file, compare `md5()` of new content vs existing file.
Skip write if identical, preventing unnecessary git diffs.

## Phase 1: Plugin Bootstrap + ACF-JSON Auto-Sync

### 1.1 Plugin Bootstrap (`hocus-pocus-acf.php`)
- Standard WP plugin header
- Composer autoloader require
- Instantiate `Plugin` class on `plugins_loaded`

### 1.2 ACF-JSON Auto-Setup (`AcfSync.php`)
On plugin activation:
- Detect active theme path
- Create `acf-json/` directory in theme root if not exists

On every `init`:
- Hook `acf/settings/save_json` → theme's `acf-json/`
- Hook `acf/settings/load_json` → theme's `acf-json/`

Field group JSON writing happens on `shutdown` (dev mode), triggered by `FieldRegistry`.

## Phase 2: Core Functions — `ff()` and `ef()`

### 2.1 Type Inference (`TypeInference.php`)

Pattern-match field key names to ACF types:

| Key pattern | ACF type | Placeholder |
|---|---|---|
| `*title*`, `*heading*`, `*name*` | text | "Lorem Ipsum Dolor Sit" |
| `*subtitle*`, `*tagline*` | text | "Consectetur adipiscing elit" |
| `*description*`, `*excerpt*`, `*summary*` | textarea | 2–3 lorem sentences |
| `*content*`, `*body*` | wysiwyg | Lorem paragraphs |
| `*img*`, `*image*`, `*photo*`, `*avatar*`, `*logo*` | image | picsum 800×600 |
| `*bg*`, `*background*` | image | picsum 1920×1080 |
| `*link*`, `*url*`, `*cta*` | link | `['url'=>'#','title'=>'Click Here']` |
| `*email*` | email | `hello@example.com` |
| `*phone*`, `*tel*` | text | `+1 (555) 123-4567` |
| `*date*` | date_picker | today formatted `Ymd` |
| `*number*`, `*count*`, `*qty*`, `*price*` | number | `42` |
| `*video*` | oembed | `https://www.youtube.com/watch?v=dQw4w9WgXcQ` |
| `*file*`, `*document*`, `*pdf*` | file | `['url'=>'#','filename'=>'document.pdf']` |
| `*toggle*`, `*enable*`, `*show*`, `is_*`, `has_*` | true_false | `1` |
| `*color*` | color_picker | `#3B82F6` |
| `*gallery*` | gallery | 3 picsum image arrays |
| `*select*`, `*choice*`, `*type*` | select | `'Option A'` |
| fallback | text | `"Sample text"` |

### 2.2 Functions (`functions.php`)

```php
function ff(string $key, ?string $type = null): mixed
function ef(string $key, ?string $type = null): void
function repeater(string $key, int $devRows = 2): bool
function endrepeater(): void
function hp_group(string $key): void
function hp_endgroup(): void
function hp_is_dev_mode(): bool
```

**`ff()` logic:**
1. Register key+type in `FieldRegistry` (always, even in production — used for acf-json gen)
2. If ACF active → call `get_field($key)` → return if non-null/non-false
3. If dev mode → return placeholder from `Placeholders`
4. Otherwise → return `null`

**`ef()` logic:**
1. Calls `ff()` internally
2. Context-aware output:
   - `image` type → `<img src="..." alt="...">`; handles ACF array (`['url']`) or URL string
   - `link` type → `<a href="..." ...>`; handles ACF array (`['url','title','target']`)
   - `wysiwyg` → `wp_kses_post()` (or `echo` if WP not loaded yet)
   - `gallery` → sequence of `<img>` tags
   - `true_false` → nothing (meant for conditionals)
   - default → `esc_html()` / `htmlspecialchars()`

### 2.3 Field Registry (`FieldRegistry.php`)

```php
class FieldRegistry {
    private static array $fields = [];       // [templateKey => [fieldKey => type]]
    private static ?string $currentTemplate = null;

    public static function setCurrentTemplate(string $name): void
    public static function clearCurrentTemplate(): void
    public static function register(string $key, string $type): void
    public static function getAll(): array
    public static function shutdown(): void  // writes acf-json
}
```

`shutdown()` is hooked via `add_action('shutdown', ...)` in dev mode only.
Generates one ACF field group per template, writes JSON to theme's `acf-json/`.
Skips write if content hash matches existing file.

## Phase 3: BladeOne Integration

### 3.1 Engine Setup (`Engine.php`)

```php
class Engine {
    private BladeOne $blade;

    public function __construct(string $viewsPath, string $cachePath)
    public function run(string $template, array $data = []): string
    public function registerDirectives(): void
}
```

### 3.2 Custom Blade Directives

```blade
@ef('title')                   → <?php ef('title'); ?>
@ef('title', 'textarea')       → <?php ef('title', 'textarea'); ?>
@ff('image')                   → <?php echo ff('image'); ?>
@repeater('slides')            → <?php while(repeater('slides')): ?>
@endrepeater                   → <?php endwhile; ?>
@group('hero')                 → <?php hp_group('hero'); ?>
@endgroup                      → <?php hp_endgroup(); ?>
@hasfield('show_cta')          → <?php if(ff('show_cta')): ?>
@endhasfield                   → <?php endif; ?>
@fieldgroup('Hero Section')    → <?php FieldRegistry::setCurrentTemplate('Hero Section'); ?>
```

### 3.3 Template Resolution (`template_include` filter)

1. Get resolved WP template path
2. Strip `.php` → check if `.blade.php` exists at same location
3. Also check theme root for blade template matching WP template hierarchy
4. If found: set `$GLOBALS['_hp_blade_template']` + `$GLOBALS['_hp_engine']`
5. Return path to `blade-runner.php`

### 3.4 blade-runner.php

```php
<?php
$template = $GLOBALS['_hp_blade_template'];
$engine   = $GLOBALS['_hp_engine'];
FieldRegistry::setCurrentTemplate(basename($template, '.blade.php'));
echo $engine->run($template);
FieldRegistry::clearCurrentTemplate();
```

## Phase 4: Dev Mode

Activated when `WP_DEBUG === true` OR `define('HOCUS_POCUS_DEV', true)`.

- `ff()` returns placeholders for empty/missing fields
- `FieldRegistry::shutdown()` auto-writes acf-json
- Placeholder images use `https://picsum.photos/seed/{key}/`
- Admin bar node: "🪄 Hocus Pocus: Dev — {N} fields"

Production:
- No placeholders (`ff()` returns `null` for empty fields)
- No auto-registration / acf-json writes
- Compiled templates cached

## Phase 5: WP-CLI Commands (future / stretch)

```bash
wp hocus-pocus scan     # Scan all templates, generate acf-json
wp hocus-pocus sync     # Push acf-json to database
wp hocus-pocus status   # Show registered fields vs ACF fields
```

## Implementation Order

1. `composer.json` + `.gitignore`
2. `src/TypeInference.php` + `src/Placeholders.php` (pure logic)
3. `src/FieldRegistry.php`
4. `src/functions.php`
5. `src/AcfSync.php`
6. `src/Engine.php` + `blade-runner.php`
7. `src/Plugin.php`
8. `hocus-pocus-acf.php`
9. `templates/example-hero.blade.php`

## Verification

1. Install plugin in WP site (ACF optional)
2. Create `page-about.blade.php` in theme:
   ```blade
   @extends('layouts.app')
   @section('content')
     <h1>@ef('hero_title')</h1>
     <p>@ef('hero_subtitle')</p>
     @if(ff('hero_image'))
       @ef('hero_image')
     @endif
     @repeater('features')
       <div class="feature">
         @ef('feature_title')
         @ef('feature_description')
       </div>
     @endrepeater
   @endsection
   ```
3. Visit page → placeholder content renders
4. Check `{theme}/acf-json/` → `group_page_about.json` generated
5. ACF Admin → field group appears, importable
6. Fill real content → placeholders replaced
