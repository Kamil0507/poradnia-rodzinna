{{--
    Widok CORE bloku Tekst + zdjęcie (cms::blocks.text-image).

    Zmienne z TextImageBlock::data():
      $heading (string), $text (?HtmlString), $image (?ImageData),
      $position (ImagePosition), $level (string)

    $text to HtmlString po sanityzacji — dlatego {{ }}, nigdy surowe echo.
--}}
<section class="section text-image text-image--{{ $position->modifier() }}" aria-labelledby="{{ $headingId }}">
    <div class="container text-image__inner">
        <div class="text-image__content">
            <x-ui.heading :level="$level" :id="$headingId" class="text-image__heading">{{ $heading }}</x-ui.heading>

            @if ($text)
                <div class="text-image__text prose">{{ $text }}</div>
            @endif
        </div>

        @if ($image)
            <div class="text-image__media">
                <x-ui.image
                    :image="$image"
                    sizes="(min-width: 48rem) 50vw, 100vw"
                    class="text-image__image"
                />
            </div>
        @endif
    </div>
</section>
