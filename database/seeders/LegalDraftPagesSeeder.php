<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use Database\Seeders\Concerns\BuildsPageContent;
use Illuminate\Database\Seeder;

/**
 * Szkice dokumentów formalnych — celowo NIEOPUBLIKOWANE.
 *
 * Każdy z tych dokumentów wymaga danych, których nie ma w repozytorium:
 * pełnej nazwy administratora danych, inspektora ochrony danych, okresów
 * przechowywania, opisu dostępności architektonicznej. Wypełnione „na
 * oko" byłyby gorsze niż ich brak — deklaracja dostępności i klauzula
 * RODO to dokumenty, na które pacjent i organ kontrolny mogą się powołać.
 *
 * Dlatego strony powstają ze statusem Szkic. Treść, którą dało się
 * ustalić z samego serwisu, jest wpisana i sprawdzona. Miejsca wymagające
 * decyzji przychodni są oznaczone jednolicie:
 *
 *     [DO UZUPEŁNIENIA: co dokładnie trzeba podać]
 *
 * Po uzupełnieniu w panelu wystarczy zmienić status na „Opublikowana"
 * i podmienić odnośniki w menu — do tego czasu nic nie prowadzi na
 * niedokończony dokument.
 *
 * Seeder jest bezpieczny do wielokrotnego uruchomienia: pomija stronę,
 * którą redakcja już zaczęła wypełniać, żeby nie nadpisać jej pracy.
 */
class LegalDraftPagesSeeder extends Seeder
{
    use BuildsPageContent;

    public const SLUG_DOSTEPNOSC = 'deklaracja-dostepnosci';

    public const SLUG_PRYWATNOSC = 'polityka-prywatnosci';

    public const SLUG_RODO = 'rodo';

    public const SLUG_PRAWA = 'prawa-pacjenta';

    public const SLUG_POSTEPOWANIA = 'postepowania-i-projekty';

    /**
     * Znacznik luki. Jedna stała, żeby dało się je wszystkie znaleźć
     * w panelu jednym szukaniem — i żeby test mógł sprawdzić, czy
     * opublikowana strona żadnej nie zawiera.
     */
    public const MARKER = 'DO UZUPEŁNIENIA';

    public function run(): void
    {
        $this->draft(
            self::SLUG_DOSTEPNOSC,
            'Deklaracja dostępności',
            'Deklaracja dostępności serwisu Poradni Rodzinnej w Tomaszowie Lubelskim.',
            $this->accessibilityStatement(),
        );

        $this->draft(
            self::SLUG_PRYWATNOSC,
            'Polityka prywatności',
            'Jakie dane zbiera strona internetowa Poradni Rodzinnej i co się z nimi dzieje.',
            $this->privacyPolicy(),
        );

        $this->draft(
            self::SLUG_RODO,
            'Klauzula informacyjna RODO',
            'Informacja o przetwarzaniu danych osobowych pacjentów Poradni Rodzinnej.',
            $this->gdprNotice(),
        );

        $this->draft(
            self::SLUG_PRAWA,
            'Prawa pacjenta',
            'Prawa pacjenta w Poradni Rodzinnej i tryb składania skarg.',
            $this->patientRights(),
        );

        $this->draft(
            self::SLUG_POSTEPOWANIA,
            'Postępowania i projekty',
            'Postępowania zakupowe i projekty realizowane przez Poradnię Rodzinną.',
            $this->projects(),
        );
    }

    /**
     * Zakłada stronę tylko wtedy, gdy jeszcze jej nie ma.
     *
     * Świadomie NIE updateOrCreate: gdy klient zacznie wypełniać szkic,
     * kolejne uruchomienie seedera nie może mu tego skasować.
     *
     * @param  array<int, array<string, mixed>>  $content
     */
    private function draft(string $slug, string $title, string $description, array $content): void
    {
        if (Page::query()->where('slug', $slug)->exists()) {
            $this->command?->warn("  Pomijam „{$title}” — strona już istnieje.");

            return;
        }

        Page::query()->create([
            'slug' => $slug,
            'title' => $title,
            'status' => PageStatus::Draft,
            'robots_index' => true,
            'meta_title' => $title,
            'meta_description' => $description,
            'content' => $content,
            // published_content zostaje puste: strona jest szkicem.
            'published_content' => null,
        ]);
    }

