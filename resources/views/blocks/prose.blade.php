{{--
    Sekcja z samą treścią.

    Zmienne z ProseBlock::data():
      $heading (string), $text (?HtmlString), $width ('narrow'|'wide'),
      $level (string), $headingId (string)

    $text to HtmlString po sanityzacji — dlatego {{ }}, nigdy surowe echo.

    aria-labelledby tylko wtedy, gdy nagłówek faktycznie jest. Sekcja
    wskazująca na nieistniejący element byłaby dla czytnika ekranu
    obszarem bez nazwy, a to gorzej niż zwykły pojemnik.
--}}
<section
    class="section prose-section prose-section--{{ $width }}"
    @if ($heading !== '') aria-labelledby="{{ $headingId }}" @endif
>
    <div class="container prose-section__inner">
        @if ($heading !== '')
            <x-ui.heading :level="$level" :id="$headingId" class="prose-section__heading">{{ $heading }}</x-ui.heading>
        @endif

        @if ($text)
            <div class="prose-section__text prose">{{ $text }}</div>
        @endif
    </div>
</section>
