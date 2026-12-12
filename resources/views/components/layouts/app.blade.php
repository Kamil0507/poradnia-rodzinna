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
@endphp

<!DOCTYPE html>
<html lang="pl" data-text-size="base">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    @if ($page)
        {{-- Tytuł, opis, canonical, robots i Open Graph.
             W podglądzie szkicu robots wymusza noindex. --}}
        <x-seo :page="$page" :preview="$preview" />
        <x-schema :page="$page" :blocks="$blocks" />
    @elseif ($title)
        {{-- Strona spoza panelu: tytuł w tym samym formacie co SEO stron,
             a wyszukiwarka nie ma jej indeksować. --}}
        <title>{{ $site->siteName !== '' && $title !== $site->siteName ? $title.' — '.$site->siteName : $title }}</title>
        <meta name="robots" content="noindex">
    @endif

    {{--
        Ustawienia dostępności nakładamy przed pierwszym malowaniem, zanim
        pobierze się moduł. Inaczej osoba, która wybrała wysoki kontrast,
        dostawałaby przy każdym wejściu błysk zwykłej strony.
    --}}
    <script>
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

    @if (! $preview)
        @include('cms::partials.analytics')
    @endif
</head>
<body class="page" id="gora">
    <a class="skip-link" href="#main">Przejdź do treści</a>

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
                        <li>
                            <a href="{{ $phoneHref }}">
                                <x-ui.icon name="phone" />
                                Rejestracja: {{ $site->contactPhone }}
                            </a>
                        </li>
                    @endif

                    @if ($site->contactEmail)
                        <li>
                            <a href="mailto:{{ $site->contactEmail }}">
                                <x-ui.icon name="mail" />
                                {{ $site->contactEmail }}
                            </a>
                        </li>
                    @endif
                </ul>

                <div class="topbar__tools">
                    <div class="a11y" role="group" aria-labelledby="rozmiar-tekstu" data-a11y-controls hidden>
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

                    <div class="a11y" data-a11y-controls hidden>
                        <button type="button" class="a11y__btn a11y__btn--wide" data-contrast-toggle aria-pressed="false">
                            <x-ui.icon name="contrast" />
                            Wysoki kontrast
                        </button>
                    </div>

                    <x-nav handle="pasek-dostepnosci" label="Skróty dostępności" :current="false" />
                </div>
            </div>
        </div>

        <div class="site-header">
            <div class="container site-header__top">
                <a class="site-header__logo" href="{{ url('/') }}">
                    <x-ui.logo />
                    <span class="site-header__wordmark">{{ $site->siteName }}</span>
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

                    {{-- Ukryty do czasu podpięcia obsługi: bez JS-a menu i tak
                         jest rozwinięte, więc przycisk nie miałby co zwijać. --}}
                    <button
                        type="button"
                        class="site-header__toggle"
                        data-nav-toggle
                        aria-expanded="false"
                        aria-controls="menu-glowne"
                        hidden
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
        {{-- Ścieżka powrotu. Model stron jest płaski, więc poziomy są
             dwa: strona główna i ta, na której stoimy. Ostatni element
             nie jest odnośnikiem — prowadziłby tam, gdzie już jesteśmy. --}}
        <nav class="breadcrumbs" aria-label="Ścieżka nawigacji">
            <div class="container">
                <ol class="breadcrumbs__list">
                    <li><a href="{{ url('/') }}">Strona główna</a></li>
                    <li aria-current="page">{{ $page->title }}</li>
                </ol>
            </div>
        </nav>
    @endif

    <main id="main">
        {{ $slot }}
    </main>

    <footer class="site-footer">
        <div class="site-footer__main">
            <div class="container site-footer__inner">
                <div class="site-footer__col">
                    <span class="site-footer__brand">
                        <x-ui.logo />
                        <span class="site-footer__name">{{ $site->siteName }}</span>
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

                <a class="site-footer__top-link" href="#gora">
                    Wróć na górę strony
                    <x-ui.icon name="arrow-up" />
                </a>
            </div>
        </div>

        @if ($site->footerStripText || $footerStripImage)
            {{-- Pas pod stopką: informacja o dofinansowaniu, logotypy
                 partnerów, certyfikaty. Osobna, biała sekcja, bo
                 zestawienie znaków UE ma zasady użycia i nie wolno
                 go kłaść na ciemnym tle. --}}
            <div class="funding">
                <div class="container">
                    @if ($site->footerStripText)
                        <p class="funding__note">
                            {{ $site->footerStripText }}

                            @if ($site->footerStripLink)
                                <a href="{{ $site->footerStripLink['url'] }}">{{ $site->footerStripLink['label'] }}</a>
                            @endif
                        </p>
                    @endif

                    @if ($footerStripImage)
                        <x-ui.image :image="$footerStripImage" sizes="(min-width: 48rem) 42rem, 100vw" class="funding__logos" />
                    @endif
                </div>
            </div>
        @endif
    </footer>
</body>
</html>
