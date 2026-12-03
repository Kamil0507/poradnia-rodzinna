{{--
    Przegląd klocków. Każdy kafelek to szkic układu plus nazwa — ta sama,
    którą redakcja zobaczy w liście „Dodaj klocek".

    Układ idzie własnym <style>, nie klasami Tailwinda: panel Filamenta
    ma prekompilowany arkusz i dopisane tu klasy użytkowe nic nie robią.
--}}
<x-filament-panels::page>
    <style>
        .cms-gallery__group + .cms-gallery__group {
            margin-top: 2rem;
        }

        .cms-gallery__title {
            margin: 0 0 0.875rem;
            font-size: 0.8125rem;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            opacity: 0.6;
        }

        .cms-gallery__grid {
            display: grid;
            gap: 1rem;
            grid-template-columns: repeat(auto-fill, minmax(16rem, 1fr));
        }

        .cms-gallery__card {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            padding: 1rem;
            border: 1px solid rgb(0 0 0 / 10%);
            border-radius: 0.75rem;
            background: #fff;
        }

        .dark .cms-gallery__card {
            background: rgb(255 255 255 / 4%);
            border-color: rgb(255 255 255 / 12%);
        }

        .cms-gallery__frame {
            padding: 0.75rem;
            border-radius: 0.5rem;
            background: #f6f7f8;
        }

        .dark .cms-gallery__frame {
            background: rgb(0 0 0 / 25%);
        }

        .cms-gallery__svg,
        .cms-gallery__frame svg {
            display: block;
            width: 100%;
            height: auto;
            color: #64748b;
        }

        .dark .cms-gallery__frame svg {
            color: #94a3b8;
        }

        .cms-gallery__frame .cms-preview__accent {
            color: #761126;
        }

        .cms-gallery__name {
            margin: 0;
            font-size: 0.9375rem;
            font-weight: 600;
        }

        .cms-gallery__note {
            margin: 0;
            font-size: 0.75rem;
            opacity: 0.6;
        }

        .cms-gallery__empty {
            display: grid;
            place-items: center;
            min-height: 6rem;
            font-size: 0.75rem;
            opacity: 0.5;
        }
    </style>

    <div class="cms-gallery">
        @foreach ($this->getGroups() as $group => $blocks)
            <section class="cms-gallery__group">
                <h2 class="cms-gallery__title">{{ $group }}</h2>

                <div class="cms-gallery__grid">
                    @foreach ($blocks as $block)
                        <div class="cms-gallery__card">
                            <div class="cms-gallery__frame">
                                @if ($block['preview'])
                                    @include($block['preview'])
                                @else
                                    <p class="cms-gallery__empty">Bez szkicu układu</p>
                                @endif
                            </div>

                            <p class="cms-gallery__name">{{ $block['label'] }}</p>

                            @if ($block['once'])
                                <p class="cms-gallery__note">Tylko jeden na stronie.</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</x-filament-panels::page>
