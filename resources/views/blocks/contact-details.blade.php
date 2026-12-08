<section class="contact" id="kontakt">
    <div class="container">
        {{-- Makieta A2: dane i mapa w jednej białej karcie z cienką ramką,
             a nie dwa osobne pudełka na kolorowym tle. --}}
        <div class="contact__card">
            <div class="contact__details">
                <x-ui.heading :level="$level" class="contact__heading">{{ $heading }}</x-ui.heading>

                <dl class="contact__list">
                    @if ($address !== '')
                        <div class="contact__row">
                            <dt><x-ui.icon name="pin" /><span>Adres</span></dt>
                            <dd>{!! nl2br(e($address)) !!}</dd>
                        </div>
                    @endif

                    @if ($phone !== '')
                        <div class="contact__row">
                            <dt><x-ui.icon name="phone" /><span>Rejestracja</span></dt>
                            <dd><a href="{{ $phoneHref }}">{{ $phone }}</a></dd>
                        </div>
                    @endif

                    @if ($email !== '')
                        <div class="contact__row">
                            <dt><x-ui.icon name="mail" /><span>E-mail</span></dt>
                            <dd><a href="mailto:{{ $email }}">{{ $email }}</a></dd>
                        </div>
                    @endif

                    @if ($hours !== '')
                        <div class="contact__row">
                            <dt><x-ui.icon name="clock" /><span>Godziny przyjęć</span></dt>
                            <dd>{!! nl2br(e($hours)) !!}</dd>
                        </div>
                    @endif

                    @if ($accessibility !== '')
                        <div class="contact__row">
                            <dt><x-ui.icon name="accessibility" /><span>Osoby ze szczególnymi potrzebami</span></dt>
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
                    Żadna mapa nie ładuje się sama. Osadzona ramka — czy to
                    Google, czy OpenStreetMap — odpytuje obcy serwer, zanim
                    odwiedzający cokolwiek kliknie, a więc zanim zdąży się
                    na to zgodzić. Dlatego domyślnie stoi tu zrzut albo
                    zasłona z przyciskiem.
                --}}
                @if ($map)
                    <x-ui.image :image="$map" sizes="(min-width: 64rem) 50vw, 100vw" class="contact__map-image" />
                @elseif ($mapFrame)
                    <div
                        class="contact__map-embed"
                        data-map-embed
                        data-map-src="https://www.openstreetmap.org/export/embed.html?bbox={{ $mapFrame['bbox'] }}&amp;layer=mapnik&amp;marker={{ $mapFrame['lat'] }},{{ $mapFrame['lng'] }}"
                        data-map-title="Mapa dojazdu do przychodni"
                    >
                        <p class="contact__map-note">
                            Mapa pochodzi z OpenStreetMap. Kliknięcie połączy Twoją
                            przeglądarkę z openstreetmap.org.
                        </p>

                        <button type="button" class="btn btn--secondary" data-map-show>
                            Pokaż mapę
                        </button>
                    </div>
                @endif

                <x-ui.button :link="$mapLink" variant="secondary" class="contact__map-link" />
            </div>
        </div>
    </div>
</section>
