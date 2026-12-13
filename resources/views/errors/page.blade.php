{{--
    Wspólny układ stron błędów 4xx — w szablonie serwisu, z menu, stopką
    i paskiem dostępności. Przy błędzie 4xx baza działa, więc layout może
    pobrać menu i ustawienia jak na każdej stronie. Błędy 5xx mają osobny,
    statyczny widok (errors.static), bo tam bazy może nie być.

    Zmienne: $title (tytuł karty i nagłówek), $lead (zdanie wyjaśnienia).
--}}
@php
    // $site dostaje tylko layout (composer), a numer potrzebny jest w treści.
    $contactPhone = app(App\Cms\Settings\SettingsRepository::class)->current()->contactPhone;
@endphp

<x-layouts.app :title="$title">
    <section class="section prose-section prose-section--narrow error-page" aria-labelledby="blad-naglowek">
        <div class="container prose-section__inner">
            <x-ui.heading level="h1" id="blad-naglowek" class="prose-section__heading">{{ $title }}</x-ui.heading>

            <div class="prose-section__text prose">
                <p>{{ $lead }}</p>

                <p>Możesz przejść do jednego z tych miejsc:</p>

                <ul>
                    <li><a href="{{ url('/') }}">Strona główna</a></li>
                    <li><a href="{{ url('/mapa-strony') }}">Mapa strony — spis wszystkich podstron</a></li>
                    <li><a href="{{ url('/kontakt') }}">Kontakt z przychodnią</a></li>
                </ul>

                @if ($contactPhone)
                    <p>
                        Jeśli nie możesz znaleźć potrzebnej informacji, zadzwoń do rejestracji:
                        <a href="{{ App\Blocks\PhoneNumber::telHref($contactPhone) }}">{{ $contactPhone }}</a>.
                    </p>
                @endif
            </div>
        </div>
    </section>
</x-layouts.app>
