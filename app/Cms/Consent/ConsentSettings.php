<?php

declare(strict_types=1);

namespace App\Cms\Consent;

use App\Cms\Support\LinkData;

/**
 * Skrypty i baner zgód w typowanej postaci, gotowe dla widoków.
 *
 * Kontrakt z frontem banera: kategorie i ich klucze pochodzą
 * z ConsentCategory, a stan zgody w przeglądarce jest porównywany
 * z $version — inna wersja oznacza ponowne pytanie.
 */
final readonly class ConsentSettings
{
    /**
     * @param  array<int, TrackingScript>  $headScripts
     * @param  array<int, TrackingScript>  $bodyScripts
     * @param  array<string, string>  $descriptions  klucz kategorii => opis
     */
    public function __construct(
        public bool $enabled,
        public string $version,
        public string $title,
        public string $text,
        public string $acceptLabel,
        public string $rejectLabel,
        public string $settingsLabel,
        public ?LinkData $policyLink,
        public array $descriptions,
        public array $headScripts,
        public array $bodyScripts,
    ) {}

    /**
     * Kategorie w kształcie, którego oczekuje baner.
     *
     * @return array<int, array{key: string, label: string, description: string, required: bool, cookies: array<int, string>}>
     */
    public function categories(): array
    {
        return array_map(
            fn (ConsentCategory $category): array => [
                'key' => $category->value,
                'label' => $category->getLabel(),
                'description' => $this->descriptions[$category->value] ?? $category->defaultDescription(),
                'required' => $category->isRequired(),
                'cookies' => $category->cookies(),
            ],
            ConsentCategory::cases(),
        );
    }

    /** Czy treść z danej kategorii ma czekać na zgodę zamiast ładować się od razu. */
    public function gates(ConsentCategory $category): bool
    {
        return $this->enabled && ! $category->isRequired();
    }
}
