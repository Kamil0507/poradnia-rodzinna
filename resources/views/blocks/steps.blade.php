@php($anchor = App\Blocks\StepsBlock::ANCHOR)

<section class="steps" id="{{ $anchor }}" aria-labelledby="{{ $headingId }}">
    <div class="container">
        <x-ui.heading :level="$level" :id="$headingId" class="steps__heading">{{ $heading }}</x-ui.heading>

        @if ($lead !== '')
            <p class="steps__lead">{{ $lead }}</p>
        @endif

        @if ($items->isNotEmpty())
            {{--
                Lista uporządkowana, bo kolejność jest tu treścią, a nie
                dekoracją. Numer rysuje CSS z licznika listy — redakcja
                przestawia kroki przeciąganiem i numeracja idzie za nimi.
                role="list" przywraca semantykę, którą Safari zdejmuje
                z listy bez punktorów — tak samo w pozostałych blokach.
            --}}
            <ol class="steps__list" role="list">
                @foreach ($items as $item)
                    <li class="steps__item">
                        <x-ui.heading :level="$stepLevel" class="steps__name">{{ $item['title'] }}</x-ui.heading>

                        @if ($item['text'] !== '')
                            <p class="steps__text">{{ $item['text'] }}</p>
                        @endif
                    </li>
                @endforeach
            </ol>
        @endif
    </div>
</section>
