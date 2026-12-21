@props([
    'page' => null,
    'preview' => false,
    'blocks' => null,
    // Tytuł strony, która nie jest rekordem z panelu (np. strona błędu).
    'title' => null,
])

@php
    // tel:+48… — wspólny helper z blokami, żeby numer działał też
    // z zagranicznej karty SIM.
    $phoneHref = \App\Blocks\PhoneNumber::telHref((string) $site->contactPhone);
    $phoneAltHref = \App\Blocks\PhoneNumber::telHref((string) $site->contactPhoneAlt);
@endphp

<!DOCTYPE html>
<html lang="pl" data-text-size="base">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    {{-- Znak Poradni na białym tle: Google pokazuje faviconę w wynikach
         na telefonie, a iOS bierze apple-touch-icon na ekran główny. --}}
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-32.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">

    @if ($page)
        {{-- Tytuł, opis, canonical, robots i Open Graph.
             W podglądzie szkicu robots wymusza noindex. --}}
        <x-seo :page="$page" :preview="$preview" />
        <x-schema :page="$page" :blocks="$blocks" />
    @elseif ($title)
        {{-- Strona spoza panelu: tytuł w tym samym formacie co SEO stron,
             a wyszukiwarka nie ma jej indeksować. --}}
        <title>{{ $site->pageTitle($title) }}</title>
        <meta name="robots" content="noindex">
    @endif

    {{--
        Ustawienia dostępności nakładamy przed pierwszym malowaniem, zanim
        pobierze się moduł. Inaczej osoba, która wybrała wysoki kontrast,
        dostawałaby przy każdym wejściu błysk zwykłej strony.

        Klasa „js" też musi być od pierwszego malowania: przy niej CSS od
        razu zwija menu mobilne i pokazuje kontrolki działające tylko ze
        skryptem. Gdyby robił to dopiero moduł, treść skakałaby o kilkaset
        pikseli w dół i w górę (CLS) — i uciekała spod palca.
    --}}
    {{--
        Zabezpieczenie: moduł po podpięciu menu ustawia „js-ready". Moduły
        wykonują się zawsze przed DOMContentLoaded, więc jeśli wtedy tej
        klasy nie ma, moduł się nie wczytał albo wywrócił. Zdejmujemy „js"
        i wraca widok bez skryptu — rozwinięte menu, pełna lista badań —
        zamiast zwiniętego menu bez działającego przycisku.
    --}}
    <script>
        document.documentElement.classList.add('js');
        document.addEventListener('DOMContentLoaded', function () {
            setTimeout(function () {
                if (!document.documentElement.classList.contains('js-ready')) {
                    document.documentElement.classList.remove('js');
                }
            }, 0);
        });
        try {
            var p = JSON.parse(localStorage.getItem('poradnia:dostepnosc')) || {};
            if (['large', 'largest'].indexOf(p.textSize) > -1) {
                document.documentElement.dataset.textSize = p.textSize;
            }
            if (p.contrast === 'high') {
                document.documentElement.dataset.contrast = 'high';
            }
        } catch (e) {}
    </script>

    @vite(['resources/scss/app.scss', 'resources/js/app.js'])

    {{-- Skrypty z panelu (Skrypty i zgody), w tym GA. Spoza kategorii
         „niezbędne" wychodzą uśpione i budzi je dopiero zgoda. --}}
    @if (! $preview)
        <x-cms::tracking-head :consent="$consent" />
    @endif
</head>
{{-- page--etr: strona zbiorcza tekstu łatwego do czytania. Jej bloki
     (karty, kroki, spis) są te same co na zwykłych stronach, ale dostają
     oprawę ETR: większy tekst, duże piktogramy i numery, krótkie wiersze. --}}
<body @class(['page', 'page--etr' => $page?->slug === 'tekst-latwy-do-czytania']) id="gora">
    <a class="skip-link" href="#main">Przejdź do treści</a>

    {{-- Baner zgód stoi w kodzie zaraz po skip linku: na ekranie jest
         na dole, ale klawiatura trafia na niego od razu, zamiast
         przechodzić całą stronę, żeby podjąć decyzję. W podglądzie
         szkicu go nie ma — tam nic nie śledzimy. --}}
    @unless ($preview)
        <x-consent-banner :consent="$consent ?? null" />
    @endunless

    @if ($preview)
        <p class="preview-bar" role="status">
            <strong>Podgląd wersji roboczej.</strong>
            Ta treść nie jest opublikowana — odwiedzający widzą co innego.
        </p>
    @endif

    {{--
        Pasek dostępności i nagłówek tworzą razem jeden landmark banner.
        Pasek stał wcześniej poza landmarkami, więc osoba przechodząca
        po regionach czytnikiem ekranu omijała telefon i przełączniki.
    --}}
    <header>
        {{--
            Pasek dostępności. Narzędzia (rozmiar tekstu, wysoki kontrast) są
            przyciskami sterującymi wyglądem, odnośniki obok prowadzi redakcja
            w menu „pasek-dostepnosci" — to są podstrony, nie funkcje.
        --}}
        <div class="topbar">
            <div class="container topbar__inner">
                <ul class="topbar__contact">
                    @if ($phoneHref)
                        {{-- Napis „Rejestracja” tylko dla czytnika: w wąskim pasku
                             liczy się miejsce, a ikona telefonu mówi to samo. --}}
                        <li class="topbar__phones">
                            <x-ui.icon name="phone" />
                            <span class="sr-only">Rejestracja:</span>
                            <a href="{{ $phoneHref }}">{{ $site->contactPhone }}</a>
                            @if ($phoneAltHref)
                                <span aria-hidden="true">·</span>
                                <span class="sr-only">lub</span>
                                <a href="{{ $phoneAltHref }}">{{ $site->contactPhoneAlt }}</a>
                            @endif
                        </li>
                    @endif

                    {{-- E-mail nie mieści się w jednym wierszu z narzędziami
                         dostępności (prośba Zamawiającego o niższy pasek).
                         Jest w stopce i w bloku Kontakt. --}}
                </ul>

                <div class="topbar__tools">
                    <div class="a11y js-only" role="group" aria-labelledby="rozmiar-tekstu" data-a11y-controls>
                        <span class="a11y__label" id="rozmiar-tekstu">Rozmiar tekstu</span>

                        @foreach ([
                            'base' => 'Rozmiar standardowy',
                            'large' => 'Tekst powiększony',
                            'largest' => 'Tekst mocno powiększony',
                        ] as $size => $description)
                            <button
                                type="button"
                                class="a11y__btn a11y__btn--size-{{ $size }}"
                                data-text-size-option="{{ $size }}"
                                aria-pressed="{{ $size === 'base' ? 'true' : 'false' }}"
                            >
                                <span aria-hidden="true">A</span>
                                <span class="sr-only">{{ $description }}</span>
                            </button>
                        @endforeach
                    </div>

                    <div class="a11y js-only" data-a11y-controls>
                        <button type="button" class="a11y__btn a11y__btn--wide" data-contrast-toggle aria-pressed="false">
                            <x-ui.icon name="contrast" />
                            {{-- Na małym laptopie widać krótkie „Kontrast”, żeby pasek
                                 zmieścił się w jednym wierszu; czytnik ekranu zawsze
                                 czyta pełną nazwę. --}}
                            <span class="a11y__full">Wysoki kontrast</span>
                            <span class="a11y__short" aria-hidden="true">Kontrast</span>
                        </button>
                    </div>

                    <x-nav handle="pasek-dostepnosci" label="Skróty dostępności" :current="false" />
                </div>
            </div>
        </div>

        <div class="site-header">
            <div class="container site-header__top">
                <a class="site-header__logo" href="{{ url('/') }}">
                    <x-ui.logo :alt="$site->siteName.', strona główna'" />
                </a>

                @if ($site->address)
                    <address class="site-header__address">
                        <x-ui.icon name="pin" />
                        <span>{!! nl2br(e($site->address)) !!}</span>
                    </address>
                @endif

                <div class="site-header__actions">
                    @if ($phoneHref)
                        <a class="site-header__call" href="{{ $phoneHref }}">
                            <x-ui.icon name="phone" />
                            <span class="sr-only">{{ $site->headerCtaLabel }}: {{ $site->contactPhone }}</span>
                        </a>

                        <a class="btn btn--primary site-header__cta" href="{{ $phoneHref }}">
                            <x-ui.icon name="phone" />
                            {{ $site->headerCtaLabel }}
                        </a>
                    @endif

                    {{-- Tylko ze skryptem (js-only): bez JS-a menu i tak jest
                         rozwinięte, więc przycisk nie miałby co zwijać. --}}
                    <button
                        type="button"
                        class="site-header__toggle js-only"
                        data-nav-toggle
                        aria-expanded="false"
                        aria-controls="menu-glowne"
                    >
                        <x-ui.icon name="menu" />
                        Menu
                    </button>
                </div>
            </div>

            <div class="container site-header__nav is-open" id="menu-glowne">
                <x-nav handle="main" label="Menu główne" />
            </div>
        </div>
    </header>

    @if ($page && $page->slug !== (string) config('cms.home_slug'))
        {{-- Ścieżka powrotu: strona główna, strony nadrzędne z hierarchii
             (PageHierarchy, wskazanej w mapie strony) i bieżąca strona.
             Ostatni element nie jest odnośnikiem — prowadziłby tam, gdzie
             już jesteśmy. --}}
        <nav class="breadcrumbs" aria-label="Ścieżka nawigacji">
            <div class="container">
                <ol class="breadcrumbs__list">
                    <li><a href="{{ url('/') }}">Strona główna</a></li>
                    @foreach ($breadcrumbAncestors ?? [] as $crumb)
                        <li><a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a></li>
                    @endforeach
                    <li aria-current="page">{{ $page->title }}</li>
                </ol>
            </div>
        </nav>
    @endif

    <main id="main" tabindex="-1">
        {{ $slot }}
    </main>

    <footer class="site-footer">
        <div class="site-footer__main">
            <div class="container site-footer__inner">
                <div class="site-footer__col">
                    {{-- Czerwone logo na granacie ginie, więc stoi na białej plakietce. --}}
                    <span class="site-footer__brand">
                        <x-ui.logo :alt="$site->siteName" />
                    </span>

                    @if ($site->legalName)
                        <p class="site-footer__legal">{{ $site->legalName }}</p>
                    @endif

                    @if ($site->address)
                        <address class="site-footer__address">{!! nl2br(e($site->address)) !!}</address>
                    @endif
                </div>

                {{-- Kolumny linków prowadzi redakcja w panelu (Menu),
                     więc dołożenie skrótu nie wymaga programisty. --}}
                <div class="site-footer__col">
                    <x-nav handle="footer-skroty" label="Na skróty" variant="column" :current="false" />
                </div>

                <div class="site-footer__col">
                    <x-nav handle="footer-informacje" label="Informacje" variant="column" :current="false" />
                </div>

                <div class="site-footer__col">
                    <p class="site-footer__title">{{ $site->footerContactTitle }}</p>

                    @if ($phoneHref)
                        <p class="site-footer__phone">
                            <a href="{{ $phoneHref }}">{{ $site->contactPhone }}</a>
                        </p>
                    @endif

                    @if ($phoneAltHref)
                        <p class="site-footer__phone">
                            <a href="{{ $phoneAltHref }}">{{ $site->contactPhoneAlt }}</a>
                        </p>
                    @endif

                    @if ($site->contactEmail)
                        <p><a href="mailto:{{ $site->contactEmail }}">{{ $site->contactEmail }}</a></p>
                    @endif

                    @if ($site->footerNote)
                        <p class="site-footer__note">{{ $site->footerNote }}</p>
                    @endif

                    @if ($site->socials !== [])
                        <ul class="site-footer__socials">
                            @foreach ($site->socials as $social)
                                <li>
                                    <a href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer me">
                                        {{ $social['platform'] }}
                                        <x-ui.new-tab-hint target="_blank" />
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            <div class="container site-footer__bottom">
                <p>&copy; {{ now()->year }} {{ $site->siteName }}. Wszystkie prawa zastrzeżone.</p>

                {{-- Przycisk, nie odnośnik: otwiera panel zgód na tej samej
                     stronie. Bez skryptu nie miałby czego otworzyć, więc
                     do tego czasu jest ukryty. --}}
                <button type="button" class="site-footer__consent" data-consent-manage hidden>Ustawienia cookies</button>

                <a class="site-footer__top-link" href="#gora">
                    Wróć na górę strony
                    <x-ui.icon name="arrow-up" />
                </a>
            </div>
        </div>

        @if ($fundingItems !== [])
            {{-- Pas projektów unijnych: zestawienie znaków, klauzula
                 i odnośnik, po jednej pozycji na projekt. Osobna, biała
                 sekcja, bo zestawienia znaków UE nie wolno kłaść na
                 ciemnym tle. --}}
            <div class="funding">
                <ul class="container funding__list" role="list">
                    @foreach ($fundingItems as $funding)
                        <li class="funding__item">
                            @if ($funding['image'])
                                <x-ui.image :image="$funding['image']" sizes="(min-width: 48rem) 48rem, 100vw" class="funding__logos" />
                            @endif

                            @if ($funding['item']->text)
                                <p class="funding__note">{{ $funding['item']->text }}</p>
                            @endif

                            @if ($funding['item']->link)
                                <p class="funding__more"><a href="{{ $funding['item']->link['url'] }}">{{ $funding['item']->link['label'] }}</a></p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </footer>

    @if (! $preview)
        <x-cms::tracking-body :consent="$consent" />
    @endif
</body>
</html>
