{{--
    Katalog badań.

    Cała lista jedzie w HTML-u. Filtry i szukanie tylko ją zwężają, więc
    bez JS-a strona nadal pokazuje wszystkie badania — po prostu bez
    przycisków. To samo dotyczy wyszukiwarek: widzą pełną treść.
--}}
<section class="lab-catalog" id="badania" aria-labelledby="{{ $headingId }}">
    <div class="container">
        <div class="lab-catalog__card" data-lab-catalog>
            <div class="lab-catalog__head">
                <div>
                    <x-ui.heading :level="$level" :id="$headingId" class="lab-catalog__heading">{{ $heading }}</x-ui.heading>

                    @if ($lead !== '')
                        <p class="lab-catalog__lead">{{ $lead }}</p>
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
                        {{ $priceList->label }}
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

            {{-- Filtry grup. Bez JS-a nie mają co robić, więc skrypt
                 zdejmuje z nich [hidden] dopiero po podpięciu obsługi. --}}
            <div class="lab-catalog__filters" role="group" aria-label="Grupy badań" data-lab-filters hidden>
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

                                <div>
                                    <dt>Cena bez skierowania</dt>
                                    <dd class="lab-catalog__price">{{ $test->priceLabel() }}</dd>
                                </div>
                            </dl>
                        </li>
                    @endforeach
                </ul>

                {{-- Komunikat o pustym wyniku. role="status", żeby czytnik
                     ekranu powiedział o nim bez przenoszenia fokusu. --}}
                <p class="lab-catalog__empty" role="status" data-lab-empty hidden>
                    Nie znaleźliśmy badania o takiej nazwie. Zadzwoń do rejestracji — sprawdzimy.
                </p>
            @endif

            @if ($note !== '')
                <p class="lab-catalog__note">{{ $note }}</p>
            @endif
        </div>
    </div>
</section>
