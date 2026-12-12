<?php

declare(strict_types=1);

namespace App\Cms\Seo;

use App\Cms\Media\MediaResolver;
use App\Cms\Pages\Page;
use App\Cms\Settings\SettingsRepository;
use App\Cms\Support\ImageData;

/**
 * Składa metadane strony z pól SEO, ustawień globalnych i sensownych
 * wartości domyślnych.
 *
 * Zasada: wszystkie pola SEO są opcjonalne. Administrator, który niczego
 * nie wypełni, i tak dostaje poprawny tytuł, canonical i Open Graph —
 * nie da się tu zrobić strony bez metadanych.
 */
final class SeoBuilder
{
    public const FALLBACK_OG_IMAGE = 'images/og-domyslny.png';

    public function __construct(
        private readonly MediaResolver $media,
        private readonly SettingsRepository $settings,
        private readonly SearchIndexing $indexing,
    ) {}

    public function forPage(Page $page, bool $noindex = false): SeoData
    {
        $settings = $this->settings->current();

        $title = $this->firstFilled($page->meta_title, $page->title);
        $ogTitle = $this->firstFilled($page->og_title, $title);

        // Opis domyślny z ustawień zastępuje brak opisu strony — lepiej
        // ogólne zdanie o placówce niż fragment menu wycięty przez Google.
        $description = $this->clean($page->meta_description) ?? $settings->defaultDescription;

        return new SeoData(
            title: $settings->pageTitle($title),
            siteName: $settings->siteName,
            description: $description,
            canonical: $this->firstFilled($page->canonical_url, $page->url()),
            robots: $this->robots($page, $noindex),
            ogTitle: $ogTitle,
            ogDescription: $this->clean($page->og_description) ?? $description,
            ogImage: $this->ogImage($page, $settings->defaultOgImageId) ?? $this->fallbackOgImage($settings->siteName),
            ogUrl: $page->url(),
        );
    }

    private function robots(Page $page, bool $noindex): string
    {
        // Wyłączone indeksowanie serwisu nadpisuje ustawienia strony.
        if (! $this->indexing->allowed()) {
            return SearchIndexing::NOINDEX;
        }

        // Podgląd szkicu nigdy nie trafia do wyszukiwarki, niezależnie
        // od tego, co ustawiono na stronie.
        $index = (! $noindex && $page->robots_index) ? 'index' : 'noindex';
        $follow = (! $noindex && $page->robots_follow) ? 'follow' : 'nofollow';

        return "{$index}, {$follow}";
    }

    /** Obraz ze strony, a gdy go nie ma — domyślny z ustawień serwisu. */
    private function ogImage(Page $page, ?int $fallbackId): ?ImageData
    {
        $id = $page->og_image_id ?? $fallbackId;

        if ($id === null) {
            return null;
        }

        $item = $this->media->find((int) $id);

        return $item === null ? null : ImageData::fromMediaItem($item);
    }

    /**
     * Statyczny kafel z logo (public/images), gdy ani strona, ani ustawienia
     * nie mają obrazu udostępniania. Link bez obrazka wygląda w komunikatorze
     * jak spam, a kafel 1200×630 to rozmiar, którego oczekuje Facebook.
     */
    private function fallbackOgImage(string $siteName): ?ImageData
    {
        if (! is_file(public_path(self::FALLBACK_OG_IMAGE))) {
            return null;
        }

        $url = asset(self::FALLBACK_OG_IMAGE);

        return new ImageData(
            url: $url,
            alt: $siteName,
            decorative: false,
            width: 1200,
            height: 630,
            fullUrl: $url,
        );
    }

    private function firstFilled(?string ...$values): string
    {
        foreach ($values as $value) {
            if (filled($value)) {
                return trim($value);
            }
        }

        return '';
    }

    private function clean(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
