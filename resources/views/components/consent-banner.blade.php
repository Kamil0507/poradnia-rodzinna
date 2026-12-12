@props([
    // App\Cms\Consent\ConsentSettings (panel: Ustawienia → Skrypty i zgody).
    'consent' => null,
])

@php
    /** @var \App\Cms\Consent\ConsentSettings|null $consent */
    $categories = $consent?->enabled ? $consent->categories() : [];

    // Dla skryptu: wersja zgody i klucze kategorii. Bez treści.
    $scriptConfig = [
        'version' => $consent?->version,
        'categories' => array_map(fn (array $category): array => [
            'key' => $category['key'],
            'required' => $category['required'],
            'cookies' => $category['cookies'],
        ], $categories),
    ];
@endphp

@if ($categories !== [])
    <script type="application/json" id="consent-config">@json($scriptConfig)</script>

    {{--
        Region, nie modal: nazwany nagłówkiem, na dole ekranu, nie blokuje
        strony. Ukryty atrybutem hidden — pokazuje go dopiero skrypt, bo bez
        skryptu żaden opcjonalny skrypt się i tak nie uruchomi.
    --}}
    <section class="consent" aria-labelledby="consent-title" data-consent-banner hidden>
        <div class="container consent__inner">
            <h2 class="consent__title" id="consent-title">{{ $consent->title }}</h2>

            <p class="consent__text">
                {{ $consent->text }}
                @if ($consent->policyLink)
                    <a
                        href="{{ $consent->policyLink->href }}"
                        @if ($consent->policyLink->target())
                            target="{{ $consent->policyLink->target() }}"
                            rel="{{ $consent->policyLink->rel() }}"
                        @endif
                    >{{ $consent->policyLink->label }}<x-ui.new-tab-hint :target="$consent->policyLink->target()" /></a>
                @endif
            </p>

            {{-- Zgoda i odmowa: ten sam wygląd i rozmiar. Wybór ma być
                 wolny, a nie podpowiedziany kolorem (RODO/UODO). --}}
            <div class="consent__actions">
                <button type="button" class="btn btn--primary" data-consent-accept>{{ $consent->acceptLabel }}</button>
                <button type="button" class="btn btn--primary" data-consent-reject>{{ $consent->rejectLabel }}</button>
                <button
                    type="button"
                    class="btn btn--secondary"
                    data-consent-open-settings
                    aria-expanded="false"
                    aria-controls="consent-settings"
                >{{ $consent->settingsLabel }}</button>
            </div>

            <form class="consent__settings" id="consent-settings" data-consent-settings hidden>
                <fieldset class="consent__fieldset">
                    <legend class="consent__legend">Kategorie plików cookies</legend>

                    @foreach ($categories as $category)
                        <div class="consent__option">
                            <input
                                type="checkbox"
                                id="consent-{{ $category['key'] }}"
                                name="{{ $category['key'] }}"
                                value="1"
                                aria-describedby="consent-{{ $category['key'] }}-opis"
                                @checked($category['required'])
                                @disabled($category['required'])
                            >
                            <label for="consent-{{ $category['key'] }}">{{ $category['label'] }}@if ($category['required']) (zawsze aktywne)@endif</label>
                            <p class="consent__description" id="consent-{{ $category['key'] }}-opis">{{ $category['description'] }}</p>
                        </div>
                    @endforeach
                </fieldset>

                <button type="submit" class="btn btn--primary">Zapisz wybór</button>
            </form>
        </div>
    </section>

    <p class="sr-only" role="status" data-consent-status></p>
@endif
