# CreoCMS — Proof of Concept

Fundament nowego standardu technicznego stron WWW Creospace: Laravel + Filament
zamiast WordPress + ACF, z zachowaniem dotychczasowej filozofii pracy
(programista przygotowuje bloki, klient tylko składa z nich stronę).

**To jest POC, nie CMS 1.0.** Celem jest sprawdzenie fundamentu, nie dostarczenie
produktu. Lista świadomych braków jest na końcu.

## Stack

| | wersja |
|---|---|
| Laravel | 13.x |
| Filament | 5.x |
| Media | spatie/laravel-medialibrary 11 + plugin Filamenta |
| PHP | 8.4 |
| Frontend | Vite + SCSS (bez Tailwinda) |
| Baza | SQLite (POC) |

## Uruchomienie

```powershell
php artisan migrate --seed
```

```powershell
npm run build
```

```powershell
php artisan serve
```

- Frontend: `http://localhost:8000/o-nas`
- Panel: `http://localhost:8000/admin` — `admin@creospace.test` / `password`
  (konto wyłącznie developerskie, z seedera)

```powershell
php artisan test
```

```powershell
php artisan cms:blocks
```

```powershell
php artisan cms:migrate-media --dry-run
```

## Jak to działa

```
PANEL                                   FRONTEND
PageResource                            GET /o-nas
  └ PageForm                              └ PageController
      └ Builder::make('content')              └ BlockRenderer->prepare()
          └ BlockRegistry                          └ BlockRegistry
              └ HeroBlock->toFilamentBlock()           └ HeroBlock->data()
                                                       └ widok Blade
                      ▼                                        ▼
            pages.content ──[Opublikuj]──► pages.published_content ──► HTML
             (szkic)                            (wersja publiczna)
```

Jedno źródło prawdy: `config/cms.php`. Panel bierze stamtąd schematy formularzy,
frontend bierze stamtąd widoki. Nie ma dwóch list bloków.

## Struktura

```
app/Cms/                  # rdzeń — przyszła paczka creospace/cms
├── Blocks/               # mechanizm: Block, Registry, Renderer, Data, Context
├── Fields/               # pola współdzielone: ImageField, LinkField, LimitedRichEditor
├── Forms/                # Submission — zgłoszenia z formularza kontaktowego
├── Library/              # biblioteka bloków CORE (przyszłe creospace/blocks)
├── Media/                # MediaItem, konwersje, resolver, picker, wymiary
├── Menus/                # Menu, MenuService, MenuNode, komponent <x-nav>
├── Pages/                # model Page + status
├── Redirects/            # Redirect, RedirectResolver, skracanie łańcuchów
├── Seo/                  # SeoBuilder, SeoData, komponent <x-seo>
├── Settings/             # Setting, SiteSettings, SettingsRepository
├── Support/              # ImageData, LinkData, LinkResolver
└── Console/              # php artisan cms:blocks

app/Blocks/               # (pusty) bloki TEGO projektu
app/Filament/Resources/   # panel

resources/views/cms/      # widoki CORE        (namespace cms::)
resources/views/blocks/   # OVERRIDE projektu  (wygrywa z cms::)
resources/views/components/ui/   # atomy: heading, image, button
resources/scss/blocks/    # jeden partial na blok
```

Trzy reguły, które utrzymują `app/Cms` gotowym do wydzielenia jako paczka:

