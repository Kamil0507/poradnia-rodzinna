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
    /** @param array<int, array{platform: string, url: string}> $socials */
    public function __construct(
        public string $siteName,
        public ?string $contactEmail,
        public ?string $contactPhone,
        public ?string $address,
        public array $socials,
        public ?int $logoId,
        public ?int $defaultOgImageId,
        public ?string $analyticsId,
        public ?string $footerNote,
    ) {}

    /** @param array<string, mixed> $values */
    public static function fromArray(array $values): self
    {
        return new self(
            siteName: self::text($values, 'site_name') ?? (string) config('app.name'),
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
        );
    }

    public function hasContactDetails(): bool
    {
        return filled($this->contactEmail)
            || filled($this->contactPhone)
            || filled($this->address);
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
