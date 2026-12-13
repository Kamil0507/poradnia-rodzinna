<section class="section lab" aria-labelledby="{{ $headingId }}">
    <div class="container">
        <div class="card card--lg lab__card">
            <div class="lab__content">
                @if ($logo)
                    <x-ui.image :image="$logo" sizes="200px" class="lab__logo" />
                @endif

                <x-ui.heading :level="$level" :id="$headingId" class="lab__heading">{{ $heading }}</x-ui.heading>

                @if ($text !== '')
                    <p class="lab__text">{{ $text }}</p>
                @endif

                @if ($links->isNotEmpty())
                    <p class="lab__links">
                        @foreach ($links as $link)
                            <a
                                href="{{ $link->href }}"
                                class="lab__link"
                                @if ($link->target())
                                    target="{{ $link->target() }}"
                                    rel="{{ $link->rel() }}"
                                @endif
                            >{{ $link->label }}<x-ui.new-tab-hint :target="$link->target()" /></a>
                        @endforeach
                    </p>
                @endif
            </div>

            @if ($hours !== '')
                <div class="lab__hours">
                    <x-ui.icon name="clock" class="lab__clock" />

                    @if ($hoursLabel !== '')
                        <p class="lab__hours-label">{{ $hoursLabel }}</p>
                    @endif

                    <p class="lab__hours-value">{{ $hours }}</p>

                    @if ($hoursNote !== '')
                        <p class="lab__hours-note">{{ $hoursNote }}</p>
                    @endif
                </div>
            @endif
        </div>
    </div>
</section>
