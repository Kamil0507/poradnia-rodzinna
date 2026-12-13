{{--
    Deklaracja dostępności — struktura i identyfikatory według
    Warunków technicznych publikacji deklaracji dostępności (wersja 2.0).

    Zmienne z AccessibilityStatementBlock::data(). Tytuły sekcji i zdania
    o obowiązkowym brzmieniu są tu wpisane na stałe: redakcja podaje dane,
    a nie przepisuje wzór. $tags to zamknięta lista h1–h6 liczona w bloku.

    Każdy identyfikator a11y-* występuje najwyżej raz (blok ma maxItems 1).
    Treści z RichEditora to HtmlString po sanityzacji — dlatego {{ }}.

    Deklaracja na początku strony (tytuł h1) ma nagłówek w wyglądzie
    page-header: tytuł i wstęp w karcie nad treścią. Na stronie dokumentu
    DocumentPage renderuje ten nagłówek osobno — nad kolumną tekstu i spisem
    treści — i przekazuje tu withHeader = false.

    Nagłówki sekcji mają stałe identyfikatory: prowadzi do nich spis treści
    (lista w AccessibilityStatementBlock::outline()).
--}}
@php($separateHeader = $tags['title'] === 'h1')

@if ($separateHeader && ($withHeader ?? true))
    @include('blocks.partials.accessibility-statement-header')
@endif

