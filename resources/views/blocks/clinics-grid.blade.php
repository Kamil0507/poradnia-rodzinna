<section class="section clinics" aria-labelledby="{{ $headingId }}">
    <div class="container">
        <div class="section-head section-head--split clinics__head">
            <div>
                <x-ui.heading :level="$level" :id="$headingId" class="clinics__heading">{{ $heading }}</x-ui.heading>

                @if ($lead !== '')
                    <p class="section-head__lead clinics__lead">{{ $lead }}</p>
                @endif
            </div>

            <x-ui.button :link="$allLink" variant="secondary" class="clinics__all" />
        </div>

        @if ($items->isNotEmpty())
            {{--
                Z uwag do projektu: klikalny jest cały kafel. Link opakowuje
                treść zamiast nakładki na pudełku — dzięki temu fokus
                klawiatury obejmuje to samo, co kliknięcie myszą.
            --}}
            <ul class="grid-balanced clinics__list">
                @foreach ($items as $item)
                    <li>
                        <a
                            href="{{ $item['link']->href }}"
                            class="card card--sm card--interactive clinics__card"
                            @if ($item['link']->target())
                                target="{{ $item['link']->target() }}"
                                rel="{{ $item['link']->rel() }}"
                            @endif
                        >
                            <x-ui.icon :name="$item['icon']->value" class="clinics__icon" />
                            <span class="clinics__name">{{ $item['link']->label }}</span>
                            <x-ui.new-tab-hint :target="$item['link']->target()" />
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</section>
