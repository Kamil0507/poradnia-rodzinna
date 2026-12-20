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
        public bool $mapsRequired = false,
    ) {}

    /**
     * Kategorie w kształcie, którego oczekuje baner.
     *
     * Pokazujemy tylko kategorie, w których coś faktycznie działa:
     * przełącznik „Analityczne” bez żadnego skryptu statystyk obiecywałby
     * coś, czego na stronie nie ma.
     *
     * @return array<int, array{key: string, label: string, description: string, required: bool, cookies: array<int, string>}>
     */
    public function categories(): array
    {
        return array_values(array_map(
            fn (ConsentCategory $category): array => [
                'key' => $category->value,
                'label' => $category->getLabel(),
                'description' => $this->descriptions[$category->value] ?? $this->defaultDescription($category),
                'required' => $category->isRequired(),
                'cookies' => $category->cookies(),
            ],
            array_filter(ConsentCategory::cases(), $this->isInUse(...)),
        ));
    }

    /** Czy mapa Google ma czekać na zgodę na „zewnętrzne media”. */
    public function gatesMaps(): bool
    {
        return $this->gates(ConsentCategory::Media) && ! $this->mapsRequired;
    }

    private function isInUse(ConsentCategory $category): bool
    {
        return match ($category) {
            ConsentCategory::Necessary => true,
            // Jedyną treścią z tej kategorii jest dziś mapa Google.
            ConsentCategory::Media => ! $this->mapsRequired,
            default => array_filter(
                [...$this->headScripts, ...$this->bodyScripts],
                static fn (TrackingScript $script): bool => $script->category === $category,
            ) !== [],
        };
    }

    private function defaultDescription(ConsentCategory $category): string
    {
        $description = $category->defaultDescription();

        if ($category === ConsentCategory::Necessary && $this->mapsRequired) {
            $description .= ' Wyświetlamy też mapę dojazdu Google. Google może przy tym zapisać własne pliki cookies.';
        }

        return $description;
    }

    /** Czy treść z danej kategorii ma czekać na zgodę zamiast ładować się od razu. */
    public function gates(ConsentCategory $category): bool
    {
        return $this->enabled && ! $category->isRequired();
    }
}
