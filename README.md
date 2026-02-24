# Hocus Pocus ACF

> Code-first ACF field registration with Blade template support and dev-mode placeholders.

Stop toggling between the ACF admin and your code editor. Write your template first — the plugin takes care of the rest.

---

## How it works

1. Create a `.blade.php` template in your theme (naming matches WP's template hierarchy)
2. Use `@ef()` / `@ff()` helpers to reference fields
3. Visit the page — **placeholder content renders immediately** in dev mode
4. Check your theme's `acf-json/` folder — **field group JSON is auto-generated**
5. Import into ACF admin, fill in real content, done

---

## Requirements

- PHP 8.0+
- WordPress 6.0+
- [ACF Pro](https://www.advancedcustomfields.com/) (optional — placeholders work without it)

---

## Installation

```bash
cd wp-content/plugins/hocus-pocus-acf
composer install
```

Activate the plugin in WP Admin. That's it.

---

## Dev mode

Dev mode is on when `WP_DEBUG` is `true`, or:

```php
// wp-config.php
define('HOCUS_POCUS_DEV', true);
```

In dev mode:
- Empty/missing fields return realistic placeholders
- ACF field group JSON is written to `{theme}/acf-json/` on every request
- Admin bar shows a 🪄 badge with field count

---

## Blade directives

| Directive | Description |
|---|---|
| `@ef('key')` | Echo field with smart markup (auto-escaping, `<img>` for images, `<a>` for links) |
| `@ef('key', 'type')` | Echo with explicit type override |
| `@ff('key')` | Echo raw field value (for use in attributes) |
| `@repeater('key') … @endrepeater` | Repeater loop |
| `@hasfield('key') … @endhasfield` | Conditional wrapper |
| `@group('key') … @endgroup` | ACF group context |
| `@fieldgroup('Label')` | Override field group name for subsequent fields |

All standard Blade directives work too: `@if`, `@foreach`, `@extends`, `@section`, `{{ }}`, etc.

---

## Example template

**`page-about.blade.php`** (theme root or `views/` / `templates/` subdirectory):

```blade
@extends('layouts.app')

@section('content')

  @fieldgroup('About Hero')

  <section class="hero">
    <h1>@ef('hero_title')</h1>
    <p>@ef('hero_subtitle')</p>

    @hasfield('hero_image')
      @ef('hero_image')
    @endhasfield

    @ef('hero_cta_link', 'link')
  </section>

  @fieldgroup('Team')

  <section class="team">
    <h2>@ef('team_heading')</h2>

    @repeater('team_members')
      <div class="member">
        @ef('member_photo', 'image')
        <h3>@ef('member_name')</h3>
        <p>@ef('member_bio', 'textarea')</p>
      </div>
    @endrepeater
  </section>

@endsection
```

---

## Type inference

Field types are inferred from key names. You can always override with the second argument.

| Key pattern | Inferred type |
|---|---|
| `*title*`, `*heading*`, `*name*` | `text` |
| `*description*`, `*excerpt*` | `textarea` |
| `*content*`, `*body*` | `wysiwyg` |
| `*image*`, `*photo*`, `*logo*` | `image` |
| `*bg*`, `*background*` | `image` (1920×1080 placeholder) |
| `*gallery*` | `gallery` |
| `*link*`, `*url*`, `*cta*` | `link` |
| `*email*` | `email` |
| `*date*` | `date_picker` |
| `*number*`, `*price*`, `*count*` | `number` |
| `*video*` | `oembed` |
| `*toggle*`, `is_*`, `has_*` | `true_false` |
| `*color*` | `color_picker` |
| `*select*`, `*type*`, `*status*` | `select` |

---

## Global PHP functions

Available in any template (Blade or plain PHP):

```php
ff('key', 'type?')   // → mixed  — fetch field value
ef('key', 'type?')   // → void   — echo field with markup
repeater('key')      // → bool   — use in while() loop
hp_is_dev_mode()     // → bool
```

---

## acf-json output

One JSON file is written per `@fieldgroup` (or per template if no `@fieldgroup` is used):

```
{theme}/acf-json/
  group_hp_about_hero.json
  group_hp_team.json
```

Files are only rewritten when their content changes (MD5 comparison), so your git history stays clean.
