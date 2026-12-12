{{--
    Mapa strony: każda grupa to osobny kafel z nagłówkiem i własnym
    obszarem nawigacji (nav + aria-labelledby), więc czytnik ekranu
    pozwala przeskakiwać między grupami tak samo jak między sekcjami.
    Poziomy nagłówków przychodzą z kontekstu: nagłówek bloku, a grupy
    o jeden niżej — bez przeskoków niezależnie od miejsca bloku.
--}}
<section class="site-map" aria-labelledby="{{ $headingId }}">
    <div class="container site-map__inner">
        <x-ui.heading :level="$level" :id="$headingId" class="site-map__heading">{{ $heading }}</x-ui.heading>

        <div class="site-map__groups">
            @foreach ($groups as $group)
                @php($grupaId = $headingId.'-grupa-'.$loop->iteration)

                <nav class="site-map__group" aria-labelledby="{{ $grupaId }}">
                    <x-ui.heading
                        :level="$groupLevel"
                        :id="$grupaId"
                        class="site-map__group-heading"
                    >{{ $group['title'] }}</x-ui.heading>

                    @include('blocks.partials.site-map-list', ['items' => $group['items']])
                </nav>
            @endforeach
        </div>
    </div>
</section>
