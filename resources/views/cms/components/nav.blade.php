@if ($items->isNotEmpty())
    {{--
        Dwa poziomy, bo tyle obsługuje model danych. Dostępność:
        <nav> z etykietą, aria-current na bieżącej stronie, podmenu
        jako zagnieżdżona lista — czytnik ekranu zapowie zależność.
    --}}
    <nav class="nav" aria-label="{{ $label }}">
        <ul class="nav__list">
            @foreach ($items as $item)
                <li @class(['nav__item', 'nav__item--parent' => $item->hasChildren()])>
                    <a
                        href="{{ $item->href }}"
                        @class(['nav__link', 'is-current' => $item->isCurrentTrail()])
                        {{-- "page" tylko dla bieżącej strony; rodzic z hierarchii
                             (np. Poradnie specjalistyczne na stronie poradni)
                             dostaje "true": „tu jesteś w tej sekcji”. --}}
                        @if ($current && $item->isActive) aria-current="page" @elseif ($current && $item->isAncestor) aria-current="true" @endif
                        @if ($item->target())
                            target="{{ $item->target() }}"
                            rel="{{ $item->rel() }}"
                        @endif
                    >{{ $item->label }}<x-ui.new-tab-hint :target="$item->target()" /></a>

                    @if ($item->hasChildren())
                        <ul class="nav__sublist">
                            @foreach ($item->children as $child)
                                <li class="nav__item">
                                    <a
                                        href="{{ $child->href }}"
                                        @class(['nav__link', 'is-current' => $child->isActive])
                                        @if ($current && $child->isActive) aria-current="page" @endif
                                        @if ($child->target())
                                            target="{{ $child->target() }}"
                                            rel="{{ $child->rel() }}"
                                        @endif
                                    >{{ $child->label }}<x-ui.new-tab-hint :target="$child->target()" /></a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ul>
    </nav>
@endif
