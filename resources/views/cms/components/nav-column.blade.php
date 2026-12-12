@if ($items->isNotEmpty())
    {{--
        Kolumna linków w stopce. Dwa poziomy spłaszczamy do jednego:
        w stopce zagnieżdżenie tylko utrudnia skanowanie wzrokiem,
        a i tak wszystkie pozycje są równorzędnymi skrótami.

        Nazwa landmarku pochodzi z widocznego tytułu (aria-labelledby),
        więc nie rozjedzie się z tym, co widać na ekranie.
    --}}
    <nav class="nav-column" aria-labelledby="nav-{{ $handle }}-tytul">
        <p class="nav-column__title" id="nav-{{ $handle }}-tytul">{{ $label }}</p>

        <ul class="nav-column__list">
            @foreach ($items as $item)
                <li>
                    <a
                        href="{{ $item->href }}"
                        @class(['nav-column__link', 'is-current' => $item->isActive])
                        @if ($current && $item->isActive) aria-current="page" @endif
                        @if ($item->target())
                            target="{{ $item->target() }}"
                            rel="{{ $item->rel() }}"
                        @endif
                    >{{ $item->label }}<x-ui.new-tab-hint :target="$item->target()" /></a>
                </li>

                @foreach ($item->children as $child)
                    <li>
                        <a
                            href="{{ $child->href }}"
                            @class(['nav-column__link', 'is-current' => $child->isActive])
                            @if ($current && $child->isActive) aria-current="page" @endif
                            @if ($child->target())
                                target="{{ $child->target() }}"
                                rel="{{ $child->rel() }}"
                            @endif
                        >{{ $child->label }}<x-ui.new-tab-hint :target="$child->target()" /></a>
                    </li>
                @endforeach
            @endforeach
        </ul>
    </nav>
@endif
