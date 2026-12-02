{{--
    Powitanie w panelu. Trzy kafelki w prostym języku plus przypomnienie
    o niezapisanych publikacjach — bo „zapisz" i „opublikuj" to w tym
    CMS-ie dwie różne rzeczy i to jest pierwsza rzecz, o którą potyka się
    osoba przyzwyczajona do Worda.

    Układ idzie własnym <style>, a nie klasami Tailwinda: panel Filamenta
    ma prekompilowany arkusz i dowolne klasy użytkowe dopisane tutaj po
    prostu nic nie robią. Zakres ograniczony klasą .cms-start.
--}}
<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">Witaj w panelu</x-slot>

        <x-slot name="description">
            Tu zmieniasz treść strony: teksty, zdjęcia, kolejność sekcji.
            Zapisz, a potem kliknij „Opublikuj zmiany" — od tej chwili
            odwiedzający widzą nową wersję.
        </x-slot>

        <style>
            .cms-start__alert {
                margin-bottom: 1.25rem;
                padding: 0.875rem 1rem;
                border: 1px solid rgb(245 158 11 / 45%);
                border-radius: 0.75rem;
                background: rgb(245 158 11 / 10%);
                font-size: 0.875rem;
                line-height: 1.6;
            }

            .cms-start__grid {
                display: grid;
                gap: 1rem;
                grid-template-columns: repeat(auto-fit, minmax(15rem, 1fr));
            }

            .cms-start__card {
                display: flex;
                flex-direction: column;
                gap: 0.5rem;
                padding: 1rem;
                border: 1px solid rgb(0 0 0 / 10%);
                border-radius: 0.75rem;
            }

            .dark .cms-start__card {
                border-color: rgb(255 255 255 / 12%);
            }

            .cms-start__card h3 {
                margin: 0;
                font-size: 0.9375rem;
                font-weight: 600;
            }

            .cms-start__card p {
                flex: 1;
                margin: 0;
                font-size: 0.875rem;
                line-height: 1.6;
                opacity: 0.75;
            }
        </style>

        <div class="cms-start">
            @if ($this->getUnpublishedCount() > 0)
                <p class="cms-start__alert">
                    @if ($this->getUnpublishedCount() === 1)
                        <strong>Jedna strona ma zapisane zmiany</strong>, których odwiedzający
                        jeszcze nie widzą.
                    @else
                        <strong>Strony z zapisanymi zmianami, których odwiedzający jeszcze
                        nie widzą: {{ $this->getUnpublishedCount() }}.</strong>
                    @endif

                    Otwórz stronę i kliknij zielony przycisk „Opublikuj zmiany" na górze.
                </p>
            @endif

            <div class="cms-start__grid">
                @foreach ($this->getCards() as $card)
                    <div class="cms-start__card">
                        <h3>{{ $card['title'] }}</h3>

                        <p>{{ $card['text'] }}</p>

                        <div>
                            <x-filament::link :href="$card['url']">
                                {{ $card['action'] }}
                            </x-filament::link>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
