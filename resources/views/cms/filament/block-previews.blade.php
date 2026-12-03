@php
    use App\Cms\Blocks\BlockRegistry;

    /*
     * Szkice układu bloków dla pickera w edytorze treści.
     *
     * Każdy szkic ląduje w <template>, więc nic się nie renderuje, dopóki
     * skrypt go nie sklonuje. Kaskada jest ta sama co przy widokach frontu:
     * wersja projektu wygrywa z wersją z biblioteki.
     */
    $previews = [];

    foreach (app(BlockRegistry::class)->all() as $block) {
        $view = $block->previewView();
        $core = (string) config('cms.views_namespace', 'cms').'::'.$view;

        $resolved = match (true) {
            view()->exists($view) => $view,
            view()->exists($core) => $core,
            default => null,
        };

        if ($resolved !== null) {
            $previews[$block->type()] = ['view' => $resolved, 'label' => $block->label()];
        }
    }
@endphp

@if ($previews !== [])
    <style>
        /* Karta ze szkicem. Pozycję ustawia skrypt, resztę trzymamy tutaj. */
        .cms-preview {
            position: fixed;
            z-index: 60;
            width: 15rem;
            padding: 0.625rem;
            border-radius: 0.75rem;
            background: var(--gray-50, #fff);
            border: 1px solid rgb(0 0 0 / 10%);
            box-shadow: 0 10px 30px rgb(0 0 0 / 14%);
            pointer-events: none;
        }

        .dark .cms-preview {
            background: #1f2937;
            border-color: rgb(255 255 255 / 14%);
        }

        .cms-preview__svg {
            display: block;
            width: 100%;
            height: auto;
            color: #64748b;
        }

        .dark .cms-preview__svg {
            color: #94a3b8;
        }

        .cms-preview__accent {
            color: #761126;
        }

        .cms-preview__label {
            margin: 0.5rem 0 0;
            font-size: 0.75rem;
            line-height: 1.4;
            text-align: center;
            opacity: 0.7;
        }

        /* Bez animacji dla osób, które sobie jej nie życzą. */
        @media (prefers-reduced-motion: no-preference) {
            .cms-preview {
                animation: cms-preview-in 0.12s ease-out;
            }

            @keyframes cms-preview-in {
                from { opacity: 0; transform: translateY(4px); }
                to { opacity: 1; transform: none; }
            }
        }
    </style>

    @foreach ($previews as $type => $preview)
        <template data-cms-preview="{{ $type }}">
            @include($preview['view'])
            <p class="cms-preview__label">{{ $preview['label'] }}</p>
        </template>
    @endforeach

    <script>
        /*
         * Po najechaniu na pozycję w liście klocków pokazujemy szkic jego
         * układu. Typ bloku czytamy z atrybutu wire:click, bo to jedyne
         * miejsce, w którym Filament go zapisuje — etykieta nie wystarcza,
         * bo redakcja może ją kiedyś zmienić.
         *
         * Delegacja na document: picker jest dorysowywany przez Livewire
         * dopiero po kliknięciu, więc w momencie ładowania strony jeszcze
         * go nie ma.
         */
        (function () {
            var card = null;

            function typeOf(item) {
                var attr = item.getAttribute('wire:click') || '';
                var m = attr.match(/\\u0022block\\u0022:\\u0022([a-z0-9-]+)\\u0022/i)
                    || attr.match(/"block":"([a-z0-9-]+)"/);

                return m ? m[1] : null;
            }

            function hide() {
                if (card) {
                    card.remove();
                    card = null;
                }
            }

            document.addEventListener('mouseover', function (event) {
                var item = event.target.closest('.fi-fo-builder-block-picker .fi-dropdown-list-item');

                if (!item) {
                    return;
                }

                var type = typeOf(item);
                var tpl = type && document.querySelector('template[data-cms-preview="' + type + '"]');

                if (!tpl) {
                    return;
                }

                hide();

                card = document.createElement('div');
                card.className = 'cms-preview';
                card.appendChild(tpl.content.cloneNode(true));
                document.body.appendChild(card);

                var box = item.getBoundingClientRect();
                // Poziomo trzymamy się krawędzi CAŁEJ listy, nie pojedynczej
                // pozycji: lista ma dwie kolumny i szkic zasłaniałby drugą.
                var panel = (item.closest('.fi-dropdown-panel') || item).getBoundingClientRect();
                var width = card.offsetWidth;
                var height = card.offsetHeight;
                var left = panel.right + 12;

                if (left + width > window.innerWidth - 8) {
                    left = Math.max(8, panel.left - width - 12);
                }

                card.style.left = left + 'px';
                card.style.top = Math.min(
                    Math.max(8, box.top - 8),
                    Math.max(8, window.innerHeight - height - 8)
                ) + 'px';
            });

            document.addEventListener('mouseout', function (event) {
                if (event.target.closest('.fi-fo-builder-block-picker .fi-dropdown-list-item')) {
                    hide();
                }
            });

            // Klik w pozycję zamyka listę — szkic ma zniknąć razem z nią.
            document.addEventListener('click', hide);
            window.addEventListener('scroll', hide, true);
        })();
    </script>
@endif