1. `app/Cms` nie zależy od niczego z `App\` poza `App\Cms`,
2. widoki core zawsze przez namespace `cms::`,
3. wszystko konfigurowalne przez `config('cms.*')`, zero hardkodu.

## Dodanie bloku

1. Klasa w `app/Blocks/` (projekt) albo `app/Cms/Library/` (core),
   dziedzicząca po `App\Cms\Blocks\Block`.
2. Widok `resources/views/blocks/<type>.blade.php` + partial SCSS.
3. Jedna linia w `config/cms.php`.

Bez zmian w `PageResource`, `PageForm` i `BlockRenderer`. Sprawdź `php artisan cms:blocks`.

## Zmiana wyglądu bloku w konkretnej realizacji

Utwórz `resources/views/blocks/hero.blade.php`. Renderer sam go wybierze zamiast
`cms::blocks.hero` — bez konfiguracji, bez publikowania plików z vendora.
Gdy potrzebny jest też inny zestaw pól: podklasa bloku + podmiana jednej linii
w `config/cms.php`.

## Biblioteka mediów

Osobny model `App\Cms\Media\MediaItem` (menu **Media** w panelu), a nie pliki
doczepione do strony. W JSON bloku jest wyłącznie identyfikator:

```json
"image": { "media_id": 12, "alt_override": null, "decorative": false }
```

Co to daje:

- **ALT w jednym miejscu** — przy zasobie, nie przepisywany przy każdym użyciu.
  Blok może go nadpisać (`alt_override`), gdy w danym kontekście pasuje inny opis.
- **Jeden plik, wiele stron** — bez duplikatów i bez pytania „gdzie to jest użyte”.
- **Zero ścieżek w treści** — podmiana pliku działa wszędzie naraz, a administrator
  nie ma jak wskazać cudzego pliku na dysku.
- **WebP automatycznie** — konwersje 400/800/1600 px generowane przy wgraniu,
  renderowane jako `<picture>` z `srcset`; oryginał zostaje jako fallback.
- **Brak CLS** — wymiary obrazu zapisujemy przy uploadzie i wystawiamy
  jako `width`/`height`.

Wybór pliku w bloku to `ModalTableSelect` — okno z tabelą biblioteki,
miniaturami i wyszukiwarką.

Stare bloki ze ścieżką pliku (`"file": "pages/zdjecie.jpg"`) renderują się nadal,
a `php artisan cms:migrate-media` przepisuje je na `media_id`, importując pliki
do biblioteki. Ten sam plik użyty w kilku miejscach trafia tam raz.

Konwersje są `nonQueued()` — produkcyjnie trzeba uruchomić workera i wtedy
dołożyć AVIF (kodowanie AVIF w GD potrafi trwać sekundy na plik).

## Szkic i publikacja

Strona ma dwie wersje treści:

| kolumna | kto to widzi |
|---|---|
| `content` | wersja robocza — to edytuje panel |
| `published_content` | wersja publiczna — zmienia ją wyłącznie „Opublikuj zmiany" |

**Zapis w panelu nie rusza żywej strony.** Klient może pracować nad treścią
tydzień, zapisywać w połowie i nic nie wycieknie na produkcję. Po zapisie
dostaje komunikat, że odwiedzający nadal widzą poprzednią wersję, a na liście
stron pojawia się znacznik „Szkic zmian".

**Podgląd szkicu** to podpisany, wygasający link (domyślnie 24 h,
`cms.preview_ttl_hours`). Działa też dla stron o statusie „Szkic", więc da się
pokazać wersję roboczą komuś bez konta w panelu. Podgląd ma żółty pasek
ostrzegawczy i `robots: noindex, nofollow`; bez poprawnego podpisu zwraca 403.

Co świadomie pominięte: pełna historia rewizji i przywracanie starszych wersji.
Dwie kolumny dają większość wartości za ułamek złożoności — jeżeli kiedyś
zajdzie potrzeba, dochodzi tabela `page_revisions`, a `BlockRenderer`
i tak przyjmuje zwykłą tablicę, więc nie wymaga zmian.

Planowanie publikacji w czasie działa niezależnie: `published_at` w przyszłości
oznacza, że strona pojawi się sama.

## Menu

Menu identyfikujemy przez handle, a szablon pobiera je jednym komponentem:

```blade
<x-nav handle="main" label="Menu główne" />
```

Pod spodem `MenuService::get('main')` zwraca drzewo `MenuNode` z gotowym
adresem, etykietą i informacją, czy pozycja odpowiada bieżącej stronie.
Nawigacja dostaje `aria-current="page"` na właściwej pozycji, a rodzic
bieżącej podstrony — klasę `is-current`.

Pozycje trzymamy w kolumnie JSON, nie w tabeli `menu_items`. Menu to dokument,
nie encja: nigdy nie pytamy bazy „daj wszystkie pozycje o etykiecie X", a drzewo
w JSON to jedno zapytanie zamiast rekurencji po `parent_id`. Edytorem jest
Repeater w Repeaterze, więc przeciąganie i zagnieżdżanie dostajemy z Filamenta
za darmo. **Kosztem są dwa poziomy zagnieżdżenia** — na stronach firmowych
to wystarcza, a gdyby kiedyś było trzeba więcej, pozycje przechodzą do osobnej
tabeli i `MenuService` zostaje bez zmian.

Pozycje korzystają z tego samego `LinkField` co bloki, więc link wewnętrzny to
`page_id`. Pozycja bez etykiety, ze wskazaniem na usuniętą stronę albo
z niedozwolonym schematem URL jest po cichu pomijana — menu krótsze o jedną
pozycję jest lepsze niż menu z martwym linkiem.

## SEO

Bez Yoasta i bez wtyczek: kilka kolumn na `pages` i komponent `<x-seo />`
w layoucie. Wszystkie pola są opcjonalne i mają sensowne wartości domyślne,
więc **nie da się tu zrobić strony bez metadanych**:

| pole | puste oznacza |
|---|---|
| `meta_title` | tytuł strony |
| `canonical_url` | własny adres strony |
| `og_title` / `og_description` | wartości z `meta_*` |
| `robots_index` / `robots_follow` | indeksowanie włączone |

`og_image_id` wskazuje na bibliotekę mediów. W `og:image` idzie **oryginał**,
nie konwersja — bo podawane obok `og:image:width/height` opisują oryginał,
a niezgodność tych wartości potrafi zepsuć podgląd linku.

Podgląd szkicu zawsze wymusza `noindex, nofollow`, niezależnie od ustawień strony.

**`/sitemap.xml`** generuje się z bazy i zawiera wyłącznie strony opublikowane
i oznaczone jako indeksowane — mapa witryny nie może zapraszać robota tam, gdzie
meta robots mówi `noindex`.

**`/robots.txt`** serwuje aplikacja (statyczny plik z `public/` został usunięty,
bo miałby pierwszeństwo). Poza produkcją blokuje wszystko — staging
zaindeksowany przez Google to klasyczny sposób na zduplikowaną treść.

### Dane strukturalne (JSON-LD)

Jeden znacznik `<script type="application/ld+json">` z grafem `@graph`,
a nie kilka niezależnych fragmentów. Węzły są połączone przez `@id`, więc
wyszukiwarka wie, że `WebPage` należy do tego samego serwisu co `Organization`:

- **Organization** — z ustawień globalnych: nazwa, logo, e-mail, telefon,
  adres, profile społecznościowe jako `sameAs`
- **WebSite** — z `publisher` wskazującym na Organization
- **WebPage** — tytuł, opis, daty, `isPartOf` serwisu

Węzły treści dostarczają **same bloki**, przez `Block::schemaOrg()`. Tylko blok
wie, czym jest: `FaqBlock` zwraca `FAQPage`, Hero nie zwraca nic. Dzięki temu
nie ma jednego budowniczego, który musiałby rozpoznawać typy bloków.
Pusty FAQPage (pytania bez odpowiedzi) nie jest wystawiany — to sygnał błędu
dla Google, nie neutralna informacja.

Pola niewypełnione nie zostawiają pustych kluczy. **Logo firmy to osobne
ustawienie niż obraz udostępniania** — `Organization.logo` trafia do panelu
wiedzy Google, obraz OG do podglądu linku, i prawie nigdy nie jest to ten
sam plik.

JSON-LD to jedyne miejsce w szablonach, gdzie treść z panelu trafia do wnętrza
`<script>`. Kodujemy ją z `JSON_HEX_TAG`, więc znak `<` zamienia się w `<`
i nie da się stamtąd wyjść — jest na to test.

## Przekierowania 301/302

Reguły sprawdzamy **dopiero przy 404** (middleware `HandleRedirects` na końcu
grupy `web`). Dzięki temu istniejąca strona zawsze wygrywa z regułą, normalny
ruch nie płaci za dodatkowe zapytanie, a łapiemy zarówno trasy niedopasowane,
jak i 404 z kontrolera.

Tu — w przeciwieństwie do bloków i menu — dane są **relacyjne**, bo
przekierowanie to wiersz, który odpytujemy przy każdym 404, liczymy mu
trafienia i sortujemy w panelu.

Co robi resolver poza znalezieniem wiersza:

- **skraca łańcuchy** — jeśli `/a` prowadzi do `/b`, a `/b` do `/c`, przeglądarka
  dostaje od razu `/c`; łańcuchy powstają same po kilku zmianach slugów
  i kosztują czas ładowania oraz sygnały SEO,
- **wykrywa pętle** — cykl kończy się uczciwym 404 zamiast
  `ERR_TOO_MANY_REDIRECTS`,
- **normalizuje adresy** przy zapisie (bez domeny, bez query, małe litery),
  więc unikalność `from_path` faktycznie coś znaczy.

Najważniejsze jest to, czego nikt nie musi pamiętać: **zmiana sluga
opublikowanej strony sama tworzy przekierowanie 301** ze starego adresu.
Powrót na poprzedni adres kasuje regułę, która zrobiłaby się pętlą.

Licznik użyć i data ostatniego trafienia pokazują w panelu, które reguły
naprawdę pracują, a które można skasować.

## Formularz kontaktowy

Konkretny blok (`ContactFormBlock`), nie generator formularzy. Pola są ustalone
w kodzie — imię, e-mail, telefon, wiadomość — dzięki czemu walidacja, anty-spam
i powiadomienie są proste i przewidywalne. Jeden formularz na stronę, więc błędy
walidacji wracają jednoznacznie do właściwego bloku.

Przepływ: **zapis do bazy jest pierwszy i bezwarunkowy**, powiadomienie idzie
potem. Gdy poczta odmówi współpracy, odwiedzający i tak dostaje podziękowanie,
a zgłoszenie czeka w panelu — lead nie ginie przez problem z SMTP.

Anty-spam bez captchy, bo captcha jest barierą dla czytników ekranu:

- **pułapka** — pole ukryte przed człowiekiem (poza kolejnością fokusa,
  `aria-hidden`), które wypełniają tylko boty,
- **pomiar czasu** — zaszyfrowany znacznik otwarcia formularza; wysyłka
  poniżej 3 sekund albo po 2 godzinach jest odrzucana,
- **rate limit** — 5 zgłoszeń na godzinę z jednego IP (`throttle:cms-contact`).

Zgłoszenia trafiają do skrzynki **Zgłoszenia** w panelu (tylko do odczytu,
z licznikiem nieprzeczytanych przy pozycji w menu). Otwarcie zgłoszenia
oznacza je jako przeczytane.

> **Wdrożenie:** powiadomienie jest kolejkowane (`ShouldQueue`), żeby wysyłka
> maila nie opóźniała odpowiedzi dla odwiedzającego. Przy `QUEUE_CONNECTION`
> innym niż `sync` **musi działać worker** (`php artisan queue:work`), inaczej
> maile zostają w tabeli `jobs` i nikt ich nie dostanie. Zgłoszenia i tak są
> w bazie, ale o nowych nikt się nie dowie.

Adres IP zapisujemy do obrony przed nadużyciami — to dane osobowe, więc przy
wdrożeniu u klienta trzeba ustalić okres przechowywania zgłoszeń.

## Cache

Cache'ujemy dwie rzeczy, które tanio się cache'ują i same unieważniają:
**stronę pobraną po slugu** (`PageRepository`) i **drzewo menu**
(`MenuService`). Renderowanego HTML-u świadomie nie — przy Blade i gotowym
JSON-ie nie ma tam czego optymalizować, a doszłaby cała klasa błędów
„klient zapisał, a na stronie stare”.

Unieważnianie opiera się na **stemplu wersji**, nie na tagach: tagi nie działają
na sterownikach `file` i `database`, a akurat ich używa większość małych wdrożeń.
Każdy zapis strony lub menu podbija numer wersji, przez co wszystkie klucze
przestają pasować naraz. Gruby młotek, ale strona firmowa jest zapisywana
kilka razy w tygodniu, a odczytywana tysiące razy. Stare wpisy zostają jako
sieroty, dlatego klucze mają TTL (domyślnie doba) — wygasają same.

```powershell
php artisan cms:cache:clear
```

Potrzebne po zmianach, których model nie zauważy: edycji wprost w bazie,
imporcie albo wdrożeniu nowych szablonów. `CMS_CACHE=false` w `.env` wyłącza
cache całkowicie.

Dwie rzeczy celowo poza cache'em:

- **404** — nieznaleziony adres nie trafia do magazynu, inaczej skan katalogów
  przez bota zapchałby go tysiącami pustych wpisów,
- **stan „bieżąca strona" w menu** — zależy od adresu żądania; gdyby wpadł do
  cache'u, pierwszy odwiedzający ustaliłby podświetlenie dla wszystkich kolejnych.

> **Pułapka, na którą sami wpadliśmy:** serwis zarejestrowany jako `scoped`
> nie może trzymać w polach stanu zależnego od żądania — ani obiektu `Request`,
> ani zapamiętanych danych z bazy. Instancja przeżywa żądanie w testach
> i pod Octane, a wtedy taka pamięć podręczna przebija unieważnienie cache'u.
> `MenuService` pobiera dziś żądanie dopiero w momencie użycia, a `LinkResolver`
> nie pamięta slugów między wywołaniami.

## Ustawienia globalne

Jeden wiersz w bazie, wartości w JSON, a w kodzie **typowany obiekt**
`SiteSettings` — nie `setting('foo.bar')`. Dzięki temu literówka w nazwie
ustawienia jest błędem, a nie cichym nullem.

W panelu to strona (**Ustawienia**), nie zasób: ustawienia są jednym
dokumentem, a nie listą rekordów. Obejmują nazwę serwisu, dane kontaktowe,
profile społecznościowe, domyślny obraz udostępniania, tekst w stopce
i identyfikator analityki.

Ustawienia wpinają się w resztę systemu jako **warstwa wartości domyślnych**:

| ustawienie | gdzie działa |
|---|---|
| nazwa serwisu | `<title>`, `og:site_name`, nagłówek, stopka |
| domyślny obraz udostępniania | `og:image`, gdy strona nie ma własnego |
| e-mail kontaktowy | adresat formularza, gdy blok nie ma własnego |
| dane kontaktowe i profile | stopka |

Świeża instalacja działa **bez wiersza ustawień** — wszystko ma sensowne
wartości domyślne, więc strona stoi przed pierwszym wejściem do panelu.

**Analityka to identyfikator, nie fragment kodu.** Pole przyjmuje wyłącznie
`G-XXXXXXX` (walidacja w panelu i drugi raz przy odczycie), a skrypt jest nasz.
Pole na wklejenie dowolnego snippetu byłoby najprostszą drogą do wstrzyknięcia
JS-a w każdą podstronę — czyli dokładnie tą furtką, dla której odchodzimy
od WordPressa. Podgląd szkicu nie ładuje analityki: tam pracuje redaktor,
nie odwiedzający.

Adresy profili społecznościowych muszą być `https://` — `javascript:` i `http://`
są odrzucane przy odczycie, nie tylko w formularzu.

