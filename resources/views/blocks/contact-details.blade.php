<section class="contact" id="kontakt" aria-labelledby="{{ $headingId }}">
    <div class="container">
        {{-- Makieta A2: dane i mapa w jednej białej karcie z cienką ramką,
             a nie dwa osobne pudełka na kolorowym tle. --}}
        <div class="contact__card">
            <div class="contact__details">
                <x-ui.heading :level="$level" :id="$headingId" class="contact__heading">{{ $heading }}</x-ui.heading>

                <dl class="contact__list">
                    @if ($address !== '')
                        <div class="contact__row">
                            <dt><x-ui.icon name="pin" /><span>{{ $labels['address'] }}</span></dt>
                            <dd>{!! nl2br(e($address)) !!}</dd>
                        </div>
                    @endif

                    @if ($phone !== '')
                        <div class="contact__row">
                            <dt><x-ui.icon name="phone" /><span>{{ $labels['phone'] }}</span></dt>
                            {{-- Dopisek dla czytnika ekranu: na liście odnośników
                                 sam numer nie mówi, co się stanie po kliknięciu. --}}
                            <dd><a href="{{ $phoneHref }}"><span class="sr-only">Zadzwoń: </span>{{ $phone }}</a></dd>
                        </div>
                    @endif

                    @if ($email !== '')
                        <div class="contact__row">
                            <dt><x-ui.icon name="mail" /><span>{{ $labels['email'] }}</span></dt>
                            <dd><a href="mailto:{{ $email }}"><span class="sr-only">Napisz e-mail: </span>{{ $email }}</a></dd>
                        </div>
                    @endif

                    @if ($hours !== '')
                        <div class="contact__row">
                            <dt><x-ui.icon name="clock" /><span>{{ $labels['hours'] }}</span></dt>
                            <dd>{!! nl2br(e($hours)) !!}</dd>
                        </div>
                    @endif

                    @if ($accessibility !== '')
                        <div class="contact__row">
                            <dt><x-ui.icon name="accessibility" /><span>{{ $labels['accessibility'] }}</span></dt>
                            <dd class="contact__plain">{!! nl2br(e($accessibility)) !!}</dd>
                        </div>
                    @endif
                </dl>

                @if ($cta || $ctaSecondary)
                    <p class="contact__actions">
                        <x-ui.button :link="$cta" />
                        <x-ui.button :link="$ctaSecondary" variant="secondary" />
                    </p>
                @endif
            </div>

            <div class="contact__map">
                {{--
                    Mapa osadzona wprost, zgodnie z ustaleniem. Adres przechodzi
                    przez whitelistę hostów w bloku — do src ramki nie da się
                    wstawić dowolnej strony.

                    Uwaga dla wdrożenia: ta ramka łączy się z Google przy
                    każdym wejściu na stronę, zanim pacjent cokolwiek kliknie.
                    Wymaga to informacji w polityce prywatności.
                --}}
                @if ($map)
                    <x-ui.image :image="$map" sizes="(min-width: 64rem) 50vw, 100vw" class="contact__map-image" />
                @elseif ($mapEmbed)
                    <iframe
                        class="contact__map-frame"
                        src="{{ $mapEmbed }}"
                        title="{{ $mapTitle }}"
                        loading="lazy"
                        referrerpolicy="strict-origin-when-cross-origin"
                        allowfullscreen
                    ></iframe>
                @endif

                <x-ui.button :link="$mapLink" variant="secondary" class="contact__map-link" />
            </div>
        </div>
    </div>
</section>
