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

                    <ul class="site-map__list">
                        @foreach ($group['items'] as $item)
                            <li class="site-map__item">
                                <a
                                    href="{{ $item->href }}"
                                    class="site-map__link"
                                    @if ($item->isActive) aria-current="page" @endif
                                    @if ($item->target())
                                        target="{{ $item->target() }}"
                                        rel="{{ $item->rel() }}"
                                    @endif
                                >{{ $item->label }}</a>

                                @if ($item->hasChildren())
                                    <ul class="site-map__list site-map__list--nested">
                                        @foreach ($item->children as $child)
                                            <li class="site-map__item">
                                                <a
                                                    href="{{ $child->href }}"
                                                    class="site-map__link"
                                                    @if ($child->isActive) aria-current="page" @endif
                                                >{{ $child->label }}</a>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </nav>
            @endforeach
        </div>
    </div>
</section>