## Role, uprawnienia i dostęp do panelu

Dwie role, nie system uprawnień z checkboxami. Na stronie firmowej realne
podziały są dokładnie dwa:

| | Redaktor | Administrator |
|---|---|---|
| strony (tworzenie, edycja, publikacja) | ✓ | ✓ |
| usuwanie stron | — | ✓ |
| media | ✓ | ✓ |
| pozycje menu | ✓ | ✓ |
| zakładanie i usuwanie menu | — | ✓ |
| zgłoszenia z formularza | ✓ | ✓ |
| przekierowania | — | ✓ |
| ustawienia globalne | — | ✓ |
| konta użytkowników | — | ✓ |

Uzasadnienia granic są w komentarzach policy. Skrótowo: redaktor nie usuwa
stron (to natychmiastowe 404 dla każdego, kto ma link — od wycofania jest
status „Szkic”), nie kasuje menu (identyfikator jest wpięty w szablon)
i nie dotyka przekierowań (błędna reguła potrafi przejąć działający adres).

**2FA** jest wbudowane w panel (Filament, TOTP przez aplikację
uwierzytelniającą, z kodami odzyskiwania). Użytkownik włącza je sam
w swoim profilu. Sekret i kody leżą w bazie **zaszyfrowane** — sam zrzut
bazy nie wystarczy, żeby wygenerować kod logowania.

