<?php

declare(strict_types=1);

namespace App\Cms\Seo;

use App\Blocks\PhoneNumber;
use App\Cms\Blocks\RenderedBlock;
use App\Cms\Library\StructuredDataBlock;
use App\Cms\Media\MediaResolver;
use App\Cms\Pages\Page;
use App\Cms\Pages\PageHierarchy;
use App\Cms\Settings\SettingsRepository;
use App\Cms\Settings\SiteSettings;
use App\Cms\Settings\StructuredDataSettings;
use App\Cms\Support\ImageData;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Dane strukturalne strony (JSON-LD) jako jeden graf.
 *
 * Zamiast kilku osobnych znaczników script wystawiamy jeden @graph
 * z węzłami połączonymi przez @id. Dzięki temu wyszukiwarka wie, że
 * WebPage należy do tego samego serwisu co organizacja, a placówki
 * i poradnie są jej działami — zamiast zgadywać na podstawie kilku
 * niezależnych fragmentów.
 *
 * Kolejność węzłów: organizacja, WebSite, WebPage, placówki, poradnia
 * opisywana przez stronę, węzły z bloków i z pola „Dodatkowy JSON-LD”,
 * na końcu jeden FAQPage zebrany ze wszystkich bloków FAQ.
 *
 * Zasada: puste pola nie trafiają do grafu. Pusty telefon czy null to dla
 * walidatora Google błąd, a nie neutralna informacja — dlatego cały graf
 * przechodzi na końcu przez prune().
 */
