{{--
    Widok CORE bloku Hero (cms::blocks.hero).

    Neutralny semantycznie i prawie bez designu — to punkt wyjścia.
    Projekt nadpisuje go, tworząc resources/views/blocks/hero.blade.php;
    renderer sam wybierze wersję projektu, bez żadnej konfiguracji.

    Zmienne pochodzą z HeroBlock::data():
      $heading (string), $lead (string), $image (?ImageData),
      $cta (?LinkData), $variant (HeroVariant), $level (string)
--}}
<section class="hero hero--{{ $variant->modifier() }}" aria-labelledby="{{ $headingId }}">
    <div class="container hero__inner">
        <div class="hero__content">
            <x-ui.heading :level="$level" :id="$headingId" class="hero__heading">{{ $heading }}</x-ui.heading>

            @if ($lead !== '')
                <p class="hero__lead">{{ $lead }}</p>
            @endif

            <x-ui.button :link="$cta" class="hero__cta" />
        </div>

        @if ($image)
            <div class="hero__media">
                <x-ui.image
                    :image="$image"
                    sizes="(min-width: 48rem) 50vw, 100vw"
                    class="hero__image"
                />
            </div>
        @endif
    </div>
</section>
