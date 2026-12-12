<?php

declare(strict_types=1);

namespace App\Cms\Seo;

use App\Cms\Library\StructuredDataBlock;
use App\Cms\Pages\Page;
use App\Cms\Seo\MedicalSpecialty as Specialty;
use App\Cms\Support\CmsCache;

/**
 * Opublikowane podstrony poradni — strony z klockiem „Dane strukturalne”
 * ustawionym na „Podstrona poradni specjalistycznej”.
 *
 * Z tej listy powstają działy organizacji w JSON-LD (department) i sekcja
 * poradni w llms.txt. Czytamy published_content, nie szkic: poradnia,
 * której strona czeka na publikację, nie istnieje jeszcze dla Google.
 *
 * Wynik siedzi w cache treści CMS-a, który każdy zapis strony unieważnia.
 */
final class ClinicPages
{
    public function __construct(private readonly CmsCache $cache) {}

    /**
     * @return array<int, array{id: string, url: string, name: string, title: string, description: ?string, specialties: array<int, string>, services: array<int, string>, location: ?string, telephone: ?string}>
     */
    public function all(): array
    {
        return $this->cache->remember('seo.clinic-pages', fn (): array => Page::query()
            ->published()
            ->orderBy('title')
            ->get()
            ->map(fn (Page $page): ?array => $this->fromPage($page))
            ->filter()
            ->values()
            ->all());
    }

    /**
     * @return array{id: string, url: string, name: string, title: string, description: ?string, specialties: array<int, string>, services: array<int, string>, location: ?string, telephone: ?string}|null
     */
    public function fromPage(Page $page, ?array $content = null): ?array
    {
        $data = self::blockData($content ?? $page->published_content);

        if (($data['page_type'] ?? null) !== 'clinic') {
            return null;
        }

        $name = trim((string) ($data['clinic_name'] ?? '')) ?: $page->title;

        return [
            'id' => $page->url().'#poradnia',
            'url' => $page->url(),
            'name' => $name,
            'title' => $page->title,
            'description' => filled($page->meta_description) ? trim($page->meta_description) : null,
            'specialties' => Specialty::urls($data['clinic_specialties'] ?? []),
            'services' => array_values(array_filter(array_map(
                static fn (mixed $service): string => is_string($service) ? trim($service) : '',
                (array) ($data['clinic_services'] ?? []),
            ))),
            'location' => filled($data['clinic_location'] ?? null) ? (string) $data['clinic_location'] : null,
            'telephone' => filled($data['clinic_telephone'] ?? null) ? trim((string) $data['clinic_telephone']) : null,
        ];
    }

    /**
     * Surowe dane klocka danych strukturalnych z treści strony.
     *
     * @return array<string, mixed>
     */
    private static function blockData(mixed $content): array
    {
        foreach ((array) $content as $item) {
            if (is_array($item) && ($item['type'] ?? null) === StructuredDataBlock::TYPE) {
                return (array) ($item['data'] ?? []);
            }
        }

        return [];
    }
}
