{{--
    Tekst łatwy do czytania (ETR).

    Układ według wytycznych Inclusion Europe „Informacja dla wszystkich":
    duży tekst, każde zdanie w nowej linii, piktogram po lewej stronie,
    krótkie wiersze i link jako wyraźny przycisk. Treść przychodzi z panelu
    bez zmian — zdania dzielimy tylko przy wyświetlaniu.

    Plakietka mówi pełnymi słowami „Tekst łatwy do czytania". Oficjalnego
    logo ETR Inclusion Europe nie używamy: wolno je stawiać tylko przy
    tekstach sprawdzonych przez osoby z niepełnosprawnością intelektualną.
--}}
{{-- id="etr" to cel odnośników do sekcji, a tabindex="-1" pozwala
     przenieść tam fokus: samo przewinięcie nie przenosi czytnika ekranu.
     Nazwa obszaru to plakietka + nagłówek: w spisie obszarów czytnik
     powie „Tekst łatwy do czytania: …", a nie sam nagłówek, który bywa
     ogólny („Najważniejsze w skrócie"). --}}
@php
    // Jedno zdanie w linii. Dzielimy po kropce, wykrzykniku i pytajniku,
    // gdy dalej stoi wielka litera — ale nie po skrótach typu „ul." czy
    // „dr", po których też bywa wielka litera (nazwa ulicy, nazwisko).
    $sentencesOf = static fn (string $text): array => preg_split(
        '/(?<!\bul\.)(?<!\bal\.)(?<!\bpl\.)(?<!\bdr\.)(?<!\bnr\.)(?<!\bnp\.)(?<!\btel\.)(?<!\blek\.)(?<!\bgodz\.)(?<!św\.)(?<=[.!?])\s+(?=\p{Lu})/u',
        trim($text),
        -1,
        PREG_SPLIT_NO_EMPTY,
    ) ?: [$text];
@endphp

<section id="etr" tabindex="-1" class="easy-read" aria-labelledby="etr-label etr-heading">
    <div class="container">
        <div class="easy-read__card">
            <div class="easy-read__head">
                <p class="easy-read__tag" id="etr-label">
                    <x-ui.icon name="speech" class="easy-read__tag-icon" />
                    Tekst łatwy do czytania<span class="sr-only">:</span>
                </p>

                <x-ui.heading :level="$level" id="etr-heading" class="easy-read__heading">{{ $heading }}</x-ui.heading>
            </div>

            @if ($items->isNotEmpty())
                <ul class="easy-read__list" role="list">
                    @foreach ($items as $item)
                        <li class="easy-read__item">
                            @if ($item['icon'])
                                <x-ui.icon :name="$item['icon']->value" class="easy-read__icon" />
                            @else
                                {{-- Pusta kolumna trzyma zdania w jednej linii pionowej. --}}
                                <span class="easy-read__icon" aria-hidden="true"></span>
                            @endif

                            <span class="easy-read__text">
                                @foreach ($sentencesOf($item['text']) as $sentence)
                                    <span class="easy-read__sentence">{{ $sentence }}</span>
                                @endforeach
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($link)
                <p class="easy-read__more">
                    <a
                        href="{{ $link->href }}"
                        class="btn btn--primary easy-read__button"
                        @if ($link->target())
                            target="{{ $link->target() }}"
                            rel="{{ $link->rel() }}"
                        @endif
                    >
                        <x-ui.icon name="document" />
                        <span>{{ $link->label }}<x-ui.new-tab-hint :target="$link->target()" /></span>
                    </a>
                </p>
            @endif
        </div>
    </div>
</section>
