<section class="list-cards" aria-labelledby="{{ $headingId }}">
    <div class="container">
        <x-ui.heading :level="$level" :id="$headingId" class="list-cards__heading">{{ $heading }}</x-ui.heading>

        @if ($lead !== '')
            <p class="list-cards__lead">{{ $lead }}</p>
        @endif

        @if ($items->isNotEmpty())
            <ul class="list-cards__list" role="list">
                @foreach ($items as $item)
                    <li class="list-cards__card">
                        {{-- div, nie p: w środku siedzi nagłówek, a akapit
                             nie może zawierać elementów blokowych. --}}
                        <div class="list-cards__title">
                            @if ($item['icon'])
                                <x-ui.icon :name="$item['icon']->value" class="list-cards__icon" />
                            @endif

                            <x-ui.heading :level="$cardLevel" class="list-cards__name">{{ $item['title'] }}</x-ui.heading>
                        </div>

                        @if ($item['bullets'] !== [])
                            <ul class="list-cards__bullets">
                                @foreach ($item['bullets'] as $bullet)
                                    <li>{{ $bullet }}</li>
                                @endforeach
                            </ul>
                        @endif

                        @if ($item['note'] !== '')
                            <p class="list-cards__note">{{ $item['note'] }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</section>
