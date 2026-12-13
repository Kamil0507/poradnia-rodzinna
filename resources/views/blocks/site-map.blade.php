{{--
    Mapa strony: karty według treści. Strona z podstronami (np. Poradnie
    specjalistyczne) ma własną kartę z tytułem-odnośnikiem, reszta pozycji
    grupy siedzi w karcie z tytułem z panelu.

    Każda karta to osobny obszar nawigacji (nav + aria-labelledby), więc
    czytnik ekranu przeskakuje między nimi jak między sekcjami. Poziomy
    nagłówków z kontekstu: nagłówek bloku, a karty o jeden niżej.
--}}
<section class="section site-map" aria-labelledby="{{ $headingId }}">
    <div class="container">
        <div class="section-head">
            <x-ui.heading :level="$level" :id="$headingId">{{ $heading }}</x-ui.heading>
        </div>

        <div class="site-map__grid">
            @foreach ($cards as $card)
                @php($kartaId = $headingId.'-grupa-'.$loop->iteration)

                <nav
                    @class(['card', 'site-map__card', 'site-map__card--wide' => $card['wide']])
                    aria-labelledby="{{ $kartaId }}"
                >
                    <div class="icon-row site-map__title">
                        <x-ui.icon :name="$card['icon']->value" />

                        <x-ui.heading :level="$groupLevel" :id="$kartaId" class="site-map__card-heading">
                            @if ($card['href'])
                                <a
                                    href="{{ $card['href'] }}"
                                    class="site-map__card-link"
                                    @if ($card['current']) aria-current="page" @endif
                                >{{ $card['title'] }}</a>
                            @else
                                {{ $card['title'] }}
                            @endif
                        </x-ui.heading>
                    </div>

                    @include('blocks.partials.site-map-list', ['items' => $card['items'], 'split' => $card['wide']])
                </nav>
            @endforeach
        </div>
    </div>
</section>
