{{--
    Widok CORE bloku FAQ (cms::blocks.faq).

    Rozwijanie na <details>/<summary>, bez linijki JavaScriptu: działa
    z klawiatury i czytnikiem ekranu od razu, bez atrybutów ARIA,
    które i tak trzeba by utrzymywać.

    Zmienne z FaqBlock::data():
      $heading (string), $items (Collection), $level (string)
--}}
<section class="faq" aria-labelledby="{{ $headingId }}">
    <div class="container faq__inner">
        <x-ui.heading :level="$level" :id="$headingId" class="faq__heading">{{ $heading }}</x-ui.heading>

        @if ($items->isNotEmpty())
            <div class="faq__list">
                @foreach ($items as $item)
                    <details class="faq__item">
                        {{-- Pytanie jest nagłówkiem wewnątrz <summary>:
                             dzięki temu trafia do nawigacji czytnika ekranu
                             po nagłówkach, a <details> nadal obsługuje
                             Tab, Enter i Spację bez JavaScriptu. --}}
                        <summary class="faq__question">
                            <x-ui.heading :level="$questionLevel" class="faq__question-text">{{ $item['question'] }}</x-ui.heading>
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
