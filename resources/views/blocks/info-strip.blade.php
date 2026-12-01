@if ($items->isNotEmpty())
    {{--
        Pasek informacyjny nachodzący na hero. Lista, a nie zestaw divów —
        to są cztery równorzędne informacje, więc czytnik ekranu powinien
        zapowiedzieć ich liczbę.
    --}}
    <section class="info-strip" aria-label="Najważniejsze informacje">
        <div class="container">
            <ul class="info-strip__list">
                @foreach ($items as $item)
                    <li class="info-strip__item">
                        <x-ui.icon :name="$item['icon']->value" class="info-strip__icon" />

                        <p class="info-strip__title">{{ $item['title'] }}</p>

                        @if ($item['highlight'] !== '')
                            <p class="info-strip__highlight">{{ $item['highlight'] }}</p>
                        @endif

                        @if ($item['text'] !== '')
                            <p class="info-strip__text">{{ $item['text'] }}</p>
                        @endif

                        @if ($item['link'])
                            <a
                                href="{{ $item['link']->href }}"
                                class="info-strip__link"
                                @if ($item['link']->target())
                                    target="{{ $item['link']->target() }}"
                                    rel="{{ $item['link']->rel() }}"
                                @endif
                            >{{ $item['link']->label }}</a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif
