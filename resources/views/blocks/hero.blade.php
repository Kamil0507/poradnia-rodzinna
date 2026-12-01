{{--
    Hero realizacji „Poradnia Rodzinna" — nadpisuje widok core
    (cms::blocks.hero) samym faktem istnienia tego pliku.

    Zdjęcie jest tłem przykrytym gradientem, bo makieta wymaga białego
    tekstu na fotografii budynku. Gradient jest ciemny u dołu i po lewej,
    żeby kontrast tekstu trzymał 4,5:1 niezależnie od tego, jakie zdjęcie
    wgra redakcja — to była jedna z uwag do projektu.

    Na wąskich ekranach treść ląduje pod zdjęciem (również z uwag),
    więc nie polegamy na czytelności tekstu na małej fotografii.
--}}
<section @class(['hero', 'hero--centered' => $variant->modifier() === 'centered'])>
    @if ($image)
        <div class="hero__media" aria-hidden="true">
            <x-ui.image :image="$image" sizes="100vw" class="hero__image" />
        </div>
    @endif

    <div class="container hero__inner">
        <div class="hero__content">
            <x-ui.heading :level="$level" class="hero__heading">{{ $heading }}</x-ui.heading>

            @if ($lead !== '')
                <p class="hero__lead">{{ $lead }}</p>
            @endif

            @if ($cta || $ctaSecondary)
                <p class="hero__actions">
                    <x-ui.button :link="$cta" class="hero__cta" />
                    <x-ui.button :link="$ctaSecondary" variant="secondary" class="hero__cta" />
                </p>
            @endif

            @if ($phoneNote !== '')
                <p class="hero__note">{{ $phoneNote }}</p>
            @endif
        </div>
    </div>
</section>
