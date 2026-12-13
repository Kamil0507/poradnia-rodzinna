{{--
    Lista mapy strony, rekurencyjnie: ul > li > ul. Zagnieżdżenie list
    oddaje hierarchię także czytnikowi ekranu („lista, 9 pozycji, poziom 2”),
    bez dodatkowych nagłówków, które rozbijałyby strukturę dokumentu.

    Bieżąca strona (zwykle sama mapa) zostaje odnośnikiem z
    aria-current="page", tak jak w menu serwisu. Zamiana na zwykły tekst
    zmieniałaby liczbę i kolejność pozycji między stronami, a osoba
    nawigująca po odnośnikach straciłaby punkt odniesienia „tu jestem”.

    $split: długa lista (np. dziewięć poradni) łamie się na dwie kolumny
    na szerokim ekranie. Kolejność czytania zostaje ta sama.
--}}
<ul @class([
    'site-map__list',
    'site-map__list--nested' => $nested ?? false,
    'site-map__list--split' => $split ?? false,
])>
    @foreach ($items as $item)
        <li class="site-map__item">
            <a
                href="{{ $item->href }}"
                class="site-map__link"
                @if ($item->isActive) aria-current="page" @endif
                @if ($item->target())
                    target="{{ $item->target() }}"
                    rel="{{ $item->rel() }}"
                @endif
            >{{ $item->label }}<x-ui.new-tab-hint :target="$item->target()" /></a>

            @if ($item->hasChildren())
                @include('blocks.partials.site-map-list', ['items' => $item->children, 'nested' => true, 'split' => false])
            @endif
        </li>
    @endforeach
</ul>
