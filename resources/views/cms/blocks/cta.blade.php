{{--
    Widok CORE bloku CTA (cms::blocks.cta).

    Zmienne z CtaBlock::data():
      $heading (string), $lead (string), $link (?LinkData),
      $tone (PanelTone), $level (string)
--}}
<section class="section cta cta--{{ $tone->modifier() }}" aria-labelledby="{{ $headingId }}">
    <div class="container cta__inner">
        <div class="cta__content">
            <x-ui.heading :level="$level" :id="$headingId" class="cta__heading">{{ $heading }}</x-ui.heading>

            @if ($lead !== '')
                <p class="cta__lead">{{ $lead }}</p>
            @endif
        </div>

        <x-ui.button :link="$link" class="cta__button" />
    </div>
</section>
