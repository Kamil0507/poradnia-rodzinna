@php
    /*
     * Punkty diagramu rozkładamy równo na okręgu: promień 40% kadru,
     * start u góry. Pozycje liczy widok, a nie redakcja — ta wpisuje
     * tylko nazwy i wybiera ikony.
     */
    $ringCount = $ring->count();
@endphp

<section class="page-header" aria-labelledby="{{ $headingId }}">
    <div class="container">
        <div @class(['page-header__panel', 'page-header__panel--with-figure' => $ringCount > 0])>
            <div class="page-header__inner">
                @if ($eyebrow !== '')
                    {{-- Nadtytuł wizualny, nie nagłówek — struktura dokumentu
                         zostaje nietknięta. --}}
                    <p class="eyebrow">{{ $eyebrow }}</p>
                @endif

                <x-ui.heading :level="$level" :id="$headingId" class="page-header__heading">{{ $heading }}</x-ui.heading>

                @if ($lead !== '')
                    <p class="page-header__lead">{{ $lead }}</p>
                @endif

                @if ($badges->isNotEmpty())
                    {{-- Lista, nie zestaw divów: to kilka równorzędnych warunków,
                         więc czytnik ekranu powinien zapowiedzieć ich liczbę. --}}
                    <ul class="page-header__badges" role="list">
                        @foreach ($badges as $badge)
                            <li class="page-header__badge">
                                @if ($badge['icon'])
                                    <x-ui.icon :name="$badge['icon']->value" />
                                @endif

                                <span>{{ $badge['text'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($cta || $ctaSecondary)
                    <p class="page-header__actions">
                        <x-ui.button :link="$cta" />
                        <x-ui.button :link="$ctaSecondary" variant="secondary" />
                    </p>
                @endif
            </div>

            @if ($ringCount > 0)
                {{--
                    Diagram to JEDEN obraz z opisem tekstowym, a nie zestaw
                    elementów do przeczytania po kolei. Czytnik ekranu dostaje
                    zdanie z pola „Opis diagramu", a całe wnętrze jest przed nim
                    ukryte — inaczej usłyszałby listę słów bez informacji, że
                    cokolwiek je łączy.
                --}}
                <figure class="page-header__figure" role="img" aria-label="{{ $ringAlt }}">
                    <div class="page-header__ring-line" aria-hidden="true"></div>

                    <div class="page-header__ring-center" aria-hidden="true">
                        <span class="page-header__ring-title">{{ $ringCenter }}</span>

                        @if ($ringCenterNote !== '')
                            <span class="page-header__ring-note">{{ $ringCenterNote }}</span>
                        @endif
                    </div>

                    <div aria-hidden="true">
                        @foreach ($ring as $index => $item)
                            @php
                                $angle = deg2rad(-90 + ($index * 360 / $ringCount));
                                $left = round(50 + (40 * cos($angle)), 2);
                                $top = round(50 + (40 * sin($angle)), 2);
                            @endphp

                            <div class="page-header__ring-item" style="left: {{ $left }}%; top: {{ $top }}%">
                                <span class="page-header__ring-icon">
                                    @if ($item['icon'])
                                        <x-ui.icon :name="$item['icon']->value" />
                                    @endif
                                </span>

                                <span class="page-header__ring-name">{{ $item['name'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </figure>
            @endif
        </div>
    </div>
</section>
