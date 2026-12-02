{{--
    Hero realizacji „Poradnia Rodzinna" — nadpisuje widok core
    (cms::blocks.hero) samym faktem istnienia tego pliku.

    Zdjęcie idzie na całą szerokość i jest przykryte granatowym
    gradientem, bo makieta wymaga białego tekstu na fotografii budynku.
    Gradient jest najciemniejszy tam, gdzie leży treść, żeby kontrast
    trzymał 4,5:1 niezależnie od tego, jakie zdjęcie wgra redakcja —
    to była jedna z uwag do projektu.

    Na wąskich ekranach treść ląduje pod zdjęciem (również z uwag),
    więc nie polegamy na czytelności tekstu na małej fotografii.
--}}
<section @class(['hero', 'hero--centered' => $variant->modifier() === 'centered'])>
    @if ($image)
        {{-- Bez aria-hidden na całym kontenerze: podpis jest informacją
             dla odwiedzającego, a o tym, czy sama fotografia ma być
             zapowiadana, decyduje flaga „obraz dekoracyjny" w panelu. --}}
        <div class="hero__media">
            <x-ui.image :image="$image" sizes="100vw" class="hero__image" />

            @if ($imageCaption !== '')
                <p class="hero__caption">{{ $imageCaption }}</p>
            @endif
        </div>
    @endif

    <div class="container hero__inner">
        <div class="hero__content">
            @if ($eyebrow !== '')
                {{-- Nadtytuł wizualny, nie nagłówek — struktura dokumentu
                     zostaje nietknięta. --}}
                <p class="hero__eyebrow">{{ $eyebrow }}</p>
            @endif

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
