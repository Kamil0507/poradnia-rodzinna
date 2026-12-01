@props([
    'page' => null,
    'preview' => false,
    'blocks' => null,
])

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    @if ($page)
        {{-- Tytuł, opis, canonical, robots i Open Graph.
             W podglądzie szkicu robots wymusza noindex. --}}
        <x-seo :page="$page" :preview="$preview" />
        <x-schema :page="$page" :blocks="$blocks" />
    @endif

    @vite(['resources/scss/app.scss', 'resources/js/app.js'])

    @if (! $preview)
        @include('cms::partials.analytics')
    @endif
</head>
<body class="page">
    <a class="skip-link" href="#main">Przejdź do treści</a>

    @if ($preview)
        <p class="preview-bar" role="status">
            <strong>Podgląd wersji roboczej.</strong>
            Ta treść nie jest opublikowana — odwiedzający widzą co innego.
        </p>
    @endif

    <header class="site-header">
        <div class="container site-header__inner">
            <a class="site-header__logo" href="{{ url('/') }}">{{ $site->siteName }}</a>

            <x-nav handle="main" label="Menu główne" />
        </div>
    </header>

    <main id="main">
        {{ $slot }}
    </main>

    <footer class="site-footer">
        <div class="container site-footer__inner">
            <div class="site-footer__col">
                <p class="site-footer__name">{{ $site->siteName }}</p>

                @if ($site->address)
                    <address class="site-footer__address">{!! nl2br(e($site->address)) !!}</address>
                @endif
            </div>

            {{-- Kolumny linków prowadzi redakcja w panelu (Menu),
                 więc dołożenie skrótu nie wymaga programisty. --}}
            <div class="site-footer__col">
                <x-nav handle="footer-skroty" label="Na skróty" variant="column" />
            </div>

            <div class="site-footer__col">
                <x-nav handle="footer-informacje" label="Informacje" variant="column" />
            </div>

            <div class="site-footer__col">
                <p class="site-footer__title">Rejestracja</p>

                @if ($site->contactPhone)
                    <p class="site-footer__phone">
                        <a href="tel:{{ preg_replace('/\s+/', '', $site->contactPhone) }}">{{ $site->contactPhone }}</a>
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
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>

        <div class="container site-footer__bottom">
            <p>&copy; {{ now()->year }} {{ $site->siteName }}</p>
        </div>
    </footer>
</body>
</html>
