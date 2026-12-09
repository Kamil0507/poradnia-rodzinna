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
     * @param  array<int, array{platform: string, url: string}>  $socials
     * @param  array{url: string, label: string}|null  $footerStripLink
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
        public ?string $footerStripText,
        public ?array $footerStripLink,
        public ?int $footerStripImageId,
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
            footerStripText: self::text($values, 'footer_strip_text'),
            footerStripLink: self::stripLink($values),
            footerStripImageId: self::id($values, 'footer_strip_image_id'),
        );
    }

    public function hasContactDetails(): bool
    {
        return filled($this->contactEmail)
            || filled($this->contactPhone)
            || filled($this->address);
    }

    /**
     * Odnośnik w pasie pod stopką.
     *
     * Bez etykiety albo bez adresu nie ma czego renderować, więc zwracamy
     * null zamiast linku z pustym tekstem — taki link jest dla czytnika
     * ekranu pozycją bez nazwy.
     *
     * @param  array<string, mixed>  $values
     * @return array{url: string, label: string}|null
     */
    private static function stripLink(array $values): ?array
    {
        $url = self::text($values, 'footer_strip_link');
        $label = self::text($values, 'footer_strip_link_label');

        if ($url === null || $label === null) {
            return null;
        }

        // Ta sama whitelista schematów co w treści: bez niej pole w panelu
        // byłoby miejscem na javascript: w każdej podstronie.
        if (preg_match('#^(https?://|/|\#)#i', $url) !== 1) {
            return null;
        }

        return ['url' => $url, 'label' => $label];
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
