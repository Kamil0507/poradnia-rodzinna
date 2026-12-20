<section class="section locations" aria-labelledby="{{ $headingId }}">
    <div class="container">
        <div class="section-head">
            <x-ui.heading :level="$level" :id="$headingId" class="locations__heading">{{ $heading }}</x-ui.heading>

            @if ($lead !== '')
                <p class="section-head__lead locations__lead">{{ $lead }}</p>
            @endif
        </div>

        @if ($items->isNotEmpty())
            <ul class="grid-balanced locations__list">
                @foreach ($items as $item)
                    @php($placowkaId = $headingId.'-placowka-'.$loop->iteration)

                    <li class="card card--sm locations__card">
                        <x-ui.icon name="pin" class="locations__pin" />

                        <x-ui.heading :level="$cardLevel" class="locations__name">
                            <span id="{{ $placowkaId }}">{{ $item['name'] }}</span>

                            @if ($item['primary'])
                                <span class="locations__badge">{{ $badgeLabel }}</span>
                            @elseif ($branchBadgeLabel !== '')
                                <span class="locations__badge">{{ $branchBadgeLabel }}</span>
                            @endif
                        </x-ui.heading>

                        @if ($item['address'] !== '')
                            <address class="locations__address">{!! nl2br(e($item['address'])) !!}</address>
                        @endif

                        @if ($item['phone'] !== '')
                            {{-- Numer w czytelnej postaci dla człowieka,
                                 w adresie tel: same cyfry z +48. --}}
                            <a href="{{ $item['phoneHref'] }}" class="locations__phone">
                                <x-ui.icon name="phone" />
                                <span class="sr-only">Zadzwoń: </span>{{ $item['phone'] }}
                            </a>
                        @endif

                        @if ($item['phoneAlt'] !== '' && $item['phoneAltHref'])
                            <a href="{{ $item['phoneAltHref'] }}" class="locations__phone">
                                <x-ui.icon name="phone" />
                                <span class="sr-only">Zadzwoń: </span>{{ $item['phoneAlt'] }}
                            </a>
                        @endif

                        @if ($item['map'])
                            {{-- Napis bez miejscowości („Zobacz na mapie") byłby
                                 na liście odnośników czytnika ekranu taki sam
                                 w każdej karcie. Wtedy aria-labelledby dokleja
                                 widoczną nazwę miejscowości. Napis, który już ją
                                 zawiera („Podhorce – mapa dojazdu"), zostaje
                                 nietknięty, żeby nazwa nie brzmiała podwójnie. --}}
                            <a
                                href="{{ $item['map']->href }}"
                                class="locations__map"
                                @if ($item['mapNeedsName'])
                                    id="{{ $placowkaId }}-mapa"
                                    aria-labelledby="{{ $placowkaId }}-mapa {{ $placowkaId }}"
                                @endif
                                @if ($item['map']->target())
                                    target="{{ $item['map']->target() }}"
                                    rel="{{ $item['map']->rel() }}"
                                @endif
                            >{{ $item['map']->label }}<x-ui.new-tab-hint :target="$item['map']->target()" /></a>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</section>
