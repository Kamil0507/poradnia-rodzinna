{{--
    Widok CORE bloku FAQ (cms::blocks.faq).

    Rozwijanie na <details>/<summary>, bez linijki JavaScriptu: działa
    z klawiatury i czytnikiem ekranu od razu, bez atrybutów ARIA,
    które i tak trzeba by utrzymywać.

    Zmienne z FaqBlock::data():
      $heading (string), $items (Collection), $level (string)
--}}
<section class="section faq" aria-labelledby="{{ $headingId }}">
    <div class="container">
        <div class="section-head">
            <x-ui.heading :level="$level" :id="$headingId" class="faq__heading">{{ $heading }}</x-ui.heading>
        </div>

        @if ($items->isNotEmpty())
            <div class="faq__list">
                @foreach ($items as $item)
                    <details class="faq__item">
                        {{-- W <summary> celowo zwykły tekst, a nie nagłówek.
                             <summary> jest dla czytnika ekranu przyciskiem,
                             a zawartość przycisku traci własną rolę: część
                             czytników (np. Firefox z NVDA) gubiła wtedy
                             nagłówek albo zapowiadała go zamiast przycisku
                             „zwinięty/rozwinięty". Pewna rola i stan przycisku
                             są ważniejsze niż skok do pytania klawiszem H.
                             Do bloku nadal prowadzi nagłówek sekcji, a pytania
                             są osiągalne nawigacją po przyciskach. --}}
                        <summary class="faq__question">
                            <span class="faq__question-text">{{ $item['question'] }}</span>
                        </summary>

                        @if ($item['answer'])
                            <div class="faq__answer prose">{{ $item['answer'] }}</div>
                        @endif
                    </details>
                @endforeach
            </div>
        @endif
    </div>
</section>
