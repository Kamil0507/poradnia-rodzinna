@if ($items->isNotEmpty())
    {{--
        Kolumna linków w stopce. Dwa poziomy spłaszczamy do jednego:
        w stopce zagnieżdżenie tylko utrudnia skanowanie wzrokiem,
        a i tak wszystkie pozycje są równorzędnymi skrótami.
    --}}
    <nav class="nav-column" aria-label="{{ $label }}">
        <p class="nav-column__title">{{ $label }}</p>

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
                    >{{ $item->label }}</a>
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
                        >{{ $child->label }}</a>
                    </li>
                @endforeach
            @endforeach
        </ul>
    </nav>
@endif