final class StructuredData
{
    /** Statyczne logo w public/, gdy w ustawieniach nie wybrano pliku z biblioteki. */
    public const FALLBACK_LOGO = 'images/logo-poradni.png';

    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly MediaResolver $media,
        private readonly ClinicPages $clinics,
        private readonly PageHierarchy $hierarchy,
    ) {}

    /**
     * @param  Collection<int, RenderedBlock>  $blocks
     * @return array<string, mixed>
     */
    public function forPage(Page $page, Collection $blocks): array
    {
        $site = $this->settings->current();
        $organization = $this->settings->structuredData();

        $siteUrl = url('/');
        $organizationId = $siteUrl.'#organization';
        $websiteId = $siteUrl.'#website';

        $pageSettings = $blocks->first(fn (RenderedBlock $block): bool => $block->type === StructuredDataBlock::TYPE)?->data ?? [];
        $locationIds = $this->locationIds($organization);
        $clinic = ($pageSettings['pageType'] ?? null) === 'clinic'
            ? $this->clinic($page, $pageSettings, $organization, $organizationId, $locationIds)
            : null;

        $graph = [
            $this->organization($site, $organization, $organizationId, $siteUrl, $locationIds, $page),
            $this->website($site, $websiteId, $organizationId, $siteUrl),
            $this->webPage($page, $site, $websiteId, $pageSettings['pageType'] ?? 'webpage', $clinic['@id'] ?? null),
        ];

        // Google zgłasza brak „image” przy każdej placówce i poradni jako
        // problem niekrytyczny — bez własnych zdjęć dostają logo organizacji.
        $image = $this->logoUrl($site);

        foreach ($organization->locations as $index => $location) {
            $graph[] = [
                ...$this->location($location, $locationIds[$index], $organization, $organizationId, $siteUrl),
                'image' => $image,
            ];
        }

        if ($clinic !== null) {
            $graph[] = [...$clinic, 'image' => $image];
        }

        $faq = [];

        foreach ($blocks as $block) {
            if ($block->schema === null) {
                continue;
            }

            // Kilka bloków FAQ na stronie to nadal jedna strona z pytaniami.
            if (($block->schema['@type'] ?? null) === 'FAQPage') {
                array_push($faq, ...($block->schema['mainEntity'] ?? []));

                continue;
            }

            $graph[] = $block->schema;
        }

        foreach ($pageSettings['extraNodes'] ?? [] as $node) {
            $graph[] = $node;
        }

        if ($faq !== []) {
            $graph[] = [
                '@type' => 'FAQPage',
                '@id' => $page->url().'#faq',
                'mainEntity' => $faq,
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => array_values(array_filter(array_map(self::prune(...), $graph))),
        ];
    }

    /**
     * @param  array<int, string>  $locationIds
     * @return array<string, mixed>
     */
    private function organization(
        SiteSettings $site,
        StructuredDataSettings $organization,
        string $id,
        string $siteUrl,
        array $locationIds,
        Page $page,
    ): array {
        $telephone = self::e164($organization->telephone ?? $site->contactPhone);
        $medical = $organization->isMedical();

        return [
            '@type' => $organization->type,
            '@id' => $id,
            'name' => $organization->name ?? $site->siteName,
            'legalName' => $organization->legalName ?? $site->legalName,
            'url' => $siteUrl,
            'logo' => $this->logoUrl($site),
            'image' => $this->logoUrl($site),
            'email' => $organization->email ?? $site->contactEmail,
            'telephone' => $telephone,
            'address' => $this->organizationAddress($site, $organization),
            'taxID' => $organization->taxId,
            'identifier' => array_values(array_filter([
                self::identifier('REGON', $organization->regon),
                self::identifier('KRS', $organization->krs),
                self::identifier('RPWDL', $organization->rpwdl),
            ])),
            'contactPoint' => $telephone === null ? null : [
                '@type' => 'ContactPoint',
                'contactType' => 'rejestracja',
                'telephone' => $telephone,
                'availableLanguage' => 'pl',
            ],
            'sameAs' => array_values(array_unique([
                ...array_column($site->socials, 'url'),
                ...$organization->sameAs,
            ])),
            'medicalSpecialty' => $medical ? $organization->specialties : null,
            'isAcceptingNewPatients' => $medical ? $organization->acceptingNewPatients : null,
            'areaServed' => $organization->areaServed,
            // Placówki są pełnymi węzłami w tym samym grafie, więc wystarczy
            // odwołanie. Poradnie z innych podstron opisujemy krótko na miejscu:
            // samo @id wskazywałoby węzeł, którego na tej stronie nie ma.
            'department' => [
                ...array_map(static fn (string $locationId): array => ['@id' => $locationId], $locationIds),
                ...array_map(static fn (array $clinic): array => [
                    '@type' => 'MedicalClinic',
                    '@id' => $clinic['id'],
                    'name' => $clinic['name'],
                    'url' => $clinic['url'],
                    'medicalSpecialty' => $clinic['specialties'],
                ], $this->clinicsOtherThan($page)),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function website(SiteSettings $site, string $id, string $organizationId, string $siteUrl): array
    {
        return [
            '@type' => 'WebSite',
            '@id' => $id,
            'url' => $siteUrl,
            'name' => $site->siteName,
            'inLanguage' => 'pl-PL',
            'publisher' => ['@id' => $organizationId],
        ];
    }

    /**
     * datePublished celowo pomijamy: published_at w tej instalacji pochodzi
     * z seedera i z przełączania szkiców, więc nie mówi, kiedy treść
     * naprawdę się ukazała. Fałszywa data jest gorsza niż jej brak.
     *
     * @return array<string, mixed>
     */
    private function webPage(Page $page, SiteSettings $site, string $websiteId, string $pageType, ?string $clinicId): array
    {
        return [
            '@type' => match ($pageType) {
                'about' => 'AboutPage',
                'contact' => 'ContactPage',
                'collection' => 'CollectionPage',
                'medical', 'clinic' => 'MedicalWebPage',
                default => 'WebPage',
            },
            '@id' => $page->url().'#webpage',
            'url' => $page->url(),
            'name' => $page->meta_title ?: $page->title,
            'description' => filled($page->meta_description) ? $page->meta_description : $site->defaultDescription,
            'inLanguage' => 'pl-PL',
            'isPartOf' => ['@id' => $websiteId],
            'about' => $clinicId === null ? null : ['@id' => $clinicId],
            'dateModified' => $page->updated_at?->toAtomString(),
            'breadcrumb' => $this->breadcrumb($page),
        ];
    }

    /**
     * Ta sama ścieżka co widoczne okruszki w layoucie: strona główna,
     * strony nadrzędne z PageHierarchy i bieżąca strona. Każda pozycja ma
     * nazwę i pełny adres — ListItem bez item to dla Google błąd.
     *
     * @return array<string, mixed>|null
     */
    private function breadcrumb(Page $page): ?array
    {
        if ($page->slug === (string) config('cms.home_slug')) {
            return null;
        }

        $trail = [
            ['name' => 'Strona główna', 'item' => url('/')],
            ...array_map(
                static fn (array $ancestor): array => ['name' => $ancestor['label'], 'item' => $ancestor['url']],
                $this->hierarchy->ancestors($page->slug),
            ),
            ['name' => $page->title, 'item' => $page->url()],
        ];

        return [
            '@type' => 'BreadcrumbList',
            '@id' => $page->url().'#breadcrumb',
            'itemListElement' => array_map(
                static fn (array $item, int $index): array => ['@type' => 'ListItem', 'position' => $index + 1, ...$item],
                $trail,
                array_keys($trail),
            ),
        ];
    }

    /**
     * @param  array{name: string, street: ?string, postalCode: ?string, city: ?string, region: ?string, latitude: ?float, longitude: ?float, telephone: ?string, email: ?string, mapUrl: ?string, hours: array<int, array{days: array<int, string>, opens: string, closes: string}>}  $location
     * @return array<string, mixed>
     */
    private function location(array $location, string $id, StructuredDataSettings $organization, string $organizationId, string $siteUrl): array
    {
        return [
            '@type' => $organization->isMedical() ? 'MedicalClinic' : 'Place',
            '@id' => $id,
            'name' => $location['name'],
            'url' => $siteUrl,
            'parentOrganization' => $organization->isMedical() ? ['@id' => $organizationId] : null,
            'containedInPlace' => $organization->isMedical() ? null : ['@id' => $organizationId],
            'address' => self::postalAddress($location['street'], $location['postalCode'], $location['city'], $location['region']),
            'geo' => $location['latitude'] === null ? null : [
                '@type' => 'GeoCoordinates',
                'latitude' => $location['latitude'],
                'longitude' => $location['longitude'],
            ],
            'telephone' => self::e164($location['telephone']),
            'email' => $location['email'],
            'hasMap' => $location['mapUrl'],
            'openingHoursSpecification' => array_map(static fn (array $hours): array => [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => array_map(static fn (string $day): string => 'https://schema.org/'.$day, $hours['days']),
                'opens' => $hours['opens'],
                'closes' => $hours['closes'],
            ], $location['hours']),
        ];
    }

    /**
     * Poradnia opisywana przez bieżącą stronę — dział organizacji.
     *
     * @param  array<string, mixed>  $settings  dane z StructuredDataBlock::data()
     * @param  array<int, string>  $locationIds
     * @return array<string, mixed>
     */
    private function clinic(Page $page, array $settings, StructuredDataSettings $organization, string $organizationId, array $locationIds): array
    {
        $locationIndex = collect($organization->locations)->search(
            fn (array $location): bool => $location['name'] === ($settings['clinicLocation'] ?? null),
        );
        $location = $locationIndex === false ? null : $organization->locations[$locationIndex];

        return [
            '@type' => 'MedicalClinic',
            '@id' => $page->url().'#poradnia',
            'name' => ($settings['clinicName'] ?? '') !== '' ? $settings['clinicName'] : $page->title,
            'url' => $page->url(),
            'description' => $page->meta_description,
            'medicalSpecialty' => $settings['clinicSpecialties'] ?? [],
            'availableService' => array_map(
                static fn (string $service): array => ['@type' => 'MedicalProcedure', 'name' => $service],
                $settings['clinicServices'] ?? [],
            ),
            'telephone' => self::e164(($settings['clinicTelephone'] ?? '') ?: ($location['telephone'] ?? $organization->telephone)),
            'address' => $location === null ? null : self::postalAddress($location['street'], $location['postalCode'], $location['city'], $location['region']),
            'containedInPlace' => $locationIndex === false ? null : ['@id' => $locationIds[$locationIndex]],
            'parentOrganization' => ['@id' => $organizationId],
        ];
    }

    /**
     * Pozostałe poradnie serwisu — bieżącą strona i tak opisuje w całości.
     *
     * @return array<int, array{id: string}>
     */
    private function clinicsOtherThan(Page $page): array
    {
        return array_values(array_filter(
            $this->clinics->all(),
            static fn (array $clinic): bool => $clinic['url'] !== $page->url(),
        ));
    }

    /** @return array<int, string> */
    private function locationIds(StructuredDataSettings $organization): array
    {
        $ids = [];

        foreach ($organization->locations as $index => $location) {
            $slug = Str::slug($location['name']) ?: (string) ($index + 1);
            $ids[$index] = url('/').'#placowka-'.$slug.(in_array(url('/').'#placowka-'.$slug, $ids, true) ? '-'.($index + 1) : '');
        }

        return $ids;
    }

    /** @return array<string, mixed>|string|null */
    private function organizationAddress(SiteSettings $site, StructuredDataSettings $organization): array|string|null
    {
        if ($organization->hasPostalAddress()) {
            return self::postalAddress($organization->street, $organization->postalCode, $organization->city, $organization->region);
        }

        // Stary zapis z jednego pola tekstowego — lepszy niż nic, dopóki
        // redakcja nie rozbije adresu na pola.
        return $site->address === null
            ? null
            : trim((string) preg_replace('/\s*\R\s*/u', ', ', $site->address));
    }

    /** @return array<string, mixed>|null */
    private static function postalAddress(?string $street, ?string $postalCode, ?string $city, ?string $region): ?array
    {
        if ($street === null && $city === null) {
            return null;
        }

        return [
            '@type' => 'PostalAddress',
            'streetAddress' => $street,
            'postalCode' => $postalCode,
            'addressLocality' => $city,
            'addressRegion' => $region,
            'addressCountry' => 'PL',
        ];
    }

    /** @return array<string, string>|null */
    private static function identifier(string $name, ?string $value): ?array
    {
        return $value === null ? null : ['@type' => 'PropertyValue', 'propertyID' => $name, 'value' => $value];
    }

    /** Telefon w zapisie międzynarodowym (+48…), jakiego oczekuje schema.org. */
    private static function e164(?string $phone): ?string
    {
        if (blank($phone)) {
            return null;
        }

        $href = PhoneNumber::telHref((string) $phone);

        return $href === null ? null : substr($href, strlen('tel:'));
    }

    /**
     * Logo firmy, a nie obraz udostępniania.
     *
     * To osobne pole w ustawieniach: logo trafia do panelu wiedzy Google,
     * a obraz OG do podglądu linku — i prawie nigdy nie jest to ten sam
     * plik. Bez wybranego pliku zostaje statyczne logo z public/.
     */
    private function logoUrl(SiteSettings $site): ?string
    {
        if ($site->logoId !== null && ($item = $this->media->find($site->logoId)) !== null) {
            return ImageData::fromMediaItem($item)?->fullUrl();
        }

        return is_file(public_path(self::FALLBACK_LOGO)) ? asset(self::FALLBACK_LOGO) : null;
    }

    /**
     * Usuwa puste wartości na każdym poziomie: null, '', [] — także węzły,
     * w których po oczyszczeniu został sam @type.
     */
    private static function prune(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $isList = array_is_list($value);
        $pruned = [];

        foreach ($value as $key => $item) {
            $item = self::prune($item);

            if ($item === null || $item === '' || $item === []) {
                continue;
            }

            $pruned[$key] = $item;
        }

        if (! $isList && array_keys($pruned) === ['@type']) {
            return null;
        }

        return $isList ? array_values($pruned) : $pruned;
    }
}
