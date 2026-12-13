@php
    // Kolejne etapy to lista uporządkowana: czytnik ekranu ogłasza
    // „1 z 4”, a numer przy tytule rysuje CSS z licznika listy.
    $listTag = $asSteps ? 'ol' : 'ul';
@endphp

<section class="section list-cards" aria-labelledby="{{ $headingId }}">
    <div class="container">
        <div class="section-head">
            <x-ui.heading :level="$level" :id="$headingId" class="list-cards__heading">{{ $heading }}</x-ui.heading>

            @if ($lead !== '')
                <p class="section-head__lead list-cards__lead">{{ $lead }}</p>
            @endif
        </div>

        @if ($items->isNotEmpty())
            <{{ $listTag }} @class([
                'list-cards__list',
                'list-cards__list--cols-'.$columns,
                'list-cards__list--steps' => $asSteps,
            ]) role="list">
                @foreach ($items as $item)
                    <li class="card list-cards__card">
                        {{-- div, nie p: w środku siedzi nagłówek, a akapit
                             nie może zawierać elementów blokowych. --}}
                        <div class="icon-row list-cards__title">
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
            </{{ $listTag }}>
        @endif
    </div>
</section>