<section class="section prose-section prose-section--narrow a11y-statement" @unless ($separateHeader) aria-labelledby="{{ $headingId }}" @endunless>
    <div class="container prose-section__inner prose">
        @unless ($separateHeader)
            <{{ $tags['title'] }} id="{{ $headingId }}" class="heading">Deklaracja dostępności</{{ $tags['title'] }}>

            @include('blocks.partials.accessibility-statement-intro')
        @endunless

        {{-- Daty jako lista definicji w karcie — tylko te, które są: pusta
             lista to dla czytnika ekranu „lista, 0 elementów". --}}
        @if ($publishedOn || $updatedOn)
            <dl class="card card--surface document-facts">
                @if ($publishedOn)
                    <div class="document-facts__row">
                        <dt>Data publikacji strony internetowej</dt>
                        <dd><time id="a11y-data-publikacja" datetime="{{ $publishedOn['iso'] }}">{{ $publishedOn['text'] }}</time></dd>
                    </div>
                @endif
                @if ($updatedOn)
                    <div class="document-facts__row">
                        <dt>Data ostatniej istotnej aktualizacji</dt>
                        <dd><time id="a11y-data-aktualizacja" datetime="{{ $updatedOn['iso'] }}">{{ $updatedOn['text'] }}</time></dd>
                    </div>
                @endif
            </dl>
        @endif

        <{{ $tags['section'] }} id="stan-dostepnosci" class="heading">Stan dostępności cyfrowej</{{ $tags['section'] }}>
        <p id="a11y-status">{{ $statusStatement }}</p>

        @if ($showUnavailable)
            <{{ $tags['section'] }} id="niedostepne-tresci" class="heading">Niedostępne treści</{{ $tags['section'] }}>

            @if ($nonconformities)
                <{{ $tags['subsection'] }} class="heading">Niezgodność z załącznikiem</{{ $tags['subsection'] }}>
                <div class="prose">{{ $nonconformities }}</div>
            @endif

            @if ($exclusions)
                <{{ $tags['subsection'] }} class="heading">Treści nieobjęte przepisami</{{ $tags['subsection'] }}>
                <div class="prose">{{ $exclusions }}</div>
            @endif

            @if ($excessiveCosts !== '' || $costAssessment)
                <{{ $tags['subsection'] }} class="heading">Nadmierne koszty</{{ $tags['subsection'] }}>
                <p id="a11y-ocena">
                    {{ $excessiveCosts }}
                    @if ($costAssessment)
                        <a href="{{ $costAssessment['url'] }}">{{ $costAssessment['label'] }}</a>
                    @endif
                </p>
            @endif
        @endif

        <{{ $tags['section'] }} id="przygotowanie-deklaracji" class="heading">Przygotowanie deklaracji dostępności</{{ $tags['section'] }}>
        @if ($preparedOn || $reviewedOn)
            <dl class="card card--surface document-facts">
                @if ($preparedOn)
                    <div class="document-facts__row">
                        <dt>Data sporządzenia deklaracji</dt>
                        <dd><time id="a11y-data-sporzadzenie" datetime="{{ $preparedOn['iso'] }}">{{ $preparedOn['text'] }}</time></dd>
                    </div>
                @endif
                @if ($reviewedOn)
                    <div class="document-facts__row">
                        <dt>Data ostatniego przeglądu deklaracji</dt>
                        <dd><time id="a11y-data-przeglad" datetime="{{ $reviewedOn['iso'] }}">{{ $reviewedOn['text'] }}</time></dd>
                    </div>
                @endif
            </dl>
        @endif
        <p>{{ $methodStatement }}</p>
        @if ($methodDetails)
            <div class="prose">{{ $methodDetails }}</div>
        @endif
        @if ($report)
            <p><a href="{{ $report['url'] }}">{{ $report['label'] }}</a></p>
        @endif

        @if ($extras)
            <{{ $tags['section'] }} id="udogodnienia" class="heading">Udogodnienia, ograniczenia i inne informacje</{{ $tags['section'] }}>
            <div class="prose">{{ $extras }}</div>
        @endif

        @if ($shortcuts !== '')
            <{{ $tags['section'] }} id="skroty-klawiszowe" class="heading">Skróty klawiszowe</{{ $tags['section'] }}>
            <p>{{ $shortcuts }}</p>
        @endif

        <{{ $tags['section'] }} id="informacje-zwrotne" class="heading">Informacje zwrotne i dane kontaktowe</{{ $tags['section'] }}>
        {{-- Każdy kanał kontaktu tylko wtedy, gdy jest wpisany: odnośnik
             mailto: bez adresu albo pusty znacznik z identyfikatorem wzoru
             byłby dla czytnika ekranu i walidatora gorszy niż jego brak. --}}
        <div class="card card--surface a11y-statement__card">
            <p>
            Wszystkie problemy z dostępnością cyfrową tej strony internetowej możesz zgłosić
            @if ($contactName !== '')
                do <span id="a11y-kontakt">{{ $contactName }}</span>
            @endif
            @if ($contactEmail !== '')
                — mejlowo <a id="a11y-email" href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>{{ $contactPhone === '' ? '.' : '' }}
            @endif
            @if ($contactPhone !== '')
                {{ $contactEmail !== '' ? 'lub' : '—' }} telefonicznie
                @if ($contactPhoneHref)
                    <a id="a11y-telefon" href="{{ $contactPhoneHref }}">{{ $contactPhone }}</a>.
                @else
                    <span id="a11y-telefon">{{ $contactPhone }}</span>.
                @endif
            @endif
            </p>
        </div>
        <p>Każdy ma prawo wystąpić z żądaniem zapewnienia dostępności cyfrowej tej strony internetowej lub jej elementów.</p>
        <p>Zgłaszając takie żądanie podaj:</p>
        <ul>
            <li>swoje imię i nazwisko,</li>
            <li>swoje dane kontaktowe (np. numer telefonu, e-mail),</li>
            <li>dokładny adres strony internetowej, na której jest niedostępny cyfrowo element lub treść,</li>
            <li>opis na czym polega problem i jaki sposób jego rozwiązania byłby dla Ciebie najwygodniejszy.</li>
        </ul>
        <p>Na Twoje zgłoszenie odpowiemy najszybciej jak to możliwe, nie później niż w ciągu 7 dni od jego otrzymania.</p>
        <p>Jeżeli ten termin będzie dla nas zbyt krótki poinformujemy Cię o tym. W tej informacji podamy nowy termin, do którego poprawimy zgłoszone przez Ciebie błędy lub przygotujemy informacje w alternatywny sposób. Ten nowy termin nie będzie dłuższy niż 2 miesiące.</p>
        <p>Jeżeli nie będziemy w stanie zapewnić dostępności cyfrowej strony internetowej lub treści, wskazanej w Twoim żądaniu, zaproponujemy Ci dostęp do nich w alternatywny sposób.</p>

        <section id="a11y-procedura" class="card card--surface prose a11y-statement__card" aria-labelledby="a11y-procedura-naglowek">
            <{{ $tags['section'] }} id="a11y-procedura-naglowek" class="heading">Obsługa wniosków i skarg związanych z dostępnością</{{ $tags['section'] }}>
            <p>Jeżeli w odpowiedzi na Twój wniosek o zapewnienie dostępności cyfrowej, odmówimy zapewnienia żądanej przez Ciebie dostępności cyfrowej, a Ty nie zgadzasz się z tą odmową, masz prawo złożyć skargę.</p>
            <p>Skargę masz prawo złożyć także, jeśli nie zgadzasz się na skorzystanie z alternatywnego sposobu dostępu, który zaproponowaliśmy Ci w odpowiedzi na Twój wniosek o zapewnienie dostępności cyfrowej.</p>
            @if ($complaintRecipient)
                <p>Ewentualną skargę złóż listownie lub mailem:</p>
                <div class="prose">{{ $complaintRecipient }}</div>
            @endif
            <p><a href="https://www.gov.pl/web/gov/zloz-wniosek-o-zapewnienie-dostepnosci-cyfrowej-strony-internetowej-lub-aplikacji-mobilnej">Pomocne mogą być informacje, które można znaleźć na rządowym portalu gov.pl</a>.</p>
            <p>Możesz także poinformować o tej sytuacji <a href="https://bip.brpo.gov.pl/">Rzecznika Praw Obywatelskich</a> i poprosić o interwencję w Twojej sprawie.</p>
        </section>

        <{{ $tags['section'] }} id="pozostale-informacje" class="heading">Pozostałe informacje</{{ $tags['section'] }}>

        @if ($apps->isNotEmpty())
            <section id="a11y-aplikacje" class="prose" aria-labelledby="a11y-aplikacje-naglowek">
                <{{ $tags['subsection'] }} id="a11y-aplikacje-naglowek" class="heading">Aplikacje mobilne</{{ $tags['subsection'] }}>
                <p>{{ $entity }} udostępnia następujące aplikacje mobilne:</p>
                <ul>
                    @foreach ($apps as $app)
                        <li>
                            <a href="{{ $app['url'] }}">{{ $app['name'] }}</a>
                            @if ($app['statementUrl'] !== '')
                                — sprawdź <a href="{{ $app['statementUrl'] }}">deklarację dostępności tej aplikacji</a>.
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section id="a11y-architektura" class="prose" aria-labelledby="a11y-architektura-naglowek">
            <{{ $tags['subsection'] }} id="a11y-architektura-naglowek" class="heading">Dostępność architektoniczna</{{ $tags['subsection'] }}>

            @foreach ($buildings as $building)
                @if ($building['heading'] !== '')
                    <{{ $tags['item'] }} class="heading">{{ $building['heading'] }}</{{ $tags['item'] }}>
                @endif
                @if ($building['description'])
                    <div class="prose">{{ $building['description'] }}</div>
                @endif
            @endforeach

            @if ($architectureLink)
                <p><a id="a11y-architektura-url" href="{{ $architectureLink['url'] }}">{{ $architectureLink['label'] }}</a></p>
            @endif
        </section>

        <section id="a11y-komunikacja" class="prose" aria-labelledby="a11y-komunikacja-naglowek">
            <{{ $tags['subsection'] }} id="a11y-komunikacja-naglowek" class="heading">Dostępność komunikacyjno-informacyjna</{{ $tags['subsection'] }}>
            @if ($communication)
                <div class="prose">{{ $communication }}</div>
            @endif
        </section>
    </div>
</section>