**Limit prób logowania** jest wbudowany w Filamenta (pięć prób), więc nie
dokładaliśmy własnego throttlingu.

Dwa zabezpieczenia przed zamknięciem się na zewnątrz panelu: nie można usunąć
samego siebie ani ostatniego administratora, a rola własnego konta jest
w formularzu wyłączona.

> **Dlaczego policies są w `app/Policies`, a nie przy modelach:** atrybut
> `#[UsePolicy]` byłby krótszy, ale wprowadziłby zależność `app/Cms` →
> `App\Policies`, a polityki dotyczą `App\Models\User`. Rdzeń CMS-a ma nie
> wiedzieć nic o reszcie aplikacji, inaczej wydzielenie `creospace/cms`
> przestanie być przeniesieniem katalogu. Rejestracja jest w `AppServiceProvider`
> — automatyczne wykrywanie też by nie zadziałało, bo szuka policy tylko
> dla modeli z `App\Models`.

## Zasady, które system wymusza strukturalnie

- **Administrator nie wybiera poziomu nagłówka.** Pierwszy blok dostaje `h1`,
  pozostałe `h2` — z `BlockContext`, nie z pola w panelu.
- **Administrator nie buduje CSS.** Warianty to enumy PHP; do HTML trafia
  wyłącznie whitelistowany modyfikator BEM.
