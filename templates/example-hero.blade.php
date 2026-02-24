{{--
  Example: Hero section template
  ─────────────────────────────────────────────────────────────────────────────
  Drop this (or a similar file) in your theme root and name it to match a
  WordPress template file — e.g. page-about.blade.php alongside page-about.php.

  Hocus Pocus will:
    • Serve placeholder content immediately (dev mode)
    • Auto-generate an ACF field group in acf-json/ on shutdown
    • Swap placeholders for real content once fields are filled in ACF admin

  Available directives:
    @ef('key')              — echo field with context-aware markup
    @ff('key')              — return raw field value
    @hasfield('key') ... @endhasfield  — conditional wrapper
    @repeater('key') ... @endrepeater  — repeater loop
    @fieldgroup('Name')    — override the field group name for this section
--}}

@fieldgroup('Hero')

<section class="hero" @hasfield('hero_bg_image') style="background-image: url('{{ ff('hero_bg_image')['url'] ?? '' }}')" @endhasfield>

  <div class="hero__inner">

    {{-- Main headline --}}
    <h1 class="hero__title">@ef('hero_title')</h1>

    {{-- Subtitle --}}
    <p class="hero__subtitle">@ef('hero_subtitle')</p>

    {{-- Rich-text body copy --}}
    @hasfield('hero_description')
      <div class="hero__body">
        @ef('hero_description', 'wysiwyg')
      </div>
    @endhasfield

    {{-- CTA button --}}
    @hasfield('hero_cta_link')
      <div class="hero__cta">
        @ef('hero_cta_link', 'link')
      </div>
    @endhasfield

  </div>

</section>

{{-- ── Feature cards repeater ─────────────────────────────────────────────── --}}

@fieldgroup('Features')

<section class="features">

  <h2 class="features__heading">@ef('features_heading')</h2>
  <p class="features__subheading">@ef('features_subheading', 'textarea')</p>

  <div class="features__grid">

    @repeater('features_list')

      <article class="feature-card">

        <figure class="feature-card__image">
          @ef('feature_icon', 'image')
        </figure>

        <div class="feature-card__body">
          <h3 class="feature-card__title">@ef('feature_title')</h3>
          <p class="feature-card__text">@ef('feature_description', 'textarea')</p>

          @hasfield('feature_cta_link')
            <div class="feature-card__link">
              @ef('feature_cta_link', 'link')
            </div>
          @endhasfield
        </div>

      </article>

    @endrepeater

  </div>

</section>

{{-- ── Gallery example ─────────────────────────────────────────────────────── --}}

@fieldgroup('Gallery')

@hasfield('gallery_images')
<section class="gallery">
  <h2 class="gallery__title">@ef('gallery_title')</h2>
  <div class="gallery__grid">
    @ef('gallery_images', 'gallery')
  </div>
</section>
@endhasfield
