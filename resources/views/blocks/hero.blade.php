{{--
    Hero realizacji „Poradnia Rodzinna", wariant A3 — nadpisuje widok core
    (cms::blocks.hero) samym faktem istnienia tego pliku.

    Zdjęcie idzie na całą szerokość, a tekst leży na białym welonie
    wyciągniętym od lewej. Welon jest nieprzezroczysty pod samą treścią,
    więc kontrast liter trzyma się niezależnie od tego, jaką fotografię
    wgra redakcja. Po prawej zdjęcie zostaje w kolorze.

    Na wąskich ekranach treść ląduje pod zdjęciem, bo tekst na małej
    fotografii jest nieczytelny niezależnie od welonu.
--}}
<section @class(['hero', 'hero--centered' => $variant->modifier() === 'centered']) aria-labelledby="{{ $headingId }}">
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
                <p class="eyebrow">{{ $eyebrow }}</p>
            @endif

            <x-ui.heading :level="$level" :id="$headingId" class="hero__heading">
                {{ $heading }}@if ($headingAccent !== '') <span class="hero__accent">{{ $headingAccent }}</span>@endif
            </x-ui.heading>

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
