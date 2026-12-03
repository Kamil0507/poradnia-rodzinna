<section class="page-header">
    <div class="container page-header__inner">
        @if ($eyebrow !== '')
            {{-- Nadtytuł wizualny, nie nagłówek — struktura dokumentu
                 zostaje nietknięta. --}}
            <p class="eyebrow">{{ $eyebrow }}</p>
        @endif

        <x-ui.heading :level="$level" class="page-header__heading">{{ $heading }}</x-ui.heading>

        @if ($lead !== '')
            <p class="page-header__lead">{{ $lead }}</p>
        @endif

        @if ($badges->isNotEmpty())
            {{-- Lista, nie zestaw divów: to kilka równorzędnych warunków,
                 więc czytnik ekranu powinien zapowiedzieć ich liczbę. --}}
            <ul class="page-header__badges">
                @foreach ($badges as $badge)
                    <li class="page-header__badge">
                        @if ($badge['icon'])
                            <x-ui.icon :name="$badge['icon']->value" />
                        @endif

                        {{ $badge['text'] }}
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($cta || $ctaSecondary)
            <p class="page-header__actions">
                <x-ui.button :link="$cta" />
                <x-ui.button :link="$ctaSecondary" variant="secondary" />
            </p>
        @endif
    </div>
</section>
