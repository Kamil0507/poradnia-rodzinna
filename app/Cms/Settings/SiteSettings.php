<?php

declare(strict_types=1);

namespace App\Cms\Settings;

/**
 * Ustawienia globalne w typowanej postaci.
 *
 * Widoki i serwisy dostają ten obiekt, a nie tablicę — dzięki temu
 * literówka w nazwie ustawienia jest błędem, a nie cichym nullem.
 */
final readonly class SiteSettings
{
    /**
     * Wzór tytułu karty: {tytuł} to tytuł strony, {nazwa} to nazwa serwisu.
     */
    public const DEFAULT_TITLE_PATTERN = '{tytuł} — {nazwa}';

    /**
     * @param  array<int, array{platform: string, url: string}>  $socials
     * @param  list<FundingItem>  $fundingItems
     */
    public function __construct(
        public string $siteName,
        public ?string $legalName,
        public string $headerCtaLabel,
        public string $footerContactTitle,
        public ?string $contactEmail,
        public ?string $contactPhone,
        public ?string $address,
        public array $socials,
        public ?int $logoId,
        public ?int $defaultOgImageId,
        public ?string $analyticsId,
        public ?string $footerNote,
        public array $fundingItems,
        public string $titlePattern = self::DEFAULT_TITLE_PATTERN,
        public ?string $defaultDescription = null,
        public bool $aiBotsAllowed = true,
        public ?string $llmsIntro = null,
        // Drugi numer rejestracji (np. komórkowy), pokazywany obok pierwszego.
        public ?string $contactPhoneAlt = null,
    ) {}

    /** @param array<string, mixed> $values */
    public static function fromArray(array $values): self
    {
        return new self(
            siteName: self::text($values, 'site_name') ?? (string) config('app.name'),
            // Nazwa handlowa jest w logo, pełna nazwa prawna w stopce.
            // To dwie różne rzeczy i spółka rzadko chce je mieć takie same.
            legalName: self::text($values, 'legal_name'),
            // Napis na przycisku w nagłówku i tytuł kolumny kontaktowej
            // w stopce. Pozostałe kolumny stopki biorą tytuł z menu —
            // ta jedna nie ma menu, więc musi mieć własne pole.
            headerCtaLabel: self::text($values, 'header_cta_label')
                ?? 'Zadzwoń do rejestracji',
            footerContactTitle: self::text($values, 'footer_contact_title')
                ?? 'Rejestracja',
            contactEmail: self::text($values, 'contact_email'),
            contactPhone: self::text($values, 'contact_phone'),
            address: self::text($values, 'address'),
            socials: self::socials($values['socials'] ?? []),
            // Logo firmy i obraz udostępniania to dwie różne rzeczy:
            // logo bywa kwadratowe i trafia do danych strukturalnych,
            // obraz OG ma 1200×630 i trafia do podglądu linku.
            logoId: self::id($values, 'logo_id'),
            defaultOgImageId: self::id($values, 'default_og_image_id'),
            analyticsId: self::analyticsId(self::text($values, 'analytics_id')),
            footerNote: self::text($values, 'footer_note'),
            fundingItems: self::fundingItems($values),
            titlePattern: self::titlePattern(self::text($values, 'seo_title_pattern')),
            defaultDescription: self::text($values, 'seo_default_description'),
            // Brak wartości = zgoda: domyślnie serwis jest widoczny dla
            // asystentów AI tak samo jak dla wyszukiwarek.
            aiBotsAllowed: ! in_array($values['ai_bots_allowed'] ?? true, [false, 0, '0'], true),
            llmsIntro: self::text($values, 'llms_intro'),
            contactPhoneAlt: self::text($values, 'contact_phone_alt'),
        );
    }

    /**
     * Tytuł karty przeglądarki według wzoru z ustawień.
     *
     * Strona, której tytuł jest nazwą serwisu (zwykle główna), dostaje
     * samą nazwę — „Poradnia Rodzinna — Poradnia Rodzinna” to szum
     * w wynikach wyszukiwania.
     */
    public function pageTitle(string $title): string
    {
        $title = trim($title);

        if ($this->siteName === '' || $title === '' || $title === $this->siteName) {
            return $title !== '' ? $title : $this->siteName;
        }

        return trim(strtr($this->titlePattern, ['{tytuł}' => $title, '{nazwa}' => $this->siteName]));
    }

    public function hasContactDetails(): bool
    {
        return filled($this->contactEmail)
            || filled($this->contactPhone)
            || filled($this->address);
    }

    /**
     * Projekty unijne w pasie nad stopką.
     *
     * Lista `funding_items` z panelu ma pierwszeństwo, także pusta: redakcja
     * mogła świadomie usunąć wszystkie pozycje. Dopiero gdy klucza nie ma
     * wcale, bierzemy stare pojedyncze pola footer_strip_*, zapisane przed
     * zamianą pasa na listę.
     *
     * @param  array<string, mixed>  $values
     * @return list<FundingItem>
     */
    public static function fundingItems(array $values): array
    {
        if (! array_key_exists('funding_items', $values)) {
            $item = FundingItem::make(
                $values['footer_strip_text'] ?? null,
                $values['footer_strip_link'] ?? null,
                $values['footer_strip_link_label'] ?? null,
                $values['footer_strip_image_id'] ?? null,
            );

            return $item === null ? [] : [$item];
        }

        $items = [];

        foreach (is_array($values['funding_items']) ? $values['funding_items'] : [] as $row) {
            if (! is_array($row)) {
                continue;
            }

            $item = FundingItem::make($row['text'] ?? null, $row['link'] ?? null, $row['link_label'] ?? null, $row['image_id'] ?? null);

            if ($item !== null) {
                $items[] = $item;
            }
        }

        return $items;
    }

    /**
     * Identyfikator GA4 w formacie G-XXXXXXX albo nic.
     *
     * Administrator podaje IDENTYFIKATOR, nie fragment kodu. Pole na dowolny
     * skrypt byłoby najprostszą drogą do wstrzyknięcia JS-a w każdą podstronę
     * — a to dokładnie ta klasa ryzyka, dla której odchodzimy od WordPressa.
     */
    private static function analyticsId(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return preg_match('/^G-[A-Z0-9]{4,20}$/', $value) === 1 ? $value : null;
    }

    /**
     * @return array<int, array{platform: string, url: string}>
     */
    private static function socials(mixed $socials): array
    {
        if (! is_array($socials)) {
            return [];
        }

        $resolved = [];

        foreach ($socials as $social) {
            if (! is_array($social)) {
                continue;
            }

            $platform = trim((string) ($social['platform'] ?? ''));
            $url = trim((string) ($social['url'] ?? ''));

            // Tylko https — profil społecznościowy po http to dziś błąd.
            if ($platform === '' || preg_match('#^https://#i', $url) !== 1) {
                continue;
            }

            $resolved[] = ['platform' => $platform, 'url' => $url];
        }

        return $resolved;
    }

    /**
     * Wzór bez {tytuł} dawałby wszystkim stronom ten sam tytuł karty,
     * więc taki wpis ignorujemy i zostaje wzór domyślny.
     */
    private static function titlePattern(?string $pattern): string
    {
        return $pattern !== null && str_contains($pattern, '{tytuł}')
            ? $pattern
            : self::DEFAULT_TITLE_PATTERN;
    }

    /** @param array<string, mixed> $values */
    private static function id(array $values, string $key): ?int
    {
        return is_numeric($values[$key] ?? null) ? (int) $values[$key] : null;
    }

    /** @param array<string, mixed> $values */
    private static function text(array $values, string $key): ?string
    {
        $value = trim((string) ($values[$key] ?? ''));

        return $value === '' ? null : $value;
    }
}
