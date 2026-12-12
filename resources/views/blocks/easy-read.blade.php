{{--
    Tekst łatwy do czytania.

    Plakietka „ETR" jest wizualna, ale nie zostaje sama: obok niej
    w .sr-only leży pełna nazwa, bo trzyliterowy skrót nic nie mówi
    osobie, która słucha strony.
--}}
{{-- id="etr" to cel odnosnika z paska dostepnosci, a tabindex="-1"
     pozwala przeniesc tam fokus: samo przewiniecie strony nie przenosi
     czytnika ekranu. --}}
{{-- Nazwa obszaru składa się z pełnej nazwy ETR i nagłówka: w spisie
     obszarów czytnik powie „Tekst łatwy do czytania: …", a nie sam
     nagłówek, który bywa ogólny („Najważniejsze w skrócie"). --}}
<section id="etr" tabindex="-1" class="easy-read" aria-labelledby="etr-label etr-heading">
    <div class="container">
        <div class="easy-read__card">
            <div class="easy-read__head">
                <span class="easy-read__tag" aria-hidden="true">ETR</span>
                <span class="sr-only" id="etr-label">Tekst łatwy do czytania:</span>

                <x-ui.heading :level="$level" id="etr-heading" class="easy-read__heading">{{ $heading }}</x-ui.heading>
            </div>

            @if ($items->isNotEmpty())
                <ul class="easy-read__list" role="list">
                    @foreach ($items as $item)
                        <li class="easy-read__item">
                            @if ($item['icon'])
                                <x-ui.icon :name="$item['icon']->value" class="easy-read__icon" />
                            @endif

                            <span>{{ $item['text'] }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($link)
                <p class="easy-read__more">
                    <a
                        href="{{ $link->href }}"
                        @if ($link->target())
                            target="{{ $link->target() }}"
                            rel="{{ $link->rel() }}"
                        @endif
                    >{{ $link->label }}<x-ui.new-tab-hint :target="$link->target()" /></a>
                </p>
            @endif
        </div>
    </div>
</section>
