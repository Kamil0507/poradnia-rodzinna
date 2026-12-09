{{--
    Sekcja z samą treścią.

    Zmienne z ProseBlock::data():
      $heading (string), $text (?HtmlString), $width ('narrow'|'wide'),
      $level (string)

    $text to HtmlString po sanityzacji — dlatego {{ }}, nigdy surowe echo.
--}}
<section class="prose-section prose-section--{{ $width }}">
    <div class="container prose-section__inner">
        @if ($heading !== '')
            <x-ui.heading :level="$level" class="prose-section__heading">{{ $heading }}</x-ui.heading>
        @endif

        @if ($text)
            <div class="prose-section__text prose">{{ $text }}</div>
        @endif
    </div>
</section>
