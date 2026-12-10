<section class="locations" aria-labelledby="{{ $headingId }}">
    <div class="container">
        <x-ui.heading :level="$level" :id="$headingId" class="locations__heading">{{ $heading }}</x-ui.heading>

        @if ($lead !== '')
            <p class="locations__lead">{{ $lead }}</p>
        @endif

        @if ($items->isNotEmpty())
            <ul class="locations__list">
                @foreach ($items as $item)
                    <li class="locations__card">
                        <x-ui.icon name="pin" class="locations__pin" />

                        <h3 class="locations__name">
                            {{ $item['name'] }}

                            @if ($item['primary'])
                                <span class="locations__badge">{{ $badgeLabel }}</span>
                            @endif
                        </h3>

                        @if ($item['address'] !== '')
                            <address class="locations__address">{!! nl2br(e($item['address'])) !!}</address>
                        @endif

                        @if ($item['phone'] !== '')
                            {{-- Numer w czytelnej postaci dla człowieka,
                                 bez spacji w adresie tel: dla telefonu. --}}
                            <a href="{{ $item['phoneHref'] }}" class="locations__phone">
                                <x-ui.icon name="phone" />
                                {{ $item['phone'] }}
                            </a>
                        @endif

                        @if ($item['map'])
                            <a
                                href="{{ $item['map']->href }}"
                                class="locations__map"
                                @if ($item['map']->target())
                                    target="{{ $item['map']->target() }}"
                                    rel="{{ $item['map']->rel() }}"
                                @endif
                            >{{ $item['map']->label }}</a>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</section>