- **ALT jest wymagany** przy dodawaniu pliku do biblioteki; w bloku można go
  tylko nadpisać albo jawnie uznać obraz za dekoracyjny (wtedy `alt=""`).
- **Przycisk musi mieć etykietę** — link bez niej nie trafia do HTML.
- **Linki wewnętrzne to `page_id`, nie URL** — zmiana sluga nie zostawia
  martwych odnośników, a stary adres sam dostaje przekierowanie 301.
- **Schematy URL są na whiteliście** (`http(s)`, `mailto`, `tel`, `/`, `#`);
  `javascript:` i `data:` są odrzucane.
- **Rich text zapisuje się jako struktura**, nie HTML, i renderuje przez
  sanityzujący `RichContentRenderer`. W widokach nie ma `{!! !!}`.
- **Responsywność jest w SCSS**, nie w ustawieniach panelu.

## Pułapki, na które natrafiliśmy

Cztery ciche błędy — żaden nie rzucał wyjątku, każdy psuł dane albo wygląd:

1. **`preventFilePathTampering()` nie działa wewnątrz Buildera.** Builder
   zapisuje bloki jako listę (`array_values`), a przy hydratacji nadaje im nowe
   klucze UUID — Filament nigdy nie dopasuje ścieżki pliku do oryginału, przez co
   przestaje pokazywać zdjęcia, a zapis je kasuje. Rozwiązanie: własne
   `allowFilePathUsing` w `App\Cms\Fields\ImageField`.
