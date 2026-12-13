<section class="section cards" aria-labelledby="{{ $headingId }}">
    <div class="container">
        <div class="section-head section-head--split cards__head">
            <div>
                <x-ui.heading :level="$level" :id="$headingId" class="cards__heading">{{ $heading }}</x-ui.heading>

                @if ($lead !== '')
                    <p class="section-head__lead cards__lead">{{ $lead }}</p>
                @endif
            </div>

            @if ($badges->isNotEmpty())
                <ul class="cards__badges" role="list">
                    @foreach ($badges as $badge)
                        <li class="cards__badge">{{ $badge }}</li>
                    @endforeach
                </ul>
            @endif
        </div>

        @if ($items->isNotEmpty())
            <ul class="grid-balanced cards__list" role="list">
                @foreach ($items as $item)
                    <li class="card card--surface cards__card">
                        @if ($item['icon'])
                            <x-ui.icon :name="$item['icon']->value" class="cards__icon" />
                        @endif

                        <x-ui.heading :level="$cardLevel" class="cards__name">{{ $item['title'] }}</x-ui.heading>

                        @if ($item['text'] !== '')
                            <p class="cards__text">{{ $item['text'] }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</section>
