<?php

declare(strict_types=1);

namespace App\Cms\Seo;

use App\Cms\Blocks\RenderedBlock;
use App\Cms\Media\MediaResolver;
use App\Cms\Pages\Page;
use App\Cms\Settings\SettingsRepository;
use App\Cms\Support\ImageData;
use Illuminate\Support\Collection;

/**
 * Dane strukturalne strony (JSON-LD) jako jeden graf.
 *
 * Zamiast kilku osobnych znaczników script wystawiamy jeden @graph
 * z węzłami połączonymi przez @id. Dzięki temu wyszukiwarka wie, że
 * WebPage należy do tego samego serwisu co Organization, zamiast
 * zgadywać na podstawie trzech niezależnych fragmentów.
 *
 * Węzły firmowe składamy tutaj, bo pochodzą z ustawień globalnych.
 * Węzły treści dostarczają same bloki — patrz Block::schemaOrg().
 */
final class StructuredData
{
    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly MediaResolver $media,
    ) {}

    /**
     * @param  Collection<int, RenderedBlock>  $blocks
     * @return array<string, mixed>
     */
    public function forPage(Page $page, Collection $blocks): array
    {
        $siteUrl = url('/');
        $organizationId = $siteUrl.'#organization';
        $websiteId = $siteUrl.'#website';

        $graph = [
            $this->organization($organizationId, $siteUrl),
            $this->website($websiteId, $organizationId, $siteUrl),
            $this->webPage($page, $websiteId),
        ];

        foreach ($blocks as $block) {
            if ($block->schema !== null) {
                $graph[] = $block->schema;
            }
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => $graph,
        ];
    }

    /** @return array<string, mixed> */
    private function organization(string $id, string $siteUrl): array
    {
        $settings = $this->settings->current();

        return array_filter([
            '@type' => 'Organization',
            '@id' => $id,
            'name' => $settings->siteName,
            'url' => $siteUrl,
            'logo' => $this->logoUrl(),
            'email' => $settings->contactEmail,
            'telephone' => $settings->contactPhone,
            'address' => $settings->address,
            'sameAs' => array_column($settings->socials, 'url'),
        ], $this->isFilled(...));
    }

    /** @return array<string, mixed> */
    private function website(string $id, string $organizationId, string $siteUrl): array
    {
        return [
            '@type' => 'WebSite',
            '@id' => $id,
            'url' => $siteUrl,
            'name' => $this->settings->current()->siteName,
            'inLanguage' => 'pl-PL',
            'publisher' => ['@id' => $organizationId],
        ];
    }

    /** @return array<string, mixed> */
    private function webPage(Page $page, string $websiteId): array
    {
        return array_filter([
            '@type' => 'WebPage',
            '@id' => $page->url().'#webpage',
            'url' => $page->url(),
            'name' => $page->meta_title ?: $page->title,
            'description' => $page->meta_description,
            'inLanguage' => 'pl-PL',
            'isPartOf' => ['@id' => $websiteId],
            'datePublished' => $page->published_at?->toAtomString(),
            'dateModified' => $page->updated_at?->toAtomString(),
        ], $this->isFilled(...));
    }

    /**
     * Logo firmy, a nie obraz udostępniania.
     *
     * To osobne pole w ustawieniach: Organization.logo trafia do panelu
     * wiedzy Google, a obraz OG do podglądu linku — i prawie nigdy
     * nie jest to ten sam plik.
     */
    private function logoUrl(): ?string
    {
        $id = $this->settings->current()->logoId;

        if ($id === null) {
            return null;
        }

        $item = $this->media->find($id);

        return $item === null
            ? null
            : ImageData::fromMediaItem($item)?->fullUrl();
    }

    private function isFilled(mixed $value): bool
    {
        return $value !== null && $value !== '' && $value !== [];
    }
}
