{{--
    Katalog badań.

    Cała lista jedzie w HTML-u. Filtry i szukanie tylko ją zwężają, więc
    bez JS-a strona nadal pokazuje wszystkie badania — po prostu bez
    przycisków. To samo dotyczy wyszukiwarek: widzą pełną treść.
--}}
<section class="section lab-catalog" id="badania" aria-labelledby="{{ $headingId }}">
    <div class="container">
        {{-- --popular-first: ze skryptem lista startuje od popularnych.
             CSS chowa resztę już przy pierwszym malowaniu, zamiast czekać,
             aż zrobi to skrypt — inaczej lista skracałaby się po wczytaniu
             o kilkadziesiąt pozycji (CLS). --}}
        <div @class(['card', 'card--lg', 'lab-catalog__card', 'lab-catalog__card--popular-first' => $showPopular]) data-lab-catalog>
            <div class="section-head section-head--split lab-catalog__head">
                <div>
                    <x-ui.heading :level="$level" :id="$headingId" class="lab-catalog__heading">{{ $heading }}</x-ui.heading>

                    @if ($lead !== '')
                        <p class="section-head__lead lab-catalog__lead">{{ $lead }}</p>
                    @endif
                </div>

                @if ($priceList)
                    <a
                        class="lab-catalog__pricelist"
                        href="{{ $priceList->href }}"
                        @if ($priceList->target())
                            target="{{ $priceList->target() }}"
                            rel="{{ $priceList->rel() }}"
                        @endif
                    >
                        <x-ui.icon name="document" />
                        <span class="lab-catalog__pricelist-label">{{ $priceList->label }}<x-ui.new-tab-hint :target="$priceList->target()" /></span>
                    </a>
                @endif
            </div>

            <div class="lab-catalog__search">
                <label for="lab-search">{{ $searchLabel }}</label>

                <div class="lab-catalog__field">
                    <x-ui.icon name="search" />

                    <input
                        type="search"
                        id="lab-search"
                        data-lab-search
                        placeholder="{{ $searchPlaceholder }}"
                        autocomplete="off"
                    >
                </div>
            </div>

            {{-- Filtry grup. Bez JS-a nie mają co robić, więc są js-only:
                 widoczne od pierwszego malowania, gdy skrypt jest dostępny. --}}
            <div class="lab-catalog__filters js-only" role="group" aria-label="Grupy badań" data-lab-filters>
                @if ($showPopular)
                    <button type="button" class="lab-catalog__chip" data-lab-filter="popular" aria-pressed="true">
                        Popularne
                    </button>
                @endif

                <button
                    type="button"
                    class="lab-catalog__chip"
                    data-lab-filter="all"
                    aria-pressed="{{ $showPopular ? 'false' : 'true' }}"
                >Wszystkie</button>

                @foreach ($categories as $category)
                    <button
                        type="button"
                        class="lab-catalog__chip"
                        data-lab-filter="{{ $category->value }}"
                        aria-pressed="false"
                    >{{ $category->getLabel() }}</button>
                @endforeach
            </div>

            {{-- Liczba widocznych badań po zwężeniu listy. Pusty na starcie,
                 tekst wstawia skrypt dopiero po zmianie filtra lub frazy —
                 dzięki temu czytnik ekranu nie odzywa się przy wejściu na
                 stronę, a po każdej zmianie mówi, ile zostało. --}}
            <p class="sr-only" role="status" data-lab-count></p>

            @if ($showPopular)
                <p class="lab-catalog__subhead" data-lab-subhead>Najczęściej wybierane badania</p>
            @endif

            @if ($tests->isNotEmpty())
                <ul class="lab-catalog__list" data-lab-list>
                    @foreach ($tests as $test)
                        <li
                            class="lab-catalog__item"
                            data-lab-category="{{ $test->category->value }}"
                            data-lab-popular="{{ $test->popular ? '1' : '0' }}"
                            data-lab-name="{{ Str::lower($test->name) }}"
                        >
                            <div class="lab-catalog__name">
                                <strong>{{ $test->name }}</strong>
                                <span class="lab-catalog__group">{{ $test->category->getLabel() }}</span>
                            </div>

                            <dl class="lab-catalog__meta">
                                @if ($test->material)
                                    <div>
                                        <dt>Materiał</dt>
                                        <dd>{{ $test->material }}</dd>
                                    </div>
                                @endif

                                @if ($test->turnaround)
                                    <div>
                                        <dt>Czas oczekiwania</dt>
                                        <dd>{{ $test->turnaround }}</dd>
                                    </div>
                                @endif

                                @if ($test->price !== null)
                                    <div>
                                        <dt>Cena bez skierowania</dt>
                                        <dd class="lab-catalog__price">{{ $test->priceLabel() }}</dd>
                                    </div>
                                @endif
                            </dl>
                        </li>
                    @endforeach
                </ul>

                {{-- Komunikat o pustym wyniku, widoczny. Czytnikowi ekranu
                     ogłasza go skrypt przez data-lab-count — jeden region
                     ogłoszeń zamiast dwóch, które mówiłyby jednocześnie. --}}
                <p class="lab-catalog__empty" data-lab-empty hidden>
                    Nie znaleźliśmy badania o takiej nazwie. Zadzwoń do rejestracji — sprawdzimy.
                </p>
            @endif

            @if ($note !== '')
                <p class="lab-catalog__note">{{ $note }}</p>
            @endif
        </div>
    </div>
</section>
