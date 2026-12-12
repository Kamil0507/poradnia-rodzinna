<section class="care" aria-labelledby="{{ $headingId }}">
    <div class="container">
        <div class="care__box">
            <div class="care__content">
                @if ($label !== '')
                    {{-- Nadtytuł wizualny, nie nagłówek — struktura dokumentu
                         zostaje nietknięta. Ten sam komponent co nad hero. --}}
                    <p class="eyebrow">{{ $label }}</p>
                @endif

                <x-ui.heading :level="$level" :id="$headingId" class="care__heading">{{ $heading }}</x-ui.heading>

                @if ($lead !== '')
                    <p class="care__lead">{{ $lead }}</p>
                @endif

                <x-ui.button :link="$cta" class="care__cta" />
            </div>

            @if ($items->isNotEmpty())
                <ul class="care__list" role="list">
                    @foreach ($items as $item)
                        <li class="care__item">
                            <x-ui.icon :name="$item['icon']->value" class="care__icon" />
                            <span>{{ $item['name'] }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</section>
