{{--
    Sekcja z samą treścią.

    Zmienne z ProseBlock::data():
      $heading (string), $text (?HtmlString), $width ('narrow'|'wide'), $inCard (bool),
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
        {{-- „Pokaż w karcie”: nagłówek i tekst razem w karcie, żeby
             wyróżniona część (np. dane administratora, jeden projekt)
             była jedną całością także dla oka. --}}
        <div @class(['prose-section__body', 'card card--surface prose-section__body--card' => $inCard ?? false])>
            @if ($heading !== '')
                <x-ui.heading :level="$level" :id="$headingId" class="prose-section__heading">{{ $heading }}</x-ui.heading>
            @endif

            @if ($text)
                <div class="prose-section__text prose">{{ $text }}</div>
            @endif
        </div>
    </div>
</section>