    /** @return array<int, array<string, mixed>> */
    private function accessibilityStatement(): array
    {
        return [
            $this->block('page-header', [
                'eyebrow' => 'Dostępność',
                'heading' => 'Deklaracja dostępności',
                'lead' => 'Poradnia Rodzinna w Tomaszowie Lubelskim zobowiązuje się '
                    .'zapewnić dostępność swojej strony internetowej zgodnie z ustawą '
                    .'z dnia 4 kwietnia 2019 r. o dostępności cyfrowej stron '
                    .'internetowych i aplikacji mobilnych podmiotów publicznych.',
            ]),

            $this->prose('Podstawowe informacje', [
                'Adres strony internetowej: ['.self::MARKER.': docelowy adres serwisu]',
                'Data publikacji strony: ['.self::MARKER.': data uruchomienia serwisu]',
                'Data ostatniej istotnej aktualizacji: ['.self::MARKER
                    .': data ostatniej dużej zmiany]',
                'Deklarację sporządzono na podstawie samooceny przeprowadzonej przez '
                    .'wykonawcę serwisu w dniu ['.self::MARKER.': data samooceny]',
            ]),

            $this->prose('Status zgodności', [
                'Strona internetowa jest zgodna z wytycznymi WCAG 2.1 na poziomie AA '
                    .'z wyjątkami wymienionymi poniżej.',
                'Serwis obsługuje się w całości z klawiatury, ma odnośnik pozwalający '
                    .'przejść od razu do treści, widoczne obramowanie elementu '
                    .'zaznaczonego klawiszem Tab oraz kontrast tekstu spełniający '
                    .'wymagania poziomu AA. Treść nie wymaga przewijania w poziomie '
                    .'przy szerokości okna 320 pikseli ani przy powiększeniu do 200%. '
                    .'Każda sekcja strony ma nazwę rozpoznawaną przez czytnik ekranu. '
                    .'Strona nie zawiera elementów migających ani automatycznie '
                    .'odtwarzanego dźwięku.',
                'Dodatkowo w pasku na górze strony udostępniamy trzy stopnie '
                    .'powiększenia tekstu, tryb wysokiego kontrastu oraz tekst '
                    .'łatwy do czytania (ETR).',
            ]),

            $this->singleList(
                'Treści niedostępne',
                'Znane ograniczenia, nad którymi pracujemy:',
                'Wyłączenia i ograniczenia',
                [
                    '['.self::MARKER.': wymienić pliki PDF i dokumenty do pobrania, '
                        .'jeśli nie są dostępne cyfrowo — na dzień sporządzenia '
                        .'deklaracji serwis nie udostępnia plików do pobrania]',
                    '['.self::MARKER.': wskazać ewentualne mapy, nagrania wideo '
                        .'lub formularze zewnętrzne]',
                ],
                'Mapy są wyłączone z obowiązku zapewnienia dostępności.',
            ),

            $this->prose('Informacje zwrotne i dane kontaktowe', [
                'W sprawie dostępności strony internetowej można kontaktować się '
                    .'z osobą odpowiedzialną: ['.self::MARKER.': imię, nazwisko, '
                    .'adres e-mail i numer telefonu osoby odpowiedzialnej za '
                    .'dostępność]',
                'Tą samą drogą można składać wnioski o udostępnienie informacji '
                    .'niedostępnej oraz żądania zapewnienia dostępności.',
            ]),

            $this->prose('Procedura wnioskowo-skargowa', [
                'Każdy ma prawo wystąpić z żądaniem zapewnienia dostępności cyfrowej '
                    .'strony internetowej lub jej elementu. Można także zażądać '
                    .'udostępnienia informacji w formie alternatywnej, na przykład '
                    .'odczytania niedostępnego cyfrowo dokumentu albo opisania '
                    .'zawartości filmu bez audiodeskrypcji.',
                'Żądanie powinno zawierać dane osoby je składającej, wskazanie, '
                    .'o którą stronę lub element chodzi, oraz sposób kontaktu. '
                    .'Jeżeli osoba żądająca zgłasza potrzebę otrzymania informacji '
                    .'w formie alternatywnej, powinna także określić dogodny dla '
                    .'siebie sposób przedstawienia tej informacji.',
                'Podmiot realizuje żądanie niezwłocznie, nie później niż w ciągu '
                    .'7 dni od jego otrzymania. Jeżeli dotrzymanie tego terminu nie '
                    .'jest możliwe, podmiot niezwłocznie informuje o tym wnoszącego '
                    .'żądanie i wskazuje nowy termin, nie dłuższy niż 2 miesiące '
                    .'od dnia wystąpienia z żądaniem.',
                'Jeżeli zapewnienie dostępności nie jest możliwe, podmiot proponuje '
                    .'alternatywny sposób dostępu do informacji. W przypadku odmowy '
                    .'można złożyć skargę na zasadach określonych w ustawie, '
                    .'a także powiadomić Rzecznika Praw Obywatelskich '
                    .'(www.rpo.gov.pl).',
            ]),

            $this->prose('Dostępność architektoniczna', [
                '['.self::MARKER.': opis dostępności budynku przy ul. Janusza Petera 3 — '
                    .'wejście i ewentualne stopnie, podjazd lub winda, szerokość drzwi, '
                    .'toaleta dla osób z niepełnosprawnością, miejsce postojowe dla osób '
                    .'z niepełnosprawnością, prawo wejścia z psem asystującym, '
                    .'oznaczenia dla osób niewidzących]',
                '['.self::MARKER.': informacja o dostępności tłumacza języka migowego — '
                    .'czy i w jakim trybie można go zamówić]',
            ]),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function privacyPolicy(): array
    {
        return [
            $this->block('page-header', [
                'eyebrow' => 'Prywatność',
                'heading' => 'Polityka prywatności',
                'lead' => 'Co ta strona internetowa zbiera, po co i jak długo to '
                    .'przechowuje. Dokument dotyczy wyłącznie serwisu — '
                    .'przetwarzanie danych pacjentów opisuje osobna '
                    .'klauzula informacyjna RODO.',
            ]),

            $this->prose('Kto odpowiada za dane', [
                'Administratorem danych przetwarzanych w związku z korzystaniem '
                    .'ze strony jest ['.self::MARKER.': pełna nazwa, adres '
                    .'siedziby, NIP i REGON podmiotu]',
                'Kontakt w sprawach ochrony danych: ['.self::MARKER
                    .': adres e-mail do spraw ochrony danych; jeżeli powołano '
                    .'inspektora ochrony danych — jego imię, nazwisko i kontakt]',
            ]),

            $this->singleList(
                'Formularz kontaktowy',
                'Jeżeli wypełnisz formularz na stronie, zbieramy tylko to, co '
                    .'potrzebne do odpowiedzi:',
                'Zakres danych',
                [
                    'Imię i nazwisko — żeby wiedzieć, do kogo się zwracamy',
                    'Adres e-mail — żeby móc odpowiedzieć',
                    'Numer telefonu — podanie jest nieobowiązkowe',
                    'Treść wiadomości',
                    'Adres IP i czas wysłania — zapisywane automatycznie, '
                        .'żeby ograniczyć nadużycia',
                ],
                'Formularz nie służy do zapisów na wizytę ani do przesyłania '
                    .'informacji o stanie zdrowia. Prosimy nie wpisywać w nim '
                    .'danych o zdrowiu — na wizytę zapisujemy się telefonicznie '
                    .'pod numerem '.self::PHONE.'.',
            ),

            $this->prose('Po co i na jakiej podstawie', [
                'Dane z formularza przetwarzamy wyłącznie po to, żeby odpowiedzieć '
                    .'na przesłaną wiadomość — na podstawie art. 6 ust. 1 lit. f RODO, '
                    .'czyli prawnie uzasadnionego interesu polegającego na prowadzeniu '
                    .'korespondencji z osobami, które się do nas zwracają.',
                'Wiadomości przechowujemy przez ['.self::MARKER.': okres '
                    .'przechowywania wiadomości z formularza, na przykład 12 miesięcy '
                    .'od zakończenia korespondencji], a potem je usuwamy.',
                'Podanie danych jest dobrowolne, ale bez adresu e-mail nie będziemy '
                    .'w stanie odpowiedzieć.',
            ]),

            $this->singleList(
                'Ciasteczka i pamięć przeglądarki',
                'Strona nie prowadzi żadnych działań marketingowych i nie profiluje '
                    .'odwiedzających. Używamy tylko tego, bez czego serwis nie działa:',
                'Co zapisujemy w przeglądarce',
                [
                    'poradnia-rodzinna-session — ciasteczko techniczne podtrzymujące '
                        .'sesję, wygasa po 2 godzinach',
                    'XSRF-TOKEN — ciasteczko zabezpieczające formularz przed '
                        .'nadużyciem z innej strony, wygasa po 2 godzinach',
                    'poradnia:dostepnosc — zapis w pamięci lokalnej przeglądarki '
                        .'z Twoimi ustawieniami rozmiaru tekstu i kontrastu',
                ],
                'Ustawienia dostępności zostają w Twojej przeglądarce i nigdy nie są '
                    .'wysyłane na serwer. Ciasteczka techniczne i zabezpieczające nie '
                    .'wymagają zgody, dlatego nie wyświetlamy okna o ciasteczkach. '
                    .'Strona nie korzysta z narzędzi analitycznych, wtyczek '
                    .'społecznościowych ani czcionek pobieranych z zewnętrznych '
                    .'serwerów — nic nie wychodzi do podmiotów trzecich.',
            ),

            $this->prose('Kto ma dostęp do danych', [
                'Dane z formularza trafiają do skrzynki pocztowej przychodni i do '
                    .'panelu administracyjnego strony. Dostęp mają wyłącznie '
                    .'upoważnieni pracownicy.',
                'Dane powierzamy ponadto podmiotom, które utrzymują stronę: '
                    .'firmie hostingowej oraz wykonawcy serwisu, na podstawie umów '
                    .'powierzenia przetwarzania. Dane nie są przekazywane poza '
                    .'Europejski Obszar Gospodarczy.',
            ]),

            $this->prose('Twoje prawa', [
                'Masz prawo żądać dostępu do swoich danych, ich sprostowania, '
                    .'usunięcia lub ograniczenia przetwarzania, a także wnieść '
                    .'sprzeciw wobec przetwarzania opartego na prawnie uzasadnionym '
                    .'interesie.',
                'Masz również prawo wnieść skargę do Prezesa Urzędu Ochrony Danych '
                    .'Osobowych, ul. Stawki 2, 00-193 Warszawa.',
            ]),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function gdprNotice(): array
    {
        return [
            $this->block('page-header', [
                'eyebrow' => 'Ochrona danych',
                'heading' => 'Klauzula informacyjna RODO',
                'lead' => 'Informacja o przetwarzaniu danych osobowych pacjentów, '
                    .'zgodnie z art. 13 i 14 rozporządzenia RODO.',
            ]),

            $this->prose('Administrator danych', [
                'Administratorem Twoich danych osobowych jest ['.self::MARKER
                    .': pełna nazwa podmiotu leczniczego, adres, NIP, REGON oraz numer '
                    .'wpisu do rejestru podmiotów wykonujących działalność '
                    .'leczniczą]',
                'Inspektor ochrony danych: ['.self::MARKER.': imię, nazwisko '
                    .'i dane kontaktowe inspektora — albo informacja, że inspektora '
                    .'nie powołano, wraz ze wskazaniem osoby do kontaktu w sprawach '
                    .'ochrony danych]',
            ]),

            $this->prose('Po co przetwarzamy dane i na jakiej podstawie', [
                'Twoje dane przetwarzamy przede wszystkim w celu udzielania świadczeń '
                    .'zdrowotnych oraz prowadzenia i przechowywania dokumentacji '
                    .'medycznej. Podstawą jest art. 6 ust. 1 lit. c oraz art. 9 ust. 2 '
                    .'lit. h RODO w związku z przepisami ustawy o prawach pacjenta '
                    .'i Rzeczniku Praw Pacjenta oraz ustawy o działalności leczniczej.',
                'Dane przetwarzamy także w celu rozliczenia świadczeń z Narodowym '
                    .'Funduszem Zdrowia, realizacji obowiązków podatkowych '
                    .'i rachunkowych oraz rozpatrywania skarg i wniosków.',
                'Podanie danych wymaganych przepisami jest obowiązkowe — bez nich '
                    .'nie możemy udzielić świadczenia ani prowadzić dokumentacji '
                    .'medycznej.',
            ]),

            $this->singleList(
                'Jak długo przechowujemy dane',
                'Okresy przechowywania dokumentacji medycznej wynikają z ustawy '
                    .'o prawach pacjenta i Rzeczniku Praw Pacjenta:',
                'Okresy przechowywania',
                [
                    'Dokumentacja medyczna — 20 lat od końca roku kalendarzowego, '
                        .'w którym dokonano ostatniego wpisu',
                    'Dokumentacja w przypadku zgonu pacjenta wskutek uszkodzenia ciała '
                        .'lub zatrucia — 30 lat od końca roku kalendarzowego, w którym '
                        .'nastąpił zgon',
                    'Zdjęcia rentgenowskie przechowywane poza dokumentacją medyczną '
                        .'pacjenta — 10 lat od końca roku kalendarzowego, w którym '
                        .'wykonano zdjęcie',
                    'Skierowania na badania i zlecenia lekarza — 5 lat od końca roku '
                        .'kalendarzowego, w którym udzielono świadczenia będącego '
                        .'przedmiotem skierowania lub zlecenia',
                    'Dokumentacja dotycząca dzieci do ukończenia 2. roku życia — '
                        .'22 lata',
                ],
            ),

            $this->prose('Komu przekazujemy dane', [
                'Odbiorcami danych mogą być: Narodowy Fundusz Zdrowia, inne podmioty '
                    .'udzielające świadczeń zdrowotnych w zakresie niezbędnym do '
                    .'zapewnienia ciągłości leczenia, laboratorium wykonujące badania '
                    .'na nasze zlecenie, osoby upoważnione przez Ciebie, a także '
                    .'organy władzy publicznej w zakresie i na zasadach określonych '
                    .'przepisami prawa.',
                'Dane powierzamy również podmiotom świadczącym dla nas usługi '
                    .'informatyczne i obsługę techniczną, na podstawie umów '
                    .'powierzenia przetwarzania. Dane nie są przekazywane poza '
                    .'Europejski Obszar Gospodarczy.',
            ]),

            $this->singleList(
                'Twoje prawa',
                'W związku z przetwarzaniem danych masz prawo:',
                'Uprawnienia',
                [
                    'dostępu do swoich danych oraz otrzymania ich kopii',
                    'sprostowania danych, które są nieprawidłowe',
                    'ograniczenia przetwarzania',
                    'przenoszenia danych — w zakresie, w jakim przepisy to przewidują',
                    'wniesienia skargi do Prezesa Urzędu Ochrony Danych Osobowych, '
                        .'ul. Stawki 2, 00-193 Warszawa',
                ],
                'Prawo do usunięcia danych oraz prawo do sprzeciwu są ograniczone '
                    .'w odniesieniu do dokumentacji medycznej: przepisy nakazują nam '
                    .'ją przechowywać przez wskazane wyżej okresy, niezależnie od '
                    .'Twojego żądania.',
            ),

            $this->prose('Zautomatyzowane decyzje', [
                'Nie podejmujemy wobec Ciebie decyzji opartych wyłącznie na '
                    .'zautomatyzowanym przetwarzaniu, w tym profilowaniu.',
            ]),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function patientRights(): array
    {
        return [
            $this->block('page-header', [
                'eyebrow' => 'Dla pacjenta',
                'heading' => 'Prawa pacjenta',
                'lead' => 'Prawa pacjenta określa ustawa z dnia 6 listopada 2008 r. '
                    .'o prawach pacjenta i Rzeczniku Praw Pacjenta. Poniżej '
                    .'najważniejsze z nich wraz z informacją, jak z nich korzystać '
                    .'w naszej poradni.',
            ]),

            $this->singleList(
                'Najważniejsze prawa',
                'Jako pacjent masz prawo do:',
                'Prawa wynikające z ustawy',
                [
                    'świadczeń zdrowotnych odpowiadających wymaganiom aktualnej '
                        .'wiedzy medycznej',
                    'informacji o swoim stanie zdrowia, rozpoznaniu, proponowanych '
                        .'metodach leczenia i rokowaniu — w sposób dla Ciebie zrozumiały',
                    'wyrażenia zgody na udzielenie świadczenia albo odmowy zgody, '
                        .'po uzyskaniu pełnej informacji',
                    'zachowania w tajemnicy informacji o Twoim stanie zdrowia',
                    'dostępu do swojej dokumentacji medycznej oraz otrzymania jej kopii',
                    'poszanowania intymności i godności, w tym obecności osoby bliskiej '
                        .'przy udzielaniu świadczenia',
                    'zgłaszania działań niepożądanych produktów leczniczych',
                    'przechowywania rzeczy wartościowych w depozycie — w przypadku '
                        .'świadczeń całodobowych',
                    'zgłoszenia sprzeciwu wobec opinii albo orzeczenia lekarza',
                ],
            ),

            $this->prose('Dokumentacja medyczna', [
                'Dokumentację medyczną udostępniamy pacjentowi, jego przedstawicielowi '
                    .'ustawowemu albo osobie upoważnionej przez pacjenta. Upoważnienia '
                    .'można udzielić w dokumentacji medycznej podczas wizyty.',
                'Pierwsze udostępnienie dokumentacji w żądanym zakresie jest bezpłatne. '
                    .'Za kolejne udostępnienie tego samego zakresu możemy pobrać opłatę '
                    .'w wysokości wynikającej z ustawy.',
                'Wniosek o udostępnienie dokumentacji składa się w rejestracji. '
                    .'['.self::MARKER.': doprecyzować formę wniosku, czas '
                    .'oczekiwania i aktualne stawki opłat]',
            ]),

            $this->prose('Skargi i wnioski', [
                'Jeżeli uważasz, że Twoje prawa zostały naruszone, zgłoś to najpierw '
                    .'u nas: ['.self::MARKER.': wskazać osobę lub komórkę '
                    .'przyjmującą skargi, formę zgłoszenia i termin odpowiedzi]',
                'Niezależnie od tego możesz zwrócić się do Rzecznika Praw Pacjenta. '
                    .'Bezpłatna infolinia: 800 190 590, czynna od poniedziałku do '
                    .'piątku. Adres: Biuro Rzecznika Praw Pacjenta, ul. Młynarska 46, '
                    .'01-171 Warszawa, www.gov.pl/web/rpp.',
                'W sprawach dotyczących świadczeń finansowanych ze środków publicznych '
                    .'możesz również zwrócić się do Narodowego Funduszu Zdrowia, '
                    .'a w sprawach postępowania lekarza — do okręgowego rzecznika '
                    .'odpowiedzialności zawodowej.',
            ]),

            $this->closingCta(
                'Masz pytanie o swoje prawa?',
                'Zadzwoń do rejestracji — wskażemy osobę, która pomoże '
                    .'i wyjaśni dalsze kroki.',
            ),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function projects(): array
    {
        return [
            $this->block('page-header', [
                'eyebrow' => 'Informacje',
                'heading' => 'Postępowania i projekty',
                'lead' => 'Ogłoszenia o postępowaniach zakupowych oraz informacje '
                    .'o projektach realizowanych przez Poradnię Rodzinną.',
            ]),

            $this->prose('Projekty', [
                'Poradnia Rodzinna realizuje projekt „Dostępność Plus dla AOS", '
                    .'współfinansowany ze środków Unii Europejskiej.',
                '['.self::MARKER.': opis projektu — numer umowy, okres realizacji, '
                    .'wartość dofinansowania, cel i zakres działań, wymagane '
                    .'oznaczenia i logotypy zgodnie z umową o dofinansowanie]',
            ]),

            $this->prose('Postępowania zakupowe', [
                '['.self::MARKER.': lista ogłoszeń o postępowaniach — każde '
                    .'z przedmiotem zamówienia, terminem składania ofert '
                    .'i dokumentami do pobrania. Jeżeli przychodnia nie prowadzi '
                    .'takich postępowań, tę sekcję i odnośnik w stopce należy '
                    .'usunąć zamiast zostawiać pustą stronę]',
            ]),
        ];
    }
}
