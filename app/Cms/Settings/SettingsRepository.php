<?php

declare(strict_types=1);

namespace App\Cms\Settings;

use App\Cms\Support\CmsCache;

/**
 * Jedyne wejście do ustawień globalnych.
 *
 * Brak wiersza w bazie nie jest błędem — świeża instalacja po prostu
 * dostaje wartości domyślne, więc strona działa przed pierwszym
 * wejściem do panelu.
 */
final class SettingsRepository
{
    public function __construct(
        private readonly CmsCache $cache,
    ) {}

    public function current(): SiteSettings
    {
        return SiteSettings::fromArray($this->values());
    }

    public function structuredData(): StructuredDataSettings
    {
        return StructuredDataSettings::fromArray($this->values());
    }

    /** @param array<string, mixed> $values */
    public function save(array $values): void
    {
        $record = Setting::query()->first() ?? new Setting;

        $record->values = $values;
        $record->save();
    }

    /** @return array<string, mixed> */
    public function values(): array
    {
        return $this->cache->remember(
            'settings',
            // first()->values, a nie value('values'): query builder zwraca
            // surowy JSON z pominięciem rzutowania modelu.
            fn (): array => (array) (Setting::query()->first()?->values ?? []),
        );
    }
}