2. **Pole z `->options(Enum::class)` zwraca z `$get()` instancję enuma**, nie
   string (zapis i tak idzie stringiem). Porównanie `$get('type') === Enum::X->value`
   jest zawsze fałszywe, pole zależne nigdy się nie pokazuje i — jako ukryte —
   nie zapisuje się. Patrz `LinkField::isType()`.

3. **`keepOriginalImageFormat()` nie przyjmuje argumentu.** Napisane
   `->keepOriginalImageFormat(false)` wygląda jak wyłączenie zachowania
   oryginalnego formatu, a PHP po prostu ignoruje nadmiarowy argument i metoda
   je WŁĄCZA. Efekt: `->format('webp')` przestaje działać, a konwersje wychodzą
   w PNG/JPG — bez żadnego ostrzeżenia.
4. **Domyślny `DatabaseSeeder` Laravela ma `WithoutModelEvents`**, co wyłącza
   obserwatory modeli na czas seedowania. Spatie nadaje mediom `uuid`
   i `order_column` właśnie w obserwatorze — bez zdarzeń pliki zapisują się
   z NULL-ami, a Filament (który dopasowuje media po `uuid`) przestaje
   pokazywać miniatury, nie zgłaszając błędu.

Punkt 1 przestał nas dotyczyć po przejściu na `media_id`: w blokach nie ma już
żadnego `FileUpload` ani ścieżek w JSON, więc nie ma czego podmieniać. Zostaje
jednak aktualny dla każdego `FileUpload` umieszczonego wewnątrz `Builder` lub
`Repeater` — jeśli kiedyś taki dodacie, pamiętajcie o `allowFilePathUsing`.

Round-trip zapisu przez panel pokrywa `tests/Feature/PageResourceTest.php`,
bibliotekę mediów (konwersje, wymiary, ALT, stary kształt danych) —
`tests/Feature/MediaTest.php` i `tests/Feature/MigrateMediaCommandTest.php`.

## Czego nadal nie ma

Wielojęzyczność.

Żadna z tych rzeczy nie wymaga już zmiany kształtu danych, więc można je
dokładać w dowolnej kolejności, bez migracji JSON na żywych stronach.

Dokumenty (PDF) biblioteka obsłuży po dołożeniu drugiej kolekcji na dysku
prywatnym — dziś whitelista MIME dopuszcza wyłącznie obrazy.
